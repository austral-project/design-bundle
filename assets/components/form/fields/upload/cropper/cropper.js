/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { Debug, DomEventManager, LibLoader } from "@austral/design";

/**
 * Cropping of the picture of an upload field, in its modal (Austral:Form:Fields:Upload with croppers):
 *
 *   <div data-upload-cropper="" data-upload-cropper-image="<original>">
 *     <div role="tablist"> <button role="tab" data-upload-cropper-tab="<key>" data-upload-cropper-ratio="<ratio>"> </div>
 *     <div role="tabpanel"> <div data-upload-cropper-area="" data-upload-cropper-alt="<name>"></div>
 *       <button data-upload-cropper-action="zoom_out|zoom_in|reset">
 *       <div data-upload-cropper-ratios=""> <button data-upload-cropper-ratio-option="free|original|<w>/<h>"> </div>
 *     </div>
 *   </div>
 *
 * One Cropper.js for the tab chosen, created when the modal is opened (its size is known) and destroyed when it is
 * closed. A cropper with a ratio keeps it; a cropper without ratio is free by default, or takes a proportion.
 * Each change writes at once the inputs of entity-file-bundle, beside the input of the field ([<field>] replaced):
 *   - cropperData: {"<field>": {"<key>": {data, imageData, cropBoxData, cropCanvas, containerData, ratio}}};
 *   - generateCropperByKey: {"<field>": {"<key>": 1}}, the croppings generated at the save.
 * A new picture empties the croppings of the field; back to the current file, they come back.
 * Keyboard: the arrows move the picture under the frame, + and - zoom (zone of cropping); the arrows, Home and End
 * choose a tab.
 * Croppings of the field ([data-upload-croppings], under the preview): a card by cropper ([data-upload-cropping="<key>"],
 * a button that opens the modal on its tab), the result of its cropping in cropperData, without canvas nor request: the
 * picture in background of a frame at the ratio of the cropping, its size and its position from the area of the
 * cropping in the pixels of the picture (CSS variables set by CSSOM, allowed by the CSP). Without cropping, a frame
 * "Crop" at the ratio of the cropper (square when free). Updated with the inputs (data-upload-cropping-cropped, its
 * aria-label data-upload-cropping-label-cropped / -not-cropped), shown with the zone of cropping.
 */
export default class Cropper {

  // Move of the picture by an arrow (px) and zoom by a button or a key (ratio)
  static MOVE_STEP = 10;
  static ZOOM_STEP = 0.1;

  /**
   * Cropper.js and its styles (LibLoader), loaded at the first opening.
   *
   * @return {Promise<Function>}
   */
  static async load() {
    return LibLoader.cropper();
  }

  /**
   * A ratio of proportion: "<width>/<height>" or a number; NaN (free) otherwise.
   *
   * @param {string|number|null} value
   * @return {number}
   */
  static parseRatio(value) {
    if (typeof value === "string" && value.includes("/")) {
      const [width, height] = value.split("/").map(parseFloat);
      return width > 0 && height > 0 ? width / height : NaN;
    }
    const ratio = parseFloat(value);
    return ratio > 0 ? ratio : NaN;
  }

  /**
   * An object of the JSON of an input: {} for an empty value, a list (json_encode of an empty PHP array) or an error.
   *
   * @param {string|null} json
   * @return {Object}
   */
  static parseObject(json) {
    try {
      const value = JSON.parse(json || "{}");
      return value && typeof value === "object" && !Array.isArray(value) ? value : {};
    } catch (error) {
      return {};
    }
  }

  /**
   * @param {Upload} upload - The upload field (upload.js).
   * @param {HTMLElement} element - [data-upload-cropper] of its modal.
   */
  constructor(upload, element) {
    this.upload = upload;
    this.element = element;
    this.fieldname = upload.options.fieldname || "";
    this.tabs = Array.from(element.querySelectorAll("[data-upload-cropper-tab]"));
    this.panel = element.querySelector("[role='tabpanel']");
    this.area = element.querySelector("[data-upload-cropper-area]");
    this.picture = this.createPicture();
    this.ratios = element.querySelector("[data-upload-cropper-ratios]");
    this.ratioButtons = Array.from(element.querySelectorAll("[data-upload-cropper-ratio-option]"));
    this.preview = upload.modal ? upload.modal.querySelector(".file-upload-modal-preview") : null;
    const field = upload.element.closest(".field");
    this.croppingList = field ? field.querySelector("[data-upload-croppings]") : null;
    this.croppings = this.croppingList ? Array.from(this.croppingList.querySelectorAll("[data-upload-cropping]")) : [];
    const container = upload.formContainer || document;
    this.dataInput = container.querySelector("[data-cropper-data][name='" + this.inputName("cropperData") + "']");
    this.generateInput = container.querySelector("[data-cropper-key-generate][name='" + this.inputName("generateCropperByKey") + "']");
    // Source of the picture: the original of the current file, or the blob of a file chosen
    this.initialSource = element.dataset.uploadCropperImage || null;
    this.source = this.initialSource;
    this.objectUrl = null;
    // The croppings of the field when the page is loaded, given back with the current file
    this.initialDatas = this.enabled() ? this.fieldValue(this.dataInput) : {};
    this.current = this.tabs.length > 0 ? this.tabs[0].dataset.uploadCropperTab : null;
    // Proportion chosen by cropper without ratio (NaN: free)
    this.freeRatios = {};
    this.cropperJs = null;
    this.ready = false;
    this.opened = false;
    if (this.enabled()) {
      this.addEventListener();
      this.updateCroppings();
    } else {
      this.toggle(false);
    }
  }

  /**
   * The picture of the zone of cropping, not in the HTML of the page: an img without source is not valid.
   *
   * @return {HTMLImageElement|null}
   */
  createPicture() {
    const picture = this.area?.querySelector("[data-upload-cropper-picture]");
    if (picture || !this.area) {
      return picture ?? null;
    }
    const image = document.createElement("img");
    image.alt = this.area.dataset.uploadCropperAlt ?? "";
    image.setAttribute("data-upload-cropper-picture", "");
    this.area.append(image);
    return image;
  }

  /**
   * The cropping can be saved: the form has the inputs of entity-file-bundle, the field has croppers.
   *
   * @return {boolean}
   */
  enabled() {
    return !!(this.dataInput && this.generateInput && this.current && this.picture);
  }

  /**
   * Name of an input of entity-file-bundle: the one of the field, its last [<field>] replaced.
   *
   * @param {string} name
   * @return {string}
   */
  inputName(name) {
    const inputName = this.upload.inputName || "";
    const suffix = "[" + this.fieldname + "]";
    return inputName.endsWith(suffix) ? inputName.slice(0, -suffix.length) + "[" + name + "]" : name;
  }

  addEventListener() {
    this.tabs.forEach((tab) => {
      DomEventManager.addListener("click", () => this.select(tab), tab);
      DomEventManager.addListener("keydown", (event) => this.keydownTab(event, tab), tab);
    });
    this.element.querySelectorAll("[data-upload-cropper-action]").forEach((button) => {
      DomEventManager.addListener("click", () => this.action(button.dataset.uploadCropperAction), button);
    });
    this.ratioButtons.forEach((button) => {
      DomEventManager.addListener("click", () => this.chooseRatio(button), button);
    });
    if (this.area) {
      DomEventManager.addListener("keydown", (event) => this.keydownArea(event), this.area);
    }
    // A card opens the modal (data-modal-open) on the tab of its cropper
    this.croppings.forEach((card) => {
      DomEventManager.addListener("click", () => {
        const tab = this.tab(card.dataset.uploadCropping);
        if (tab) {
          this.select(tab);
        }
      }, card);
    });
  }

  /**
   * The modal is open: Cropper.js is created on the picture.
   *
   * @return {Promise<void>}
   */
  async open() {
    this.opened = true;
    await this.build();
  }

  /**
   * The modal is closed: Cropper.js is destroyed (the inputs keep the croppings).
   *
   * @return {void}
   */
  close() {
    this.opened = false;
    this.destroy();
  }

  /**
   * A new file is chosen: a picture that can be cropped takes the place of the preview, the croppings of the field are
   * emptied (they were made on the former picture).
   *
   * @param {File|null} file - null: the new file is not a picture.
   * @return {void}
   */
  setFile(file) {
    if (!this.enabled()) {
      return;
    }
    this.revoke();
    this.writeField({}, {});
    if (file && file.type.startsWith("image/") && file.type !== "image/svg+xml") {
      this.objectUrl = URL.createObjectURL(file);
      this.source = this.objectUrl;
      this.picture.alt = file.name;
    } else {
      this.source = null;
    }
    this.toggle(!!this.source);
    this.build();
  }

  /**
   * Back to the current file of the object: its picture and its croppings.
   *
   * @return {void}
   */
  restore() {
    if (!this.enabled()) {
      return;
    }
    this.revoke();
    this.writeField(this.initialDatas, {});
    this.source = this.initialSource;
    this.toggle(!!this.source);
    this.build();
  }

  /**
   * The file is deleted: no cropping.
   *
   * @return {void}
   */
  clear() {
    if (!this.enabled()) {
      return;
    }
    this.revoke();
    this.writeField({}, {});
    this.source = null;
    this.toggle(false);
    this.destroy();
  }

  /**
   * Shows the zone of cropping in the place of the preview, or the preview.
   *
   * @param {boolean} visible
   * @return {void}
   */
  toggle(visible) {
    this.element.hidden = !visible;
    if (this.preview) {
      this.preview.hidden = visible;
    }
    if (this.croppingList) {
      this.croppingList.hidden = !visible;
    }
    this.updateCroppings();
  }

  /**
   * Area of a cropping in the pixels of the picture: its data (Cropper.js getData), else the measures of 3.1 (crop box
   * and canvas in the pixels of the screen, as entity-file-bundle crops them); null when it cannot be read.
   *
   * @param {Object|null} saved
   * @return {{x: number, y: number, width: number, height: number, naturalWidth: number, naturalHeight: number}|null}
   */
  static croppingArea(saved) {
    if (!saved || typeof saved !== "object") {
      return null;
    }
    const image = saved.imageData || {};
    const naturalWidth = parseFloat(image.naturalWidth);
    const naturalHeight = parseFloat(image.naturalHeight);
    if (!(naturalWidth > 0 && naturalHeight > 0)) {
      return null;
    }
    let area = null;
    if (saved.data && parseFloat(saved.data.width) > 0 && parseFloat(saved.data.height) > 0) {
      area = {x: parseFloat(saved.data.x) || 0, y: parseFloat(saved.data.y) || 0, width: parseFloat(saved.data.width), height: parseFloat(saved.data.height)};
    } else if (saved.cropBoxData && parseFloat(image.width) > 0) {
      const zoom = naturalWidth / parseFloat(image.width);
      const box = saved.cropBoxData;
      const canvas = saved.cropCanvas || {};
      area = {
        x: ((parseFloat(box.left) || 0) - (parseFloat(canvas.left) || 0)) * zoom,
        y: ((parseFloat(box.top) || 0) - (parseFloat(canvas.top) || 0)) * zoom,
        width: (parseFloat(box.width) || 0) * zoom,
        height: (parseFloat(box.height) || 0) * zoom,
      };
    }
    if (!area || !(area.width > 0 && area.height > 0)) {
      return null;
    }
    // Inside the picture
    area.width = Math.min(area.width, naturalWidth);
    area.height = Math.min(area.height, naturalHeight);
    area.x = Math.min(Math.max(area.x, 0), naturalWidth - area.width);
    area.y = Math.min(Math.max(area.y, 0), naturalHeight - area.height);
    return {...area, naturalWidth, naturalHeight};
  }

  /**
   * Position of the area in the background (%): its offset in the space left by the frame.
   *
   * @param {number} offset
   * @param {number} natural
   * @param {number} size
   * @return {number}
   */
  static backgroundPosition(offset, natural, size) {
    return natural > size ? Math.min(Math.max(offset / (natural - size) * 100, 0), 100) : 0;
  }

  /**
   * A URL as a CSS value url("…").
   *
   * @param {string} url
   * @return {string}
   */
  static cssUrl(url) {
    return 'url("' + String(url).replace(/[\n\r]/g, "").replace(/(["\\])/g, "\\$1") + '")';
  }

  /**
   * The cards of the croppings: the result of each cropping of cropperData, or the frame "Crop" without it.
   *
   * @return {void}
   */
  updateCroppings() {
    const datas = this.fieldValue(this.dataInput);
    this.croppings.forEach((card) => {
      const saved = datas[card.dataset.uploadCropping] || null;
      const area = this.source ? Cropper.croppingArea(saved) : null;
      const thumbnail = card.querySelector("[data-upload-cropping-thumbnail]");
      const empty = card.querySelector("[data-upload-cropping-empty]");
      const cropped = !!saved;
      card.dataset.uploadCroppingCropped = cropped ? "true" : "false";
      const label = cropped ? card.dataset.uploadCroppingLabelCropped : card.dataset.uploadCroppingLabelNotCropped;
      if (label) {
        card.setAttribute("aria-label", label);
      }
      // A cropping that cannot be shown keeps the frame: no misleading thumbnail
      if (thumbnail) {
        thumbnail.hidden = !area;
      }
      if (empty) {
        empty.hidden = !!area;
      }
      if (area) {
        card.style.setProperty("--upload-cropping-ratio", String(area.width / area.height));
        thumbnail.style.setProperty("--upload-cropping-image", Cropper.cssUrl(this.source));
        thumbnail.style.setProperty("--upload-cropping-size", (area.naturalWidth / area.width * 100) + "% " + (area.naturalHeight / area.height * 100) + "%");
        thumbnail.style.setProperty("--upload-cropping-position", Cropper.backgroundPosition(area.x, area.naturalWidth, area.width) + "% " + Cropper.backgroundPosition(area.y, area.naturalHeight, area.height) + "%");
      } else {
        const ratio = Cropper.parseRatio(card.dataset.uploadCroppingRatio);
        card.style.setProperty("--upload-cropping-ratio", String(Number.isNaN(ratio) ? 1 : ratio));
        if (thumbnail) {
          ["--upload-cropping-image", "--upload-cropping-size", "--upload-cropping-position"].forEach((property) => thumbnail.style.removeProperty(property));
        }
      }
    });
  }

  /**
   * Creates Cropper.js on the picture, for the cropper chosen, with its cropping saved.
   *
   * @return {Promise<void>}
   */
  async build() {
    this.destroy();
    if (!this.opened || !this.source || this.element.hidden) {
      return;
    }
    const CropperJs = await Cropper.load();
    // The modal may be closed, or the source changed, while Cropper.js was loaded
    if (!this.opened || !this.source || this.cropperJs) {
      return;
    }
    const key = this.current;
    const saved = this.fieldValue(this.dataInput)[key] || null;
    const ratio = this.ratioOf(key, saved);
    this.updateRatioButtons(key, ratio);
    this.picture.src = this.source;
    Debug.log("Cropper - Build - " + key);
    this.cropperJs = new CropperJs(this.picture, {
      viewMode: 1,
      dragMode: "move",
      autoCropArea: 1,
      aspectRatio: ratio,
      background: false,
      toggleDragModeOnDblclick: false,
      ready: () => {
        if (saved && saved.data) {
          this.cropperJs.setData(saved.data);
        }
        this.ready = true;
      },
      cropend: () => this.save(),
      zoom: () => setTimeout(() => this.save(), 0),
    });
  }

  /**
   * @return {void}
   */
  destroy() {
    this.ready = false;
    if (this.cropperJs) {
      this.cropperJs.destroy();
      this.cropperJs = null;
    }
  }

  /**
   * Revokes the blob of the file chosen before.
   *
   * @return {void}
   */
  revoke() {
    if (this.objectUrl) {
      URL.revokeObjectURL(this.objectUrl);
      this.objectUrl = null;
    }
  }

  /**
   * Ratio of a cropper: its own one, else the proportion chosen (saved with its cropping), else free (NaN).
   *
   * @param {string} key
   * @param {Object|null} saved
   * @return {number}
   */
  ratioOf(key, saved) {
    const fixed = Cropper.parseRatio(this.tab(key)?.dataset.uploadCropperRatio);
    if (!Number.isNaN(fixed)) {
      return fixed;
    }
    if (!(key in this.freeRatios)) {
      this.freeRatios[key] = Cropper.parseRatio(saved ? saved.ratio : null);
    }
    return this.freeRatios[key];
  }

  /**
   * @param {string} key
   * @return {HTMLElement|null}
   */
  tab(key) {
    return this.tabs.find((tab) => tab.dataset.uploadCropperTab === key) || null;
  }

  /**
   * Chooses a tab: its cropper is shown, with its cropping.
   *
   * @param {HTMLElement} tab
   * @param {boolean} focus
   * @return {void}
   */
  select(tab, focus = false) {
    this.tabs.forEach((other) => {
      const selected = other === tab;
      other.setAttribute("aria-selected", selected ? "true" : "false");
      other.setAttribute("tabindex", selected ? "0" : "-1");
      other.classList.toggle("current", selected);
    });
    if (focus) {
      tab.focus();
    }
    if (this.panel && tab.id) {
      this.panel.setAttribute("aria-labelledby", tab.id);
    }
    if (this.current !== tab.dataset.uploadCropperTab) {
      this.current = tab.dataset.uploadCropperTab;
      this.build();
    }
  }

  /**
   * Arrows, Home and End on a tab (activation with the focus).
   *
   * @param {KeyboardEvent} event
   * @param {HTMLElement} tab
   * @return {void}
   */
  keydownTab(event, tab) {
    const index = this.tabs.indexOf(tab);
    const next = {
      ArrowRight: this.tabs[(index + 1) % this.tabs.length],
      ArrowDown: this.tabs[(index + 1) % this.tabs.length],
      ArrowLeft: this.tabs[(index - 1 + this.tabs.length) % this.tabs.length],
      ArrowUp: this.tabs[(index - 1 + this.tabs.length) % this.tabs.length],
      Home: this.tabs[0],
      End: this.tabs[this.tabs.length - 1],
    }[event.key];
    if (next) {
      event.preventDefault();
      this.select(next, true);
    }
  }

  /**
   * Arrows (move of the picture), + and - (zoom) on the zone of cropping.
   *
   * @param {KeyboardEvent} event
   * @return {void}
   */
  keydownArea(event) {
    if (!this.cropperJs || !this.ready) {
      return;
    }
    const step = Cropper.MOVE_STEP;
    const moves = {ArrowLeft: [-step, 0], ArrowRight: [step, 0], ArrowUp: [0, -step], ArrowDown: [0, step]};
    if (moves[event.key]) {
      this.cropperJs.move(...moves[event.key]);
    } else if (event.key === "+" || event.key === "=") {
      this.cropperJs.zoom(Cropper.ZOOM_STEP);
    } else if (event.key === "-") {
      this.cropperJs.zoom(-Cropper.ZOOM_STEP);
    } else {
      return;
    }
    event.preventDefault();
    this.save();
  }

  /**
   * Buttons of the tools: zoom_out, zoom_in, reset (the frame of the cropper by default, free without ratio).
   *
   * @param {string} action
   * @return {void}
   */
  action(action) {
    if (!this.cropperJs || !this.ready) {
      return;
    }
    if (action === "zoom_in" || action === "zoom_out") {
      this.cropperJs.zoom(action === "zoom_in" ? Cropper.ZOOM_STEP : -Cropper.ZOOM_STEP);
    } else if (action === "reset") {
      const fixed = Cropper.parseRatio(this.tab(this.current)?.dataset.uploadCropperRatio);
      this.freeRatios[this.current] = fixed;
      this.cropperJs.reset();
      this.cropperJs.setAspectRatio(fixed);
      this.updateRatioButtons(this.current, fixed);
    }
    this.save();
  }

  /**
   * A proportion for a cropper without ratio: free, the one of the picture or a fixed one.
   *
   * @param {HTMLElement} button
   * @return {void}
   */
  chooseRatio(button) {
    if (!this.cropperJs || !this.ready) {
      return;
    }
    const option = button.dataset.uploadCropperRatioOption;
    let ratio = NaN;
    if (option === "original") {
      const image = this.cropperJs.getImageData();
      ratio = image.naturalHeight > 0 ? image.naturalWidth / image.naturalHeight : NaN;
    } else if (option !== "free") {
      ratio = Cropper.parseRatio(option);
    }
    this.freeRatios[this.current] = ratio;
    this.cropperJs.setAspectRatio(ratio);
    this.updateRatioButtons(this.current, ratio, button);
    this.save();
  }

  /**
   * The buttons of proportions: shown for a cropper without ratio, the one chosen pressed.
   *
   * @param {string} key
   * @param {number} ratio
   * @param {HTMLElement|null} pressed - The button chosen; otherwise found by its ratio (free by default).
   * @return {void}
   */
  updateRatioButtons(key, ratio, pressed = null) {
    if (!this.ratios) {
      return;
    }
    const fixed = !Number.isNaN(Cropper.parseRatio(this.tab(key)?.dataset.uploadCropperRatio));
    this.ratios.hidden = fixed;
    if (!pressed) {
      pressed = this.ratioButtons.find((button) => {
        const option = button.dataset.uploadCropperRatioOption;
        return option !== "original" && (Number.isNaN(ratio) ? option === "free" : Math.abs(Cropper.parseRatio(option) - ratio) < 0.001);
      }) || this.ratioButtons.find((button) => button.dataset.uploadCropperRatioOption === "original");
    }
    this.ratioButtons.forEach((button) => {
      button.setAttribute("aria-pressed", button === pressed ? "true" : "false");
      button.classList.toggle("current", button === pressed);
    });
  }

  /**
   * Writes the cropping of the cropper shown, to generate at the save.
   *
   * @return {void}
   */
  save() {
    if (!this.cropperJs || !this.ready || !this.current) {
      return;
    }
    const datas = this.fieldValue(this.dataInput);
    const generate = this.fieldValue(this.generateInput);
    const ratio = this.freeRatios[this.current];
    datas[this.current] = {
      data: this.cropperJs.getData(true),
      imageData: this.cropperJs.getImageData(),
      cropBoxData: this.cropperJs.getCropBoxData(),
      cropCanvas: this.cropperJs.getCanvasData(),
      containerData: this.cropperJs.getContainerData(),
      ratio: Number.isFinite(ratio) ? ratio : null,
    };
    generate[this.current] = 1;
    this.writeField(datas, generate);
    Debug.log("Cropper - Save - " + this.current);
  }

  /**
   * The value of the field in the JSON of an input.
   *
   * @param {HTMLInputElement} input
   * @return {Object}
   */
  fieldValue(input) {
    const value = Cropper.parseObject(input.value)[this.fieldname];
    return value && typeof value === "object" && !Array.isArray(value) ? value : {};
  }

  /**
   * Writes the values of the field in the inputs (the other fields of the form are kept); the form is told of a change.
   *
   * @param {Object} datas - Croppings by key.
   * @param {Object} generate - Croppings to generate by key.
   * @return {void}
   */
  writeField(datas, generate) {
    let changed = false;
    [[this.dataInput, datas], [this.generateInput, generate]].forEach(([input, value]) => {
      const values = Cropper.parseObject(input.value);
      values[this.fieldname] = value;
      const json = JSON.stringify(values);
      changed = changed || json !== input.value;
      input.value = json;
    });
    this.updateCroppings();
    if (!changed) {
      return;
    }
    DomEventManager.dispatch("component::form.change", {
      field: this.upload,
      key: this.dataInput.getAttribute("id"),
      value: this.dataInput.value,
      change: true
    }, this.upload.formContainer);
  }

}
