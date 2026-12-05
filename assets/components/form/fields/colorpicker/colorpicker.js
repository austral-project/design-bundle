/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { abstractField, DomEventManager } from "@austral/design";
import '@simonwep/pickr/dist/themes/classic.min.css';
import Pickr from '@simonwep/pickr';

/**
 * Colorpicker (Pickr, theme classic) on a text field: the color is shown in the preview of the row and the value of
 * the field is the color in hexadecimal.
 *
 *   <input type="text" data-colorpicker="" data-colorpicker-options="{…}"/>
 *
 * The preview is the [data-colorpicker-preview] of the row (Austral:Form:Row typeField="color-picker"), otherwise an
 * element added before the field. The options are those of Pickr, in JSON (colorpicker_options of a ColorField of
 * form-bundle): swatches (null: none), components {preview, palette, opacity, hue, interaction {hex, rgba, hsla, hsva,
 * cmyk, input, clear, save}}; components and interaction are merged with the defaults.
 * A click on the field opens the picker, a color typed in the field is shown in it.
 * Event: component::form.change {field, key, change} on the form.
 */
export default class Colorpicker extends abstractField {

  // Swatches by default (as in 3.1)
  static SWATCHES = [
    "#000", "#444", "#666", "#999", "#ccc", "#eee", "#f3f3f3", "#fff",
    "#f00", "#f90", "#ff0", "#0f0", "#0ff", "#00f", "#90f", "#f0f",
    "#f4cccc", "#fce5cd", "#fff2cc", "#d9ead3", "#d0e0e3", "#cfe2f3", "#d9d2e9", "#ead1dc",
    "#ea9999", "#f9cb9c", "#ffe599", "#b6d7a8", "#a2c4c9", "#9fc5e8", "#b4a7d6", "#d5a6bd",
    "#e06666", "#f6b26b", "#ffd966", "#93c47d", "#76a5af", "#6fa8dc", "#8e7cc3", "#c27ba0",
    "#c00", "#e69138", "#f1c232", "#6aa84f", "#45818e", "#3d85c6", "#674ea7", "#a64d79",
    "#900", "#b45f06", "#bf9000", "#38761d", "#134f5c", "#0b5394", "#351c75", "#741b47",
    "#600", "#783f04", "#7f6000", "#274e13", "#0c343d", "#073763", "#20124d", "#4c1130"
  ];

  static initComponent() {
    super.initComponent("colorpicker");
  }

  create(element) {
    super.create(element);

    let options = {};
    try {
      options = JSON.parse(this.element.dataset.colorpickerOptions) || {};
    } catch (e) {
      options = {};
    }

    const components = options.components || {};
    this.colorPickerOptions = Object.assign({
      theme:    "classic",
      swatches: Colorpicker.SWATCHES,
    }, options, {
      el:         this.previewElement(),
      components: Object.assign({
        preview: true,
        palette: false,
        opacity: false,
        hue:     false,
      }, components, {
        interaction: Object.assign({
          hex:   false,
          rgba:  false,
          hsla:  false,
          hsva:  false,
          cmyk:  false,
          input: false,
          clear: false,
          save:  false,
        }, components.interaction || {}),
      }),
    });
    if (this.element.value) {
      this.colorPickerOptions.default = this.element.value;
    }

    this.initialValue = this.element.value;
    this.pickr = Pickr.create(this.colorPickerOptions);
    this.pickr.on("change", (color) => {
      this.pickr.applyColor(true);
      this.setValue(color);
    });
    this.pickr.on("swatchselect", (color) => {
      this.setValue(color);
      this.pickr.hide();
    });
    this.pickr.on("save", (color) => {
      this.setValue(color);
      this.pickr.hide();
    });
    this.pickr.on("clear", () => {
      this.setValue(null);
    });
  }

  /**
   * Element of the preview: the [data-colorpicker-preview] of the row, otherwise an element added before the field.
   *
   * @returns {HTMLElement}
   */
  previewElement() {
    let preview = this.fieldRow ? this.fieldRow.querySelector("[data-colorpicker-preview]") : null;
    if (!preview) {
      preview = document.createElement("div");
      preview.classList.add("colorpicker-preview");
      this.element.before(preview);
    }
    return preview;
  }

  /**
   * Writes the color in the field (hexadecimal, empty without color) and dispatches the change.
   *
   * @param {Object|null} color HSVaColor of Pickr
   */
  setValue(color) {
    this.element.value = color ? color.toHEXA().toString() : "";
    this.dispatchChange();
  }

  dispatchChange() {
    DomEventManager.dispatch("component::form.change", {
      field:  this,
      key:    this.element.getAttribute("id"),
      change: (this.initialValue !== this.element.value)
    }, this.formContainer);
  }

  addEventListener() {
    super.addEventListener();
    DomEventManager.addListener("click", () => {
      this.pickr.show();
    }, this.element);
    DomEventManager.addListener("keyup", () => {
      if (this.pickr.setColor(this.element.value, true)) {
        this.pickr.applyColor(true);
      }
      this.dispatchChange();
    }, this.element);
  }
}

DomEventManager.addListener("component::initialize", () => {
  Colorpicker.initComponent();
});
