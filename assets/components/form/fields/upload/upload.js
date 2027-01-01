/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { abstractField, Config, Debug, DomEventManager, utils } from "@austral/design";
import Cropper from "./cropper/cropper.js";

/**
 * Upload of a file (3.1 behaviour): a click on the zone opens the file input, a file can be dropped on it, the file is
 * checked (MIME type, size, dimensions of a picture) then previewed.
 *
 *   <div class="file-upload-content" data-upload-file="" data-upload-file-options="{…}" data-upload-file-messages="{…}" data-upload-file-modal="#id">
 *
 * Classes of the element: is-dragover (a file is over the zone), loader (the file is read), has-error (the file is
 * refused, for ERROR_DURATION), edit (there is a file: the edit button is shown on hover).
 * Several files dropped on an upload of a collection with one template add an entry for each other file.
 * Event: component::upload.change {file} on the element, to give it a file.
 * With croppers, the picture is cropped in the modal (cropper/cropper.js, [data-upload-cropper]): Cropper.js is created
 * when the modal is opened (modal::<id>::open.finish) and destroyed when it is closed.
 */
export default class Upload extends abstractField {

  // Duration of the loader (ms): the circle of the loader is drawn in 1.5s, see _upload.scss.
  static LOADER_DURATION = 1500;

  // Duration of the display of the errors (ms), then the field comes back to its file.
  static ERROR_DURATION = 1500;

  static initComponent() {
    super.initComponent("upload-file");
  }

  /**
   * The files dropped: dataTransfer.files, else the items of kind "file" (some browsers fill only the items).
   *
   * @param {DragEvent} event
   * @return {File[]}
   */
  static droppedFiles(event) {
    const files = Array.from(event.dataTransfer?.files || []);
    if (files.length > 0) {
      return files;
    }
    return Array.from(event.dataTransfer?.items || [])
      .filter((item) => item.kind === "file")
      .map((item) => item.getAsFile())
      .filter((file) => file);
  }

  /**
   * Puts a file in the input of the field (the form sends the files of its inputs only).
   *
   * @param {File} file
   * @return {void}
   */
  setInputFile(file) {
    try {
      const dataTransfer = new DataTransfer();
      dataTransfer.items.add(file);
      this.input.files = dataTransfer.files;
    } catch (error) {
      Debug.log("Upload - the file can not be put in the input", error);
    }
  }

  /**
   * A drag of files: its types hold "Files", or it has no type at all (some browsers and systems, e.g. Firefox with a
   * file manager of Wayland, give no type while the file is dragged nor at the drop).
   *
   * @param {DragEvent} event
   * @return {boolean}
   */
  static isFileDrag(event) {
    const types = Array.from(event.dataTransfer?.types || []);
    return types.length === 0 || types.includes("Files");
  }

  /**
   * Escape closes the informations of a field (the tooltip of its button) without moving the pointer nor the focus, and
   * only them: the modal around stays open. They are shown again at the next hover or focus. Once by page.
   *
   * @return {void}
   */
  static initInfos() {
    if (Upload.infos) {
      return;
    }
    Upload.infos = true;
    document.addEventListener("keydown", (event) => {
      const helpers = event.key === "Escape" ? document.querySelectorAll(".file-upload-helper:not([data-upload-info-closed]):is(:hover, :focus-within)") : [];
      helpers.forEach((helper) => {
        helper.setAttribute("data-upload-info-closed", "");
        const open = () => {
          if (!helper.matches(":hover, :focus-within")) {
            helper.removeAttribute("data-upload-info-closed");
            helper.removeEventListener("mouseleave", open);
            helper.removeEventListener("focusout", later);
          }
        };
        const later = () => setTimeout(open, 0);
        helper.addEventListener("mouseleave", open);
        helper.addEventListener("focusout", later);
      });
      if (helpers.length > 0) {
        event.preventDefault();
        event.stopImmediatePropagation();
      }
    }, true);
  }

  create(element) {
    super.create(element);
    Upload.initInfos();
    this.options = Object.assign({
      "max-size": null,
      "mime-types": [],
      "image-sizes": {},
      "file-path": null,
      "mime-type-icons": "/bundles/australdesign/mime-type-files",
      "delete-field-element": null,
    }, JSON.parse(this.element.dataset.uploadFileOptions || "{}"));
    this.messages = JSON.parse(this.element.dataset.uploadFileMessages || "{}");
    this.input = this.element.querySelector(this.options["input-file"] || "input[type='file']");
    this.inputName = this.input.getAttribute("name");
    this.previewContainer = this.element.querySelector(".preview-file");
    this.errorContainer = this.element.querySelector(".error-content .messages-content");
    this.deleteInput = this.options["delete-field-element"] ? (this.formContainer || document).querySelector(this.options["delete-field-element"]) : null;
    this.modal = this.element.dataset.uploadFileModal ? document.querySelector(this.element.dataset.uploadFileModal) : null;
    const cropperElement = this.modal ? this.modal.querySelector("[data-upload-cropper]") : null;
    this.cropper = cropperElement ? new Cropper(this, cropperElement) : null;
    if (this.cropper && !this.cropper.enabled()) {
      this.cropper = null;
    }
    this.file = null;
    this.fileImageSize = {"width": 0, "height": 0};
    if (this.input.files.length > 0) {
      this.handleFile(this.input.files[0]);
    }
  }

  inputField() {
    return this.input;
  }

  addEventListener() {
    super.addEventListener();

    DomEventManager.addListener(["drag", "dragstart", "dragend", "dragover", "dragenter", "dragleave", "drop"], (event) => {
      event.preventDefault();
      event.stopPropagation();
    }, this.element);

    DomEventManager.addListener(["dragstart", "dragover", "dragenter"], (event) => {
      if (Upload.isFileDrag(event)) {
        this.element.classList.add("is-dragover");
      }
    }, this.element);

    DomEventManager.addListener(["dragleave", "dragend"], () => {
      this.element.classList.remove("is-dragover");
    }, this.element);

    // The zone opens the file input, not the edit button (it opens its modal) nor the click of the input itself
    DomEventManager.addListener("click", (event) => {
      if (event.target !== this.input && !event.target.closest?.(".button-edit-content")) {
        this.input.click();
      }
    }, this.element);

    DomEventManager.addListener("change", (event) => {
      if (event.target.files.length > 0) {
        DomEventManager.dispatch("component::upload.change", {"file": event.target.files[0]}, this.element);
      }
    }, this.input);

    DomEventManager.addListener("drop", (event) => {
      this.element.classList.remove("is-dragover");
      const files = Upload.droppedFiles(event);
      if (files.length > 0) {
        DomEventManager.dispatch("component::upload.change", {"file": files[0]}, this.element);
        this.dropInCollection(files.slice(1));
      }
    }, this.element);

    DomEventManager.addListener("component::upload.change", (event) => {
      // A file dropped (or given to an entry of a collection) goes in the input, so that the form sends it
      if (this.input.files[0] !== event.detail.file) {
        this.setInputFile(event.detail.file);
      }
      this.initNewFile(true, false);
      setTimeout(() => {
        this.removeDeleteFile();
        this.handleFile(event.detail.file);
        this.element.classList.remove("is-dragover");
        setTimeout(() => {
          this.element.classList.remove("loader");
        }, 300);
      }, Upload.LOADER_DURATION);
    }, this.element);

    // Cropping: Cropper.js needs the size of the modal, open
    if (this.cropper && this.modal.id) {
      this.addExternalListener("modal::" + this.modal.id + "::open.finish", () => this.cropper.open(), document);
      this.addExternalListener("modal::" + this.modal.id + "::close.finish", () => this.cropper.close(), document);
    }

    // Delete button of the modal (field deletable): the file is deleted at the save
    const deleteButton = this.modal ? this.modal.querySelector("[data-upload-file-delete]") : null;
    if (deleteButton) {
      DomEventManager.addListener("click", () => {
        this.deleteCurrentFile();
        DomEventManager.dispatch("modal::close", {}, this.modal);
      }, deleteButton);
    }
  }

  /**
   * Deletes the file of the field (button of the modal): the input of deletion of entity-file-bundle set to 1, the file
   * chosen removed, the field empty (the current file is no longer shown, nor given back after an error). A file chosen
   * afterwards cancels the deletion (removeDeleteFile).
   *
   * @return {void}
   */
  deleteCurrentFile() {
    Debug.log("-- Component - Upload - Delete the current file");
    if (!this.deleteInput) {
      return;
    }
    this.deleteInput.value = 1;
    this.options["file-path"] = null;
    this.cropper?.clear();
    this.input.value = null;
    this.element.classList.remove('edit');
    this.previewContainer.innerHTML = "";
    this.initNewFile(false, false);
    DomEventManager.dispatch("component::form.change", {
      field: this,
      key: this.input.getAttribute("id"),
      value: null,
      change: true
    }, this.formContainer);
  }

  /**
   * Other files dropped: an entry of the collection is added for each one, when the collection has one template.
   *
   * @param {File[]} files
   * @return {void}
   */
  dropInCollection(files) {
    const collectionElement = files.length > 0 ? this.element.closest("[data-collection]") : null;
    const collection = collectionElement ? Config.getComponentByElement("collection", collectionElement) : null;
    const templates = collection ? Object.keys(collection.collectionParameters.templates) : [];
    if (templates.length !== 1) {
      return;
    }
    files.forEach((file) => {
      collection.elementAdd(templates[0]);
      const upload = collection.container.lastElementChild?.querySelector("*[data-upload-file]");
      if (upload) {
        DomEventManager.dispatch("component::upload.change", {"file": file}, upload);
      }
    });
  }

  /**
   * @return {File|null} The file chosen, sent by Request.js.
   */
  uploadFile() {
    return this.file;
  }

  /**
   * Removes the file chosen: the field comes back to its current file; without one chosen, the current file is
   * deleted (input of deletion of entity-file-bundle).
   *
   * @return {void}
   */
  deleteFile() {
    Debug.log("-- Component - Upload - Delete");
    if (!this.file && this.deleteInput) {
      this.deleteInput.value = 1;
      this.cropper?.clear();
      this.initNewFile(false, false);
    }
    else {
      this.initNewFile(false, true);
    }
    this.input.value = null;
  }

  removeDeleteFile() {
    if (this.deleteInput) {
      this.deleteInput.value = null;
    }
  }

  /**
   * @param {boolean} loader - The file is read (is-dragover and loader).
   * @param {boolean} initial - Back to the current file of the object.
   * @return {void}
   */
  initNewFile(loader, initial) {
    this.file = null;
    this.fileImageSize = {"width": 0, "height": 0};
    this.previewContainer.innerHTML = "";
    this.element.classList.remove("has-error");
    if (this.options["file-path"] && initial === true) {
      this.preview(this.options["file-path"]);
    }
    if (initial === true) {
      this.cropper?.restore();
    }
    else {
      this.element.classList.remove("edit");
    }
    if (loader) {
      this.element.classList.add("is-dragover", "loader");
    }
  }

  /**
   * Checks the file then previews it.
   *
   * @param {File} file
   * @return {void}
   */
  handleFile(file) {
    this.file = file;
    this.errorContainer.innerHTML = "";
    let hasError = false;
    const mimeTypes = this.options["mime-types"] || [];
    if (mimeTypes.length > 0 && !mimeTypes.includes(file.type)) {
      hasError = true;
      this.addError("mime-types", {"%type%": file.type || this.extension(file), "%types%": mimeTypes.join(", ")});
    }
    const sizeLimit = this.options["max-size"];
    if (sizeLimit && file.size > sizeLimit) {
      hasError = true;
      this.addError("max-size", {"%size%": utils.file.fileSizeHumanize(file.size), "%limit%": utils.file.fileSizeHumanize(sizeLimit)});
    }
    if (hasError) {
      this.viewError();
    }
    else if (file.type.startsWith("image/")) {
      this.handleImage(file);
    }
    else {
      this.preview(this.options["mime-type-icons"] + "/" + this.extension(file) + ".png", this.options["mime-type-icons"] + "/default.png");
      this.element.classList.add("edit");
      this.cropper?.setFile(null);
      this.updateModal();
    }
  }

  /**
   * Checks the dimensions of a picture (image-sizes: min_width, max_width, min_height, max_height) then draws it.
   *
   * @param {File} file
   * @return {void}
   */
  handleImage(file) {
    const sizes = this.options["image-sizes"] || {};
    const reader = new FileReader();
    reader.onload = (event) => {
      const img = new Image();
      img.onload = () => {
        const width = img.width;
        const height = img.height;
        if ((sizes.min_width && width < sizes.min_width) || (sizes.min_height && height < sizes.min_height)) {
          this.addError("dimension-min", {"%dimension%": width + "x" + height, "%limit%": this.dimension(sizes.min_width, sizes.min_height)});
          this.viewError();
          return;
        }
        if ((sizes.max_width && width > sizes.max_width) || (sizes.max_height && height > sizes.max_height)) {
          this.addError("dimension-max", {"%dimension%": width + "x" + height, "%limit%": this.dimension(sizes.max_width, sizes.max_height)});
          this.viewError();
          return;
        }
        this.fileImageSize = {"width": width, "height": height};
        const widthMax = Math.max(this.previewContainer.offsetWidth, 400);
        const heightMax = Math.max(this.previewContainer.offsetHeight, 400);
        const size = utils.dom.calcFinalSize(width, height, widthMax, heightMax);
        const canvas = document.createElement("canvas");
        canvas.width = size.width;
        canvas.height = size.height;
        canvas.getContext("2d").drawImage(img, 0, 0, canvas.width, canvas.height);
        this.previewContainer.innerHTML = "";
        this.previewContainer.append(canvas);
        this.element.classList.add("edit");
        this.cropper?.setFile(file);
        this.updateModal(canvas.toDataURL());
      };
      img.src = event.target.result;
    };
    reader.readAsDataURL(file);
  }

  /**
   * Picture of the preview; fallback replaces it when it does not exist (icon of an unknown extension).
   *
   * @param {string} src
   * @param {string|null} fallback
   * @return {void}
   */
  preview(src, fallback = null) {
    const img = document.createElement("img");
    img.alt = this.file ? this.file.name : "";
    if (fallback) {
      img.addEventListener("error", () => { img.src = fallback; }, {once: true});
    }
    img.src = src;
    this.previewContainer.innerHTML = "";
    this.previewContainer.append(img);
  }

  /**
   * Values of the default modal (data-upload-file-value) and its preview, for the file chosen.
   *
   * @param {string|null} src - Preview of a picture.
   * @return {void}
   */
  updateModal(src = null) {
    if (!this.modal || !this.file) {
      return;
    }
    this.modal.querySelectorAll("*[data-upload-file-value]").forEach((element) => {
      const value = this.getValueFileByKey(element.dataset.uploadFileValue);
      element.hidden = !value;
      const content = element.querySelector("dd");
      if (content) {
        content.textContent = value || "";
      }
    });
    const preview = this.modal.querySelector(".file-upload-modal-preview");
    const current = this.previewContainer.querySelector("img");
    if (preview) {
      preview.innerHTML = "";
      if (src || current) {
        const img = document.createElement("img");
        img.alt = this.file.name;
        img.src = src || current.src;
        preview.append(img);
      }
    }
    // The download link is the one of the current file, not of the file chosen
    const download = this.modal.querySelector(".file-upload-download");
    if (download) {
      download.style.display = "none";
    }
  }

  /**
   * @param {string} key - name, size, type or dimensions.
   * @return {string|null}
   */
  getValueFileByKey(key) {
    if (!this.file) {
      return null;
    }
    const values = {
      "name": this.file.name,
      "size": utils.file.fileSizeHumanize(this.file.size),
      "type": this.extension(this.file),
      "dimensions": this.fileImageSize.width && this.fileImageSize.height ? this.fileImageSize.width + " x " + this.fileImageSize.height + " px" : null,
    };
    return values[key] ?? null;
  }

  /**
   * @param {File} file
   * @return {string} Extension of the file, in lower case.
   */
  extension(file) {
    const parts = file.name.split(".");
    return parts.length > 1 ? parts.pop().toLowerCase() : "default";
  }

  /**
   * @param {number|null} width
   * @param {number|null} height
   * @return {string} "<width>x<height>", "?" for a dimension without limit.
   */
  dimension(width, height) {
    return (width || "?") + "x" + (height || "?");
  }

  /**
   * @param {string} key - Key of the message (data-upload-file-messages): mime-types, max-size, dimension-min, dimension-max.
   * @param {Object<string, string>} replace - Placeholders and their values.
   * @return {void}
   */
  addError(key, replace) {
    let message = this.messages[key] || key;
    Object.entries(replace).forEach(([placeholder, value]) => {
      message = message.replaceAll(placeholder, value);
    });
    const error = document.createElement("li");
    error.textContent = message;
    // Not in the template: an empty alert is read at the loading of the page, once by field
    this.errorContainer.closest(".error-content")?.setAttribute("role", "alert");
    this.errorContainer.append(error);
  }

  /**
   * Shows the errors, then comes back to the current file.
   *
   * @return {void}
   */
  viewError() {
    this.element.classList.remove("edit");
    this.element.classList.add("has-error");
    setTimeout(() => {
      this.deleteFile();
      this.element.classList.remove("has-error");
    }, Upload.ERROR_DURATION);
  }

}
DomEventManager.addListener("component::initialize", () => {
  Upload.initComponent();
});
