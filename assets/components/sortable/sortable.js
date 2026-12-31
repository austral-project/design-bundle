/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import SortableJs, {AutoScroll, MultiDrag, Swap} from 'sortablejs/modular/sortable.core.esm.js';
import {abstractComponent, Config, DomEventManager, Hook, Request, Response} from "@austral/design";
import Confirm from "../confirm/confirm.js";
SortableJs.mount(new AutoScroll(), new Swap(), new MultiDrag());

/**
 * Sortable elements (SortableJS) of an element [data-sortable]: data-sortable-handle (selector of the handle),
 * data-sortable-draggable (selector of the elements), data-sortable-group, data-sortable-input (inputs of position).
 *
 * The new order can be sent by a form (data-sortable-form, selector of a <form> of the page, e.g. a POST with its CSRF
 * token): after a move, its fields data-sortable-form-field ("ids[]" by default) are written again, one by element
 * in the new order, with the value data-sortable-id of the element (or of an element inside it), then the form is sent
 * (requestSubmit: the ReloadTrigger module sends it when it has data-reload-trigger). Without data-sortable-form,
 * data-sortable-update gives the URL of a POST "positions" (JSON).
 * With data-sortable-form, the form is sent by the list where the element is dropped only (not by the list it leaves),
 * with also:
 * - the field data-sortable-form-item ("item" by default): the data-sortable-id of the element moved;
 * - data-sortable-form-values (a JSON object, e.g. {"parent": "12"}): a field by key, with its value (an array: a field
 *   by value), the values of the list where the element is dropped (e.g. the parent of the children of a tree).
 * The fields written by the component (data-sortable-form-value) are removed from the form before each sending.
 * An element and its id: data-sortable-id on the element, or on the first element inside it that is not in another
 * sortable list (the handle of the row, not the one of a child of a tree).
 *
 * Confirmation: data-sortable-confirm (a text) on a list asks the confirmation of the user, in the confirmation modal
 * (component confirm, Confirm.ask()), when an element comes from ANOTHER list (e.g. a new parent): its title
 * data-sortable-confirm-title (the text alone without it), its buttons data-sortable-confirm-yes and
 * data-sortable-confirm-no. Confirmed: the form is sent; refused (cancel, Escape, outside the modal): the page is
 * reloaded, the element goes back to its place. A move inside the same list is not confirmed.
 *
 * A fixed element: an element of a list that has, or holds, [data-sortable-fixed] (whose closest [data-sortable] is this
 * list, not a nested list), e.g. the home page of a tree of pages. Nothing is dropped into a list that holds a fixed
 * element (onMove refuses the place, before any confirmation).
 *
 * During a drag, the closest .austral-list (else the body) has the class sortable-dragging. Nothing is dropped into
 * closed children (a [data-toggle] list not open: the element would disappear) nor into its own children.
 *
 * Drop into an element (data-sortable-drop-into on the lists, e.g. the tree of the layout list of the list theme): an
 * element is put before or after another one by the top or the bottom of its row (.austral-list-row-content, inverted
 * swap of SortableJS: the band on the side of the pointer), and into
 * it, as its last child, by the middle of its row (DROP_INTO_BAND: the part of the height at the top and at the bottom
 * that is not the middle): the row has the class is-drop-into; its closed children (component toggle) open after
 * OPEN_DELAY on that middle, to put the element among them, and the element goes into the sortable list of its
 * children when it is dropped (opened when closed), sent by that list. Nothing changes the size of a list during the
 * drag (an empty list of children receives nothing but this drop), and the element follows the pointer as a copy
 * (forceFallback of SortableJS, not the drag and drop of the browser).
 *
 * Keyboard: an element is moved before the previous one or after the next one of its list, sent and confirmed as by a
 * drop, never into another list:
 * - by the arrows up and down on its handle, when it is a button (e.g. an entry of a collection), which keeps the focus;
 * - by a button [data-sortable-move="up"|"down"] in the element (e.g. in the menu of its actions, also from the copy of
 *   this menu in the context menu), hidden when the element cannot go further. The page being loaded again by the form,
 *   the focus goes to the button of this menu.
 * The new position is given to the screen readers: data-sortable-moved of the list, a text with %position% and %total%.
 *
 * Lists of the same data-sortable-group exchange their elements. data-sortable-pull "clone" (a list of models: its
 * elements are copied into the other lists, they stay in it) or "false", data-sortable-put "false" (nothing is dropped
 * into it), data-sortable-sort "false" (its order is fixed), data-sortable-multi-drag "false" (one element at a time).
 *
 * Events, dispatched on the list where the element goes, up to its ancestors (bubbles), so that a page with several
 * lists listens once: "component::sortable.move" (detail: item, from, to, related) before an element enters a place,
 * preventDefault() refuses the place; "component::sortable.end" (detail: item, from, to, oldIndex, newIndex, clone:
 * true when the element is a copy of a model) after the drop.
 */
export default class Sortable extends abstractComponent {

  // Part of the height of a row, at its top and at its bottom, that puts an element before or after it (drop into)
  static DROP_INTO_BAND = 0.25;

  // Time (ms) on the middle of a row (drop into) before its closed children open
  static OPEN_DELAY = 600;
  static openTimer = null;

  // During a drag: the element dragged, the group of its list, and the row it is dropped into (drop into)
  static dragged = null;
  static draggedGroup = null;
  static dropIntoRow = null;

  // Text for the screen readers after a move by a button, said once the page is loaded again by the form
  static moved = null;

  static initComponent() {
    super.initComponent("sortable");
    if (!Sortable.moveBound) {
      Sortable.moveBound = true;
      DomEventManager.addListener("click", (event) => Sortable.onMoveClick(event), document);
      Hook.register("page.init.end", () => {
        const text = Sortable.moved;
        Sortable.moved = null;
        Sortable.announce(text);
      });
    }
  }

  /**
   * onMoveClick
   * A button [data-sortable-move]: its element is moved. In the copy of a menu (context menu), the element is the one of
   * data-sortable-move-row, written by refreshMoves().
   *
   * @param {MouseEvent} event
   * @return {void}
   */
  static onMoveClick(event) {
    const button = event.target instanceof Element ? event.target.closest("[data-sortable-move]") : null;
    const row = button ? document.getElementById(button.dataset.sortableMoveRow ?? "") : null;
    const list = row?.parentElement;
    const component = list?.hasAttribute("data-sortable") ? Config.getComponentByElement("sortable", list) : null;
    if (!component) {
      return;
    }
    event.preventDefault();
    const menu = button.closest("[data-toast][id]") ?? row.querySelector("[data-toast][id]");
    if (menu) {
      DomEventManager.dispatch("component::action.close", {}, menu);
    }
    component.moveByKeyboard(row, button.dataset.sortableMove, menu ? "[data-toast-container='#" + CSS.escape(menu.id) + "']" : null);
  }

  /**
   * announce
   * Gives a text to the screen readers, in the zone of the module Notification (not replaced with the page).
   *
   * @param {string|null} text
   * @return {void}
   */
  static announce(text) {
    const zone = text ? Config.getModule("Notification")?.zone() : null;
    if (!zone) {
      return;
    }
    const message = document.createElement("p");
    message.setAttribute("role", "status");
    message.textContent = text;
    // After the focus, which stops the text being read
    window.setTimeout(() => zone.appendChild(message), 300);
    window.setTimeout(() => message.remove(), 6000);
  }

  /**
   * trackPointer
   * During a drag in lists with data-sortable-drop-into: the row whose middle is under the pointer is the row the
   * element is dropped into.
   *
   * @param {PointerEvent|TouchEvent} event
   * @return {void}
   */
  static trackPointer(event) {
    const point = event.touches ? event.touches[0] : event;
    if (!point || !Sortable.dragged) {
      return;
    }
    Sortable.setDropIntoRow(Sortable.rowToDropInto(point.clientX, point.clientY));
  }

  /**
   * rowToDropInto
   * The element (the li of a row) whose row has its middle at a point, when the element dragged can go into it: its
   * list has data-sortable-drop-into, it has a sortable list of children of the same group, and it is not the element
   * dragged nor one of its children. Null otherwise.
   *
   * @param {number} x
   * @param {number} y
   * @return {HTMLElement|null}
   */
  static rowToDropInto(x, y) {
    const hovered = document.elementFromPoint(x, y);
    const content = hovered ? hovered.closest(".austral-list-row-content") : null;
    const row = content ? content.parentElement : null;
    if (!row || !row.parentElement || !row.parentElement.hasAttribute("data-sortable-drop-into") || Sortable.dragged.contains(row)) {
      return null;
    }
    const children = Sortable.childrenList(row);
    if (!children || children.dataset.sortableGroup !== Sortable.draggedGroup) {
      return null;
    }
    const rect = content.getBoundingClientRect();
    const band = rect.height * Sortable.DROP_INTO_BAND;

    return y > rect.top + band && y < rect.bottom - band ? row : null;
  }

  /**
   * preventNextClick
   * Cancels the click that the browser sends when the pointer is released after a drag in fallback mode (no drag and
   * drop of the browser): otherwise it opens the URL of the row under the pointer (ReloadTrigger of the row).
   *
   * @return {void}
   */
  static preventNextClick() {
    const cancel = (event) => {
      event.preventDefault();
      event.stopImmediatePropagation();
    };
    window.addEventListener("click", cancel, {capture: true, once: true});
    window.setTimeout(() => window.removeEventListener("click", cancel, {capture: true}), 100);
  }

  /**
   * childrenList
   * The sortable list of the children of an element (its child [data-sortable]), null without.
   *
   * @param {HTMLElement} row
   * @return {HTMLElement|null}
   */
  static childrenList(row) {
    return [].find.call(row.children, (child) => child.hasAttribute("data-sortable")) ?? null;
  }

  /**
   * setDropIntoRow
   * The row the element is dropped into (null: none): its content has the class is-drop-into.
   *
   * @param {HTMLElement|null} row
   * @return {void}
   */
  static setDropIntoRow(row) {
    if (row === Sortable.dropIntoRow) {
      return;
    }
    Sortable.dropIntoRow?.querySelector(":scope > .austral-list-row-content")?.classList.remove("is-drop-into");
    Sortable.dropIntoRow = row;
    row?.querySelector(":scope > .austral-list-row-content")?.classList.add("is-drop-into");
    Sortable.scheduleOpen(row);
  }

  /**
   * scheduleOpen
   * Opens the closed children (component toggle) of the row chosen to drop into when the pointer stays on its middle
   * OPEN_DELAY ms: the element can then be put among them. Another row, or the end of the drag, cancels it.
   *
   * @param {HTMLElement|null} row
   * @return {void}
   */
  static scheduleOpen(row) {
    window.clearTimeout(Sortable.openTimer);
    Sortable.openTimer = null;
    const children = row ? Sortable.childrenList(row) : null;
    if (!children || !children.hasAttribute("data-toggle") || children.classList.contains("open")) {
      return;
    }
    Sortable.openTimer = window.setTimeout(() => {
      Sortable.openTimer = null;
      if (Sortable.dropIntoRow === row && Sortable.dragged) {
        DomEventManager.dispatch("component::action.open", {}, children);
      }
    }, Sortable.OPEN_DELAY);
  }

  /**
   * dropInto
   * Puts the element dropped into the row chosen (its last child), opens its children when they are closed, and lets
   * the list of the children send the new order (confirmed when the element comes from another list).
   *
   * @param {HTMLElement} row
   * @param {HTMLElement} item
   * @param {HTMLElement} from - The list the element comes from
   * @return {void}
   */
  static dropInto(row, item, from) {
    const children = Sortable.childrenList(row);
    const component = children ? Config.getComponentByElement("sortable", children) : null;
    if (!component) {
      return;
    }
    children.appendChild(item);
    if (children.hasAttribute("data-toggle") && !children.classList.contains("open")) {
      DomEventManager.dispatch("component::action.open", {}, children);
    }
    if (children.dataset.sortableForm) {
      component.drop(item, from !== children);
    }
  }

  /**
   * canReceive
   * Whether an element can be dropped into a list now: not into closed children (component toggle, hidden: the
   * element would disappear), nor into its own children, nor into an empty list with data-sortable-drop-into (it
   * receives by the middle of its row only, see dropInto); the list the element comes from always can.
   *
   * @param {HTMLElement} list
   * @param {HTMLElement} from
   * @param {HTMLElement|null} dragged
   * @return {boolean}
   */
  static canReceive(list, from, dragged = null) {
    if (list === from) {
      return true;
    }
    // Not into its own children
    if (dragged && dragged.contains(list)) {
      return false;
    }
    if (list.hasAttribute("data-toggle")) {
      return list.classList.contains("open");
    }
    if (!list.hasAttribute("data-sortable-drop-into")) {
      return true;
    }

    return [].some.call(list.children, (child) => child !== dragged);
  }

  /**
   * hasFixedElement
   * True when an element of the list (a direct child, except the element dragged) has, or holds, [data-sortable-fixed]
   * whose closest [data-sortable] is this list: nothing is dropped into it.
   *
   * @param {HTMLElement} list
   * @param {HTMLElement|null} dragged
   * @return {boolean}
   */
  static hasFixedElement(list, dragged = null) {
    return [].some.call(list.children, (child) => {
      if (child === dragged) {
        return false;
      }
      if (child.hasAttribute("data-sortable-fixed")) {
        return true;
      }
      return [].some.call(child.querySelectorAll("[data-sortable-fixed]"), (fixed) => fixed.closest("[data-sortable]") === list);
    });
  }

  create() {
    let sortableGroup = this.element.getAttribute("data-sortable-group") ? this.element.getAttribute("data-sortable-group") : null;

    let put = true;
    if(sortableGroup)
    {
      put = (to, from)=>{
        return (to.el.dataset.sortableGroup === from.el.dataset.sortableGroup);
      };
    }
    if(this.element.dataset.sortablePut === "false")
    {
      put = false;
    }
    const pull = this.element.dataset.sortablePull === "clone" ? "clone" : this.element.dataset.sortablePull !== "false";

    this.options = {
      group: {
        name: sortableGroup ? sortableGroup : this.element.dataset.componentUuid,
        put: put,
        pull: pull,
      },
      sort: this.element.dataset.sortableSort !== "false",
      multiDrag: this.element.dataset.sortableMultiDrag !== "false",
      selectedClass: 'selected',
      animation: 150,
      ghostClass: 'blue-background-class',
      scroll: true,
      invertSwap: true,
      forceAutoscrollFallback: true,
      fallbackOnBody: true,
      swapThreshold: 0.65,
      scrollSensitivity: 30, // px, how near the mouse must be to an edge to start scrolling.
      scrollSpeed: 10, // px, speed of the scrolling
      bubbleScroll: true // apply autoscroll to all parent elements, allowing for easier movement
    };
    // Drop into an element (a tree): a copy follows the pointer (no drag and drop of the browser), the element goes
    // before or after another one by the top or the bottom band of its row (inverted swap: the zones of the edges,
    // DROP_INTO_BAND each, on the side of the pointer), the middle being the drop into (onMove refuses the swap there);
    // never into an empty list by its edge. A regular swap zone (the middle of the row) would be the band of the drop
    // into: two siblings could never be swapped.
    const dropInto = this.element.hasAttribute("data-sortable-drop-into");
    if(dropInto)
    {
      Object.assign(this.options, {
        forceFallback: true,
        fallbackOnBody: false,
        fallbackTolerance: 3,
        invertSwap: true,
        invertedSwapThreshold: Sortable.DROP_INTO_BAND * 2,
        emptyInsertThreshold: 0,
        ghostClass: 'sortable-ghost',
      });
    }
    if(this.element.dataset.sortableHandle)
    {
      this.options["handle"] = this.element.dataset.sortableHandle;
      [].forEach.call(this.element.querySelectorAll(this.element.dataset.sortableHandle), (element) => {
        DomEventManager.addListener("click", (event) => {
          event.preventDefault();
          event.stopPropagation();
        }, element);
      });
    }
    if(this.element.dataset.sortableDraggable)
    {
      this.options["draggable"] = this.element.dataset.sortableDraggable;
    }
    this.options["onChange"] = (evt) => {
      this.initInput();
    };
    this.options["onMove"] = (evt) => {
      // The middle of a row is chosen (drop into): the element does not move in the lists
      if (Sortable.dropIntoRow)
      {
        return false;
      }
      if (!Sortable.canReceive(evt.to, evt.from, evt.dragged) || Sortable.hasFixedElement(evt.to, evt.dragged))
      {
        return false;
      }
      return DomEventManager.dispatch("component::sortable.move", {item: evt.dragged, from: evt.from, to: evt.to, related: evt.related}, evt.to, {bubbles: true});
    };
    this.options["onSort"] = (evt) => {
      evt.item.classList.add('hover');
      // Dropped into a row: sent by the list of its children (onEnd)
      if(Sortable.dropIntoRow)
      {
        return;
      }
      if(this.element.dataset.sortableForm)
      {
        // Sent by the list where the element is dropped only: the list it leaves gets the event "sort" too
        if(evt.to === this.element)
        {
          this.drop(evt.item, evt.from !== evt.to);
        }
      }
      else if(this.element.dataset.sortableUpdate)
      {
        this.sendPositions();
      }
    };
    this.options["onStart"] = (evt) => {
      this.element.classList.add('sortable-enabled');
      this.dragRoot().classList.add('sortable-dragging');
      if(dropInto)
      {
        Sortable.dragged = evt.item;
        Sortable.draggedGroup = this.element.dataset.sortableGroup ?? null;
        document.addEventListener("pointermove", Sortable.trackPointer, {passive: true});
        document.addEventListener("touchmove", Sortable.trackPointer, {passive: true});
      }
    };
    this.options["onEnd"] = (evt) => {
      this.element.classList.remove('sortable-enabled');
      this.dragRoot().classList.remove('sortable-dragging');
      let to = evt.to;
      if(dropInto)
      {
        document.removeEventListener("pointermove", Sortable.trackPointer);
        document.removeEventListener("touchmove", Sortable.trackPointer);
        Sortable.preventNextClick();
        const row = Sortable.dropIntoRow;
        Sortable.setDropIntoRow(null);
        Sortable.dragged = null;
        Sortable.draggedGroup = null;
        if(row)
        {
          Sortable.dropInto(row, evt.item, evt.from);
          to = evt.item.parentElement ?? to;
        }
      }
      DomEventManager.dispatch("component::sortable.end", {item: evt.item, from: evt.from, to: to, oldIndex: evt.oldIndex, newIndex: evt.newIndex, clone: evt.pullMode === "clone"}, to, {bubbles: true});
      for (let i in evt.items) {
        SortableJs.utils.deselect(evt.items[i]);
      }
      let sortableParentInput = evt.item.querySelector("input[data-collection-sortable-parent-id]");
      if(sortableParentInput) {
        let sortableParent = evt.item.closest("*[data-sortable-parent-id]");
        if (sortableParent) {
          sortableParentInput.value = sortableParent.getAttribute("data-sortable-parent-id");
        } else {
          sortableParentInput.value = null;
        }
      }
    };
    this.sortableJs = [];
    this.sortableJs.push(SortableJs.create(this.element, this.options));
    let children = this.element.querySelectorAll(".editor-component-container");
    if(children)
    {
      children.forEach((child) => {
        if(child.querySelector(".container-children-row")) {
          child.querySelectorAll(".container-children-row .container-children-col .children").forEach((childChildren) => {
            this.sortableJs.push(SortableJs.create(childChildren, this.options));
          });
        }
        else {
          if(child.querySelector(".children")) {
            this.sortableJs.push(SortableJs.create(child.querySelector(".children"), this.options));
          }
        }
      });
    }
    this.initInput();
    this.refreshMoves();
  }

  /**
   * siblings
   * The elements that can be sorted in the list of an element, this one included.
   *
   * @param {HTMLElement} list
   * @return {HTMLElement[]}
   */
  siblings(list) {
    const draggable = this.element.dataset.sortableDraggable;
    return [...list.children].filter((child) => !draggable || child.matches(draggable));
  }

  /**
   * refreshMoves
   * The buttons [data-sortable-move] of the elements of this list: the id of their element, hidden when it cannot go
   * further, or in a list with a fixed element or whose order is fixed.
   *
   * @return {void}
   */
  refreshMoves() {
    const rows = this.siblings(this.element);
    const fixed = this.element.dataset.sortableSort === "false" || Sortable.hasFixedElement(this.element);
    rows.forEach((row, index) => {
      [...row.querySelectorAll("[data-sortable-move]")].filter((button) => button.closest("[data-sortable]") === this.element).forEach((button) => {
        button.dataset.sortableMoveRow = row.id;
        button.hidden = fixed || !row.id || index === (button.dataset.sortableMove === "up" ? 0 : rows.length - 1);
      });
    });
  }

  /**
   * moveByKeyboard
   * Moves an element before the previous one or after the next one of its list, as a drop: the inputs of position, the
   * event "component::sortable.end", the form or the URL of the list. The focus stays on the element that has it, or goes
   * to the one of the selector when the form loads the page again.
   *
   * @param {HTMLElement} item
   * @param {string} direction - "up" or "down"
   * @param {string|null} focus - Selector of the element that gets the focus after the form
   * @return {void}
   */
  moveByKeyboard(item, direction, focus = null) {
    const list = item.parentElement;
    const oldIndex = this.siblings(list).indexOf(item);
    const newIndex = oldIndex + (direction === "up" ? -1 : 1);
    const sibling = this.siblings(list)[newIndex];
    if (!sibling || this.element.dataset.sortableSort === "false" || Sortable.hasFixedElement(list)) {
      return;
    }
    const active = document.activeElement;
    direction === "up" ? sibling.before(item) : sibling.after(item);
    this.initInput();
    this.refreshMoves();
    const total = this.siblings(list).length;
    const text = (this.element.dataset.sortableMoved ?? "").replace("%position%", String(newIndex + 1)).replace("%total%", String(total));
    DomEventManager.dispatch("component::sortable.end", {item: item, from: list, to: list, oldIndex: oldIndex, newIndex: newIndex, clone: false}, list, {bubbles: true});
    if (this.element.dataset.sortableForm && list === this.element) {
      Sortable.moved = text;
      Config.setCurrentFocus(null).setCurrentFocusPath(focus);
      this.submitForm(item);
      return;
    }
    if (this.element.dataset.sortableUpdate && list === this.element) {
      this.sendPositions();
    }
    // The browser takes the focus out of an element moved in the page
    active?.focus();
    Sortable.announce(text);
  }

  /**
   * sendPositions
   * Sends the ids of the elements (data-row-id) by position to the URL data-sortable-update.
   *
   * @return {void}
   */
  sendPositions() {
    const values = {};
    [].forEach.call(this.element.children, (element, index) => {
      if (element.dataset.rowId) {
        values[index] = element.dataset.rowId;
      }
    });
    const formData = new FormData();
    formData.set("positions", JSON.stringify(values));
    this.execute(formData);
  }

  /**
   * dragRoot
   * The element that has the class sortable-dragging during a drag: the closest .austral-list, else the body.
   *
   * @return {HTMLElement}
   */
  dragRoot() {
    return this.element.closest(".austral-list") ?? document.body;
  }

  /**
   * sortableId
   * The id of an element of this list: its data-sortable-id, or the one of the first element inside it that is not in
   * another sortable list (a tree: not the id of a child). Null without id.
   *
   * @param {HTMLElement} element
   * @return {string|null}
   */
  sortableId(element) {
    if (element.dataset.sortableId !== undefined && element.dataset.sortableId !== "") {
      return element.dataset.sortableId;
    }
    const inside = [].find.call(element.querySelectorAll("[data-sortable-id]"), (el) => el.closest("[data-sortable]") === this.element && el.dataset.sortableId !== "");
    return inside ? inside.dataset.sortableId : null;
  }

  /**
   * drop
   * An element dropped in this list: the form is sent, after the confirmation of the user when the element comes from
   * another list and the list has data-sortable-confirm (refused: the page is reloaded, the element goes back to its
   * place).
   *
   * @param {HTMLElement} item - The element moved
   * @param {boolean} fromAnotherList
   * @return {void}
   */
  drop(item, fromAnotherList) {
    const text = this.element.dataset.sortableConfirm;
    if (!fromAnotherList || !text) {
      this.submitForm(item);
      return;
    }
    const title = this.element.dataset.sortableConfirmTitle;
    Confirm.ask({
      title: title || text,
      text: title ? text : "",
      yes: this.element.dataset.sortableConfirmYes,
      no: this.element.dataset.sortableConfirmNo,
    }, () => {
      this.submitForm(item);
    }, () => {
      window.location.reload();
    });
  }

  /**
   * submitForm
   * Writes the ids of the elements, in their new order, in the form data-sortable-form, with the id of the element
   * moved (data-sortable-form-item) and the values of the list (data-sortable-form-values), and sends it.
   *
   * @param {HTMLElement|null} item - The element moved
   * @return {void}
   */
  submitForm(item = null) {
    const form = document.querySelector(this.element.dataset.sortableForm);
    if(!(form instanceof HTMLFormElement))
    {
      return;
    }
    const fieldName = this.element.dataset.sortableFormField || "ids[]";
    form.querySelectorAll("input[data-sortable-form-value]").forEach((input) => input.remove());
    const elements = this.element.dataset.sortableDraggable ? this.element.querySelectorAll(":scope > " + this.element.dataset.sortableDraggable) : this.element.children;
    [].forEach.call(elements, (element) => {
      const id = this.sortableId(element);
      if(id !== null)
      {
        this.addFormValue(form, fieldName, id);
      }
    });
    const itemId = item ? this.sortableId(item) : null;
    if(itemId !== null)
    {
      this.addFormValue(form, this.element.dataset.sortableFormItem || "item", itemId);
    }
    Object.entries(this.formValues()).forEach(([name, value]) => {
      (Array.isArray(value) ? value : [value]).forEach((oneValue) => {
        this.addFormValue(form, name, oneValue === null || oneValue === undefined ? "" : String(oneValue));
      });
    });
    if(typeof form.requestSubmit === "function")
    {
      form.requestSubmit();
    }
    else
    {
      form.submit();
    }
  }

  /**
   * formValues
   * The values of data-sortable-form-values (a JSON object), an empty object without it or when it is not an object.
   *
   * @return {Object<string, *>}
   */
  formValues() {
    if(!this.element.dataset.sortableFormValues)
    {
      return {};
    }
    try {
      const values = JSON.parse(this.element.dataset.sortableFormValues);
      return values !== null && typeof values === "object" && !Array.isArray(values) ? values : {};
    } catch (e) {
      return {};
    }
  }

  /**
   * addFormValue
   * Adds a hidden field written by the component (data-sortable-form-value: removed before the next sending).
   *
   * @param {HTMLFormElement} form
   * @param {string} name
   * @param {string} value
   * @return {void}
   */
  addFormValue(form, name, value) {
    const input = document.createElement("input");
    input.type = "hidden";
    input.name = name;
    input.value = value;
    input.setAttribute("data-sortable-form-value", "");
    form.appendChild(input);
  }

  execute(formData) {
    this.request = new Request(
      this.element.dataset.sortableUpdate,
      "POST",
      {},
    );
    this.request.execute(()=>{
     }, formData);
  }

  addEventListener() {
    DomEventManager.addListener("click", () => {
      this.initInput();
    }, this.element);
    DomEventManager.addListener("component::sortable.refresh", () => {
      this.refresh();
    }, this.element);
    DomEventManager.addListener("keydown", (event) => this.onHandleKeydown(event), this.element);


    let childrenElement = this.element.dataset.sortableDraggable ? this.element.querySelectorAll(this.element.dataset.sortableDraggable) : this.element.children;
    [].forEach.call(childrenElement, (element) => {
      DomEventManager.addListener("mouseover", (event) => {
        if(element.querySelector(".col-content")) {
          element.querySelector(".col-content").classList.add('hover');
        }
        else {
          element.classList.add('hover');
        }
      }, element);
      DomEventManager.addListener("mouseout", (event) => {
        if(element.querySelector(".col-content")) {
          element.querySelector(".col-content").classList.remove('hover');
        }
        else {
          element.classList.remove('hover');
        }
      }, element);
    });
  }

  /**
   * onHandleKeydown
   * The arrows up and down on the handle of an element (a button): the element is moved.
   *
   * @param {KeyboardEvent} event
   * @return {void}
   */
  onHandleKeydown(event) {
    if ((event.key !== "ArrowUp" && event.key !== "ArrowDown") || event.ctrlKey || event.altKey || event.metaKey || event.shiftKey || !this.element.dataset.sortableHandle) {
      return;
    }
    const handle = event.target.closest(this.element.dataset.sortableHandle);
    const draggable = this.element.dataset.sortableDraggable;
    // The list of the handle, not the one around it
    if (!handle || handle.closest("[data-sortable]") !== this.element) {
      return;
    }
    const item = draggable ? handle.closest(draggable) : this.siblings(this.element).find((row) => row.contains(handle));
    if (!item) {
      return;
    }
    event.preventDefault();
    event.stopPropagation();
    this.moveByKeyboard(item, event.key === "ArrowUp" ? "up" : "down");
  }

  refresh() {
    this.sortableJs.forEach((element) => {
      element.destroy();
    });
    this.sortableJs.push(SortableJs.create(this.element, this.options));
    let children = this.element.querySelectorAll(".editor-component-container");
    if(children)
    {
      children.forEach((child) => {
        if(child.querySelector(".children")) {
          this.sortableJs.push(SortableJs.create(child.querySelector(".children"), this.options));
        }
      });
    }
    this.initInput();
  }

  initInput() {
    var sortableInputElements = {};
    var sortableElements = {};
    var position = 0;

    if(this.element.dataset.sortableInput)
    {
      [].forEach.call(this.element.querySelectorAll(this.element.dataset.sortableInput), (el, index) => {
        var parent = el.closest("*[data-sortable-draggable]");
        if(parent.dataset.componentSortableUuid)
        {
          if(sortableInputElements[parent.dataset.componentSortableUuid] === undefined)
          {
            sortableInputElements[parent.dataset.componentSortableUuid] = [];
          }
          sortableInputElements[parent.dataset.componentSortableUuid].push(el);
        }
      });


      [].forEach.call(Object.entries(sortableInputElements), (children, index) => {
        position = 1;
        if(children[1] !== undefined)
        {
          [].forEach.call(children[1], (child, index) => {
            child.value = position;
            position++;
          });
        }
      });

      [].forEach.call(this.element.querySelectorAll("*[data-position-view]"), (el, index) => {
        var parent = el.closest("*[data-sortable-draggable]");
        if(parent.dataset.componentUuid)
        {
          if(sortableElements[parent.dataset.componentUuid] === undefined)
          {
            sortableElements[parent.dataset.componentUuid] = [];
          }
          sortableElements[parent.dataset.componentUuid].push(el);
        }
      });

      [].forEach.call(Object.entries(sortableElements), (children, index) => {
        position = 1;
        if(children[1] !== undefined)
        {
          [].forEach.call(children[1], (child, index) => {
            child.textContent = position;
            position++;
          });
        }
      });

    }
  }

}
DomEventManager.addListener("component::initialize", () => {
  Sortable.initComponent();
});
