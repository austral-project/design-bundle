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
import Confirm from "../confirm/confirm.js";

/**
 * Select status (Twig component Austral:SelectStatus): the button of the current value opens the menu of the choices.
 *
 *   <div data-select-status="" data-reload-trigger-ignore="">
 *     <span data-select-status-overlay=""></span>
 *     <button type="button" aria-haspopup="menu" aria-expanded="false" aria-controls="status-menu" data-select-status-toggle="">…</button>
 *     <ul id="status-menu" role="menu" data-select-status-menu="">
 *       <li role="none"><a href="…" role="menuitemradio" aria-checked="false" tabindex="-1" data-select-status-item="" data-reload-trigger="">…</a></li>
 *     </ul>
 *   </div>
 *
 * Open (class open, aria-expanded), the menu is placed under the button, or above it when there is not enough space
 * under it (class is-up): its position is fixed (it is not cut by a scrolling container, e.g. the table of a list),
 * written in the CSS variables --select-status-menu-top, --select-status-menu-left and --select-status-toggle-width
 * (CSSOM, allowed by the CSP) at the opening, at a scroll and at a resize; on mobile the styles make it a panel at the
 * bottom of the screen, over the overlay.
 * The focus goes to the checked item (or the first one); keyboard: the arrows, Home and End move between the items,
 * Escape closes the menu and gives the focus back to the button, Tab closes it; a click on the overlay or outside the
 * component closes it.
 *
 * An item changes the value by itself (a link or a form with data-reload-trigger, sent by the ReloadTrigger module);
 * the menu is closed at the click (capture phase: before the listeners of the item), the focus given back to the
 * button. An item with confirm is a button [data-confirm] (component confirm, an action of the page): when the user
 * confirms ("confirm::accepted"), its form is sent (method post), or its URL (data-select-status-url, method get) is
 * loaded by the ReloadTrigger module, else by the browser; only a URL of the site is loaded (Confirm.isSameOrigin()).
 * A disabled item (aria-disabled: the current choice, a choice without URL) does nothing.
 */
export default class SelectStatus extends abstractComponent {

  // Space between the button and the menu, and between the menu and the edges of the screen (px)
  static GAP = 4;

  static initComponent() {
    super.initComponent("select-status");
  }

  create() {
    this.toggle = this.element.querySelector("[data-select-status-toggle]");
    this.menu = this.element.querySelector("[data-select-status-menu]");
    this.overlay = this.element.querySelector("[data-select-status-overlay]");
    this.items = this.menu ? [...this.menu.querySelectorAll("[data-select-status-item]")] : [];
  }

  addEventListener() {
    super.addEventListener();
    if (!this.toggle || !this.menu) {
      return;
    }
    DomEventManager.addListener("click", (event) => {
      event.preventDefault();
      this.isOpen() ? this.close(false) : this.open();
    }, this.toggle);
    DomEventManager.addListener("keydown", (event) => {
      if (event.key === "ArrowDown" || event.key === "ArrowUp") {
        event.preventDefault();
        this.open(event.key === "ArrowUp" ? "last" : "checked");
      }
    }, this.toggle);
    DomEventManager.addListener("keydown", (event) => this.keydown(event), this.menu);
    if (this.overlay) {
      DomEventManager.addListener("click", () => this.close(true), this.overlay);
    }
    // Capture phase: the menu is closed before the listeners of the item (confirm, ReloadTrigger), so the focus that
    // they keep (e.g. the confirmation modal, to give it back at its closing) is the one of the button
    DomEventManager.addListener("click", (event) => {
      const item = event.target instanceof Element ? event.target.closest("[data-select-status-item]") : null;
      if (!item || !this.menu.contains(item)) {
        return;
      }
      if (item.getAttribute("aria-disabled") === "true") {
        event.preventDefault();
        return;
      }
      this.close(true);
    }, this.element, true);
    DomEventManager.addListener("confirm::accepted", (event) => {
      const button = event.detail?.button;
      if (button instanceof Element && this.element.contains(button)) {
        this.send(button);
      }
    }, this.element);
    // On the document and the window: removed when the component is destroyed (reload of the content), see
    // abstractComponent
    this.addExternalListener("click", (event) => {
      if (this.isOpen() && !this.element.contains(event.target)) {
        this.close(false);
      }
    }, document);
    this.addExternalListener("scroll", () => {
      if (this.isOpen()) {
        this.place();
      }
    }, window, {capture: true, passive: true});
    this.addExternalListener("resize", () => {
      if (this.isOpen()) {
        this.place();
      }
    }, window);
  }

  /**
   * @return {boolean}
   */
  isOpen() {
    return this.element?.classList.contains("open") ?? false;
  }

  /**
   * Opens the menu and gives the focus to an item.
   *
   * @param {string} focus - "checked" (the checked item, else the first one), "first" or "last"
   * @return {void}
   */
  open(focus = "checked") {
    if (!this.isOpen()) {
      Debug.log("-- -- Component - Open : " + this.componentName + " -> " + this.uuid);
      this.element.classList.add("open");
      this.toggle.setAttribute("aria-expanded", "true");
      this.place();
    }
    const checked = this.items.find((item) => item.getAttribute("aria-checked") === "true");
    const item = focus === "last" ? this.items[this.items.length - 1] : (focus === "checked" && checked ? checked : this.items[0]);
    item?.focus();
  }

  /**
   * Closes the menu.
   *
   * @param {boolean} focusToggle - Gives the focus back to the button.
   * @return {void}
   */
  close(focusToggle) {
    if (!this.isOpen()) {
      return;
    }
    Debug.log("-- -- Component - Close : " + this.componentName + " -> " + this.uuid);
    this.element.classList.remove("open");
    this.toggle.setAttribute("aria-expanded", "false");
    if (focusToggle) {
      this.toggle.focus();
    }
  }

  /**
   * Places the menu under the button, or above it when there is not enough space under it and more above it, kept in
   * the screen. The boxes are measured first, then the variables are written.
   *
   * @return {void}
   */
  place() {
    const toggleBox = this.toggle.getBoundingClientRect();
    const height = this.menu.offsetHeight;
    const width = this.menu.offsetWidth;
    const below = window.innerHeight - toggleBox.bottom;
    const above = toggleBox.top;
    const up = below < height + SelectStatus.GAP * 2 && above > below;
    const top = up ? toggleBox.top - height - SelectStatus.GAP : toggleBox.bottom + SelectStatus.GAP;
    const left = Math.max(SelectStatus.GAP, Math.min(toggleBox.left, window.innerWidth - width - SelectStatus.GAP));
    this.element.classList.toggle("is-up", up);
    this.element.style.setProperty("--select-status-menu-top", Math.round(Math.max(SelectStatus.GAP, top)) + "px");
    this.element.style.setProperty("--select-status-menu-left", Math.round(left) + "px");
    this.element.style.setProperty("--select-status-toggle-width", Math.round(toggleBox.width) + "px");
  }

  /**
   * Keyboard of the menu.
   *
   * @param {KeyboardEvent} event
   * @return {void}
   */
  keydown(event) {
    const index = this.items.indexOf(document.activeElement);
    switch (event.key) {
      case "ArrowDown":
        event.preventDefault();
        this.items[(index + 1) % this.items.length]?.focus();
        break;
      case "ArrowUp":
        event.preventDefault();
        this.items[(index - 1 + this.items.length) % this.items.length]?.focus();
        break;
      case "Home":
        event.preventDefault();
        this.items[0]?.focus();
        break;
      case "End":
        event.preventDefault();
        this.items[this.items.length - 1]?.focus();
        break;
      case "Escape":
        event.preventDefault();
        event.stopPropagation();
        this.close(true);
        break;
      case "Tab":
        this.close(false);
        break;
      case " ":
        // A link is activated by Enter only: Space activates the items as the buttons
        if (index !== -1 && this.items[index].tagName === "A") {
          event.preventDefault();
          this.items[index].click();
        }
        break;
    }
  }

  /**
   * Changes the value to the choice of a confirmed item: its form (method post), sent by requestSubmit (the
   * ReloadTrigger module sends it in AJAX), or its URL (method get), loaded by the ReloadTrigger module when the page
   * uses it, else by the browser.
   *
   * @param {Element} button
   * @return {void}
   */
  send(button) {
    const form = button.closest("[data-select-status-form]");
    if (form instanceof HTMLFormElement) {
      if (typeof form.requestSubmit === "function") {
        form.requestSubmit();
      } else {
        HTMLFormElement.prototype.submit.call(form);
      }
      return;
    }
    const url = button.getAttribute("data-select-status-url");
    if (!url) {
      return;
    }
    if (!Confirm.isSameOrigin(url)) {
      Debug.log("SelectStatus - data-select-status-url is not a URL of the site: " + url);
      return;
    }
    if (!button.hasAttribute("data-reload-trigger-uuid")) {
      DomEventManager.dispatch("reload-trigger::add", {element: button, clickEvent: false, options: {pathUrl: url}});
    }
    if (button.hasAttribute("data-reload-trigger-uuid")) {
      DomEventManager.dispatch("reloadTrigger::send", {pathUrl: url}, button);
      return;
    }
    window.location.assign(url);
  }
}
DomEventManager.addListener("component::initialize", () => {
  SelectStatus.initComponent();
});
