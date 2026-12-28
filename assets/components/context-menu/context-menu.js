/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { DomEventManager, utils } from "@austral/design";

/**
 * Context menu of the administration (menu of a click-actions element, right click on a list row): one element
 * #contextmenu-page, created on first use, filled with a copy of a template and positioned at the cursor.
 *
 * Opened from JavaScript (initTemplate() then open()), or by a right click in an element with the selector of its
 * template: a <template>, or any element whose content is copied (e.g. the menu of the actions of a row of a list,
 * #<id of the row>-actions):
 *
 *   <tr data-context-menu="#row-12-actions">…</tr>
 *   <template id="row-12-actions">…</template>
 *
 * The menu of the browser stays on a link, a field, a selected text, and with a key Ctrl, Shift, Alt or Cmd (open a
 * link in a new tab, copy...). A click on a link or a button of the menu closes it, after its action.
 */
class ContextMenu {

  constructor() {
    this.contextMenu = null;
  }

  getElement() {
    if(!this.contextMenu) {
      this.contextMenu = document.createElement("div");
      this.contextMenu.id = "contextmenu-page";
      this.contextMenu.classList.add('toast-container');
      this.initPosition();
      // An action of the menu closes it, once its own listeners have run (a form is sent by the click)
      this.contextMenu.addEventListener("click", (event) => {
        if (event.target instanceof Element && event.target.closest("a[href], button")) {
          window.setTimeout(() => this.close(), 0);
        }
      });
      document.body.append(this.contextMenu);
    }
    return this.contextMenu;
  }

  initPosition() {
    this.getElement().style.position = "fixed";
    this.getElement().style.opacity = 0;
    this.getElement().style.pointerEvents = "none";
  }

  initTemplate(template) {
    const element = this.getElement();
    element.innerHTML = template.innerHTML;
    // The copy gets its own components: the identifiers of the components of the template are removed
    [].forEach.call(element.querySelectorAll("*"), (el) => {
      [...el.attributes].forEach((attribute) => {
        if(/^data-component-.+-uuid$/.test(attribute.name)) {
          el.removeAttribute(attribute.name);
        }
      });
    });
    DomEventManager.dispatch("components::load", {timeout: 0});
  }

  isOpen() {
    return this.contextMenu !== null && this.contextMenu.classList.contains("is-open");
  }

  open(event) {
    const element = this.getElement();
    element.classList.add('is-open');
    element.style.bottom = "auto";
    element.style.position = "fixed";
    element.style.top = event.clientY+"px";
    if (!utils.dom.elementInViewport(element)) {
      element.style.bottom = (window.innerHeight - event.clientY)+"px";
      element.style.top = "auto";
    }
    element.style.pointerEvents = "all";
    element.style.left = event.clientX+"px";
    let limit = element.offsetLeft+element.offsetWidth;
    if(limit > window.innerWidth)
    {
      element.style.left = event.clientX-(limit-window.innerWidth)+"px";
    }
    DomEventManager.dispatch("contextmenu.open", {event: event});

    element.style.opacity = 1;
    document.body.classList.add('overflow-hidden');
  }

  close() {
    if(!this.contextMenu) {
      return;
    }
    DomEventManager.dispatch("contextmenu.close", {});
    this.initPosition();
    this.contextMenu.innerHTML = "";
    this.contextMenu.removeAttribute("style");
    this.contextMenu.classList.remove('is-open');
    document.body.classList.remove('overflow-hidden');
  }

}

export const contextMenu = new ContextMenu();

/**
 * True when the right click keeps the menu of the browser: on a link, a field or a selected text, or with a key.
 *
 * @param {MouseEvent} event
 * @return {boolean}
 */
const keepsBrowserMenu = (event) => {
  if (event.ctrlKey || event.shiftKey || event.altKey || event.metaKey) {
    return true;
  }
  if (event.target instanceof Element && event.target.closest("a[href], input, textarea, select, [contenteditable]")) {
    return true;
  }
  const selection = window.getSelection();
  return selection !== null && !selection.isCollapsed && selection.toString().trim() !== "";
};

// Right click in an element [data-context-menu]: its template (or the content of the element) in the menu, at the
// cursor. The default menu of the browser is prevented, so the module Page does not close the menu it opens.
DomEventManager.addListener("contextmenu", (event) => {
  const trigger = event.target instanceof Element ? event.target.closest("[data-context-menu]") : null;
  const template = trigger ? document.querySelector(trigger.getAttribute("data-context-menu")) : null;
  if (!(template instanceof HTMLElement) || keepsBrowserMenu(event)) {
    return;
  }
  event.preventDefault();
  contextMenu.initTemplate(template);
  contextMenu.open(event);
});
