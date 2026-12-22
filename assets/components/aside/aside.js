/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { A11yHelpers, Debug, DomEventManager } from "@austral/design";
import abstractComponent from "@austral/design/core/abstract/abstractComponent";

/**
 * Side panel (slide and fade by a CSS transition, see _aside.scss; class "right" for the right side).
 *
 *   <button type="button" data-aside-container="#filters-aside" data-aside-insert='{"#filters-aside .content": "…"}'>Filters</button>
 *   <div id="filters-aside" class="aside-container" data-aside="">… <button type="button" data-aside-close>Close</button></div>
 *
 * The buttons [data-aside-container="#id"] open it (aria-expanded, aria-controls); data-aside-insert fills elements
 * of the page before the opening (selector => HTML written by the server). Escape, a click outside and the buttons
 * [data-aside-close] close it. The focus goes into the panel and back to its button.
 * Events: component::action.open / component::action.close (on the element), component::aside.insert_finish,
 * component::open.finish / component::close.finish.
 *
 * Docked (class docked, see _aside.scss): from $breakpoints-aside-docked the panel is a column of the page
 * (--aside-docked: 1): no role, it does not open nor close; below, the panel with the role dialog. Checked at the
 * creation and when the window is resized; a panel open when it gets docked is closed without moving the focus.
 */
export default class Aside extends abstractComponent {

  static initComponent() {
    super.initComponent("aside");
  }

  create() {
    this.currentButton = null;
    this.dockable = this.element.classList.contains("docked");
    this.docked = null;
    this.buttons = this.element.id ? document.querySelectorAll("*[data-aside-container='#" + this.element.id + "']") : [];
    this.buttons.forEach((button) => {
      button.setAttribute("aria-controls", this.element.id);
      button.setAttribute("aria-expanded", "false");
    });
  }

  addEventListener() {
    super.addEventListener();
    DomEventManager.addListener("component::action.open", (event) => this.open(event.detail?.button ?? null), this.element);
    DomEventManager.addListener("component::action.close", () => this.close(), this.element);
    this.buttons.forEach((button) => {
      DomEventManager.addListener("click", (event) => {
        event.preventDefault();
        event.stopPropagation();
        this.isOpen() && this.currentButton === button ? this.close() : this.open(button);
      }, button);
    });
    this.element.querySelectorAll("*[data-aside-close]").forEach((button) => {
      DomEventManager.addListener("click", (event) => {
        event.preventDefault();
        event.stopPropagation();
        this.close();
      }, button);
    });
    // On the document: removed when the component is destroyed (reload of the content), see abstractComponent
    this.addExternalListener("keydown", (event) => {
      if (event.key === "Escape" && this.isOpen()) {
        this.close();
      }
    }, document);
    this.addExternalListener("click", (event) => {
      if (this.isOpen() && !this.element.contains(event.target)) {
        this.close();
      }
    }, document);
    if (this.dockable) {
      this.addExternalListener("resize", () => this.updateDocked(), window);
      this.updateDocked();
    }
  }

  /**
   * Docked panel: a column of the page from $breakpoints-aside-docked (--aside-docked: 1, see _aside.scss).
   *
   * @return {boolean}
   */
  isDocked() {
    return this.dockable && getComputedStyle(this.element).getPropertyValue("--aside-docked").trim() === "1";
  }

  /**
   * The role of a docked panel: none when it is a column of the page, dialog when it is a panel above the page. A
   * panel open when it gets docked is closed, its button reset, the focus left where it is.
   *
   * @return {void}
   */
  updateDocked() {
    const docked = this.isDocked();
    if (docked === this.docked) {
      return;
    }
    this.docked = docked;
    if (docked) {
      this.element.removeAttribute("role");
      if (this.isOpen()) {
        this.element.classList.remove("open");
        if (this.currentButton) {
          this.setButtonState(this.currentButton, false);
        }
        this.currentButton = null;
      }
    }
    else {
      this.element.setAttribute("role", "dialog");
    }
  }

  isOpen() {
    return this.element.classList.contains("open");
  }

  /**
   * @param {Element|null} button - The button which opens the panel.
   * @return {void}
   */
  open(button = null) {
    if (this.isDocked()) {
      return;
    }
    Debug.log("-- -- Component - Open : " + this.componentName + " -> " + this.uuid);
    if (this.currentButton && this.currentButton !== button) {
      this.setButtonState(this.currentButton, false);
    }
    this.currentButton = button;
    if (button?.dataset.asideInsert) {
      Object.entries(JSON.parse(button.dataset.asideInsert)).forEach(([selector, html]) => {
        const element = document.querySelector(selector);
        if (element) {
          element.innerHTML = html;
          DomEventManager.dispatch("component::aside.insert_finish", {"componentName": "aside", "insert": [selector, html]}, element);
        }
      });
    }
    this.element.classList.add("open");
    if (button) {
      this.setButtonState(button, true);
    }
    this.element.querySelector(A11yHelpers.getEnabledElementsSelector().join(","))?.focus();
    DomEventManager.dispatch("component::open.finish", {"componentName": this.componentName, "component": this});
  }

  close() {
    if (!this.isOpen()) {
      return;
    }
    Debug.log("-- -- Component - Close : " + this.componentName + " -> " + this.uuid);
    this.element.classList.remove("open");
    const button = this.currentButton;
    if (button) {
      this.setButtonState(button, false);
      button.focus();
    }
    this.currentButton = null;
    DomEventManager.dispatch("component::close.finish", {"componentName": this.componentName, "component": this, "elementClick": button});
  }

  /**
   * @param {Element} button
   * @param {boolean} open
   * @return {void}
   */
  setButtonState(button, open) {
    button.classList.toggle("open", open);
    button.classList.toggle("is-click", open);
    button.setAttribute("aria-expanded", open ? "true" : "false");
  }
}
DomEventManager.addListener("component::initialize", () => {
  Aside.initComponent();
});
