/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { Debug, DomEventManager } from "@austral/design";
import abstractComponent from "@austral/design/core/abstract/abstractComponent";

/**
 * Opens and closes an element (height animated by a CSS transition, see toggle.scss).
 *
 * Opening: class is-opening, the height goes from 0 to the height of the content, then the class open (and the height
 * auto) at the end of the transition. Closing: the class open is removed first (class is-closing), then the height goes
 * to 0. The styles of .open (overflow visible...) apply only to the element at its full height.
 *
 *   <button type="button" data-toggle-container="#filters">Filters</button>
 *   <div id="filters" data-toggle="" data-toggle-elements-add-class=".list">…</div>
 *
 * The buttons [data-toggle-container="#id"] open and close it (aria-expanded, aria-controls); the elements of
 * data-toggle-elements-add-class get the class toggle-open while it is open (disclosure pattern: it stays open until
 * a button closes it).
 * Events: component::action.open / component::action.close (on the element), component::open.finish /
 * component::close.finish.
 */
export default class Toggle extends abstractComponent {

  static initComponent() {
    super.initComponent("toggle");
  }

  create() {
    this.element.classList.add("toggle-element");
    this.elementsToAddClass = this.element.dataset.toggleElementsAddClass ? document.querySelectorAll(this.element.dataset.toggleElementsAddClass) : [];
    this.buttons = this.element.id ? document.querySelectorAll("*[data-toggle-container='#" + this.element.id + "']") : [];
    this.buttons.forEach((button) => {
      button.setAttribute("aria-controls", this.element.id);
      button.setAttribute("aria-expanded", this.isOpen() ? "true" : "false");
    });
  }

  addEventListener() {
    super.addEventListener();
    DomEventManager.addListener("component::action.open", () => this.open(), this.element);
    DomEventManager.addListener("component::action.close", () => this.close(), this.element);
    this.buttons.forEach((button) => {
      DomEventManager.addListener("click", (event) => {
        event.preventDefault();
        this.toggleOpenClose();
      }, button);
    });
    this.element.addEventListener("transitionend", (event) => {
      if (event.target !== this.element || event.propertyName !== "height") {
        return;
      }
      if (this.element.classList.contains("is-opening")) {
        this.finishOpen();
      }
      else if (this.element.classList.contains("is-closing")) {
        this.finishClose();
      }
    });
  }

  /**
   * Open or opening.
   *
   * @return {boolean}
   */
  isOpen() {
    return this.element.classList.contains("open") || this.element.classList.contains("is-opening");
  }

  /**
   * The height is animated (no transition: prefers-reduced-motion, duration 0).
   *
   * @return {boolean}
   */
  hasTransition() {
    return window.getComputedStyle(this.element).transitionDuration.split(",").some((duration) => parseFloat(duration) > 0);
  }

  toggleOpenClose() {
    this.isOpen() ? this.close() : this.open();
  }

  open() {
    if (this.isOpen()) {
      return;
    }
    Debug.log("-- -- Component - Open : " + this.componentName + " -> " + this.uuid);
    // The height before the class is-opening (its height: auto has no transition), fixed, then a reflow, then the
    // height of the content: the transition needs two values (as close())
    const from = this.element.offsetHeight;
    this.element.classList.remove("is-closing");
    this.element.classList.add("is-opening");
    this.element.style.height = from + "px";
    void this.element.offsetHeight;
    const to = this.element.scrollHeight;
    this.element.style.height = to + "px";
    this.setButtonsState(true);
    this.elementsToAddClass.forEach((el) => el.classList.add("toggle-open"));
    // No transitionend without transition or when the height does not change
    if (!this.hasTransition() || from === to) {
      this.finishOpen();
      return;
    }
    this.finishLater("is-opening", () => this.finishOpen());
  }

  /**
   * finishLater
   * Ends an opening or a closing after the duration of the transition when no transitionend comes (a transition
   * cancelled, the element hidden by a parent...): the height is never left fixed (the children of an element opened
   * inside it would be cut).
   *
   * @param {string} state - is-opening or is-closing
   * @param {Function} finish
   * @return {void}
   */
  finishLater(state, finish) {
    window.clearTimeout(this.finishTimer);
    const durations = window.getComputedStyle(this.element).transitionDuration.split(",").map((duration) => parseFloat(duration) * (duration.trim().endsWith("ms") ? 1 : 1000));
    this.finishTimer = window.setTimeout(() => {
      if (this.element && this.element.classList.contains(state)) {
        finish();
      }
    }, Math.max(0, ...durations) + 50);
  }

  /**
   * End of the opening: the class open, the height of the content.
   *
   * @return {void}
   */
  finishOpen() {
    window.clearTimeout(this.finishTimer);
    this.element.classList.remove("is-opening");
    this.element.classList.add("open");
    this.element.style.height = "auto";
    DomEventManager.dispatch("component::open.finish", {"componentName": this.componentName, "component": this});
  }

  close() {
    if (!this.isOpen()) {
      return;
    }
    Debug.log("-- -- Component - Close : " + this.componentName + " -> " + this.uuid);
    // The class open first, then from "auto" to a fixed height, then 0: the transition needs two values, and a
    // reflow between them (offsetHeight), otherwise the browser sees only the last one
    const from = this.element.offsetHeight;
    this.element.classList.remove("open", "is-opening");
    this.element.classList.add("is-closing");
    this.element.style.height = from + "px";
    void this.element.offsetHeight;
    this.element.style.height = "";
    this.setButtonsState(false);
    this.elementsToAddClass.forEach((el) => el.classList.remove("toggle-open"));
    if (!this.hasTransition() || 0 === from) {
      this.finishClose();
      return;
    }
    this.finishLater("is-closing", () => this.finishClose());
  }

  /**
   * End of the closing.
   *
   * @return {void}
   */
  finishClose() {
    window.clearTimeout(this.finishTimer);
    this.element.classList.remove("is-closing");
    DomEventManager.dispatch("component::close.finish", {"componentName": this.componentName, "component": this});
  }

  /**
   * @param {boolean} open
   * @return {void}
   */
  setButtonsState(open) {
    this.buttons.forEach((button) => {
      button.classList.toggle("open", open);
      button.setAttribute("aria-expanded", open ? "true" : "false");
    });
  }
}
DomEventManager.addListener("component::initialize", () => {
  Toggle.initComponent();
});
