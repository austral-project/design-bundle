/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
import { abstractComponent, DomEventManager } from "@austral/design";
import PictoSelector from "./picto-selector.js";

/**
 * Field of a picto (Austral:Form:Fields:Picto): Austral:Form:Fields:Picker in its appearance box, the box is the button
 * "choose".
 *
 *   <div class="picker appearance-box picto-field" data-picto-field>
 *     <input type="hidden" id="form_picto" name="form[picto]" data-picker-input>
 *     <button type="button" class="picker-box" data-picker-choose>
 *       <span class="picker-preview" data-picker-preview>…</span>…
 *     </button>
 *   </div>
 *
 * The box opens the selector of the pictos shared by the fields of the page (PictoSelector). A choice writes the name
 * of the picto (<library>/<name>) in the input (event "change") and its picto in the preview (from the IconRegistry);
 * "Delete the picto" of the selector empties them. Event "picto-field::change" on the element of the field, detail
 * {value, icon}.
 */
export default class PictoField extends abstractComponent {

  static initComponent() {
    super.initComponent("picto-field");
  }

  create() {
    this.input = this.element.querySelector("[data-picker-input]");
    this.preview = this.element.querySelector("[data-picker-preview]");
    this.chooseButton = this.element.querySelector("[data-picker-choose]");
  }

  addEventListener() {
    super.addEventListener();
    if (!this.input || !this.chooseButton) {
      return;
    }
    DomEventManager.addListener("click", (event) => {
      event.preventDefault();
      this.open();
    }, this.chooseButton);
  }

  /**
   * Opens the shared selector for this field.
   *
   * @return {Promise<void>}
   */
  async open() {
    const selector = PictoSelector.get();
    if (!selector || this.input.disabled) {
      return;
    }
    this.chooseButton.classList.add("load");
    try {
      await selector.open(this);
    } finally {
      this.chooseButton.classList.remove("load");
    }
  }

  /**
   * @return {string}
   */
  getValue() {
    return this.input ? this.input.value : "";
  }

  /**
   * Writes the name of a picto in the input ("" empties it) and its picto in the preview.
   *
   * @param {string} value
   * @param {object|null} icon The picto of the IconRegistry
   * @return {void}
   */
  setValue(value, icon = null) {
    this.input.value = value;
    if (this.preview) {
      this.preview.replaceChildren();
      const selector = PictoSelector.get();
      const picto = value !== "" && selector ? selector.preview(icon) : null;
      if (picto) {
        this.preview.appendChild(picto);
      }
    }
    this.input.dispatchEvent(new Event("change", {bubbles: true}));
    DomEventManager.dispatch("picto-field::change", {value: value, icon: icon}, this.element);
  }

}
DomEventManager.addListener("component::initialize", () => {
  PictoField.initComponent();
});
