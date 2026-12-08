/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { Debug, DomEventManager, utils } from "@austral/design";
import abstractComponent from "@austral/design/core/abstract/abstractComponent";

/**
 * Bubble placed next to an element (menu of actions, help): fade and offset by a CSS transition, see _toast.scss.
 *
 *   <button type="button" data-toast-container="#help">?</button>
 *   <div id="help" class="toast-container" data-toast="" data-toast-position="bottom-center" data-toast-position-origin="self">…</div>
 *
 * data-toast-position is "<side>-<alignment>" (left-center by default): side bottom, top, right or left; alignment
 * center, or the edge of the origin the bubble is aligned on (left / right for bottom and top, top / bottom for right
 * and left: right-bottom is on the right, its bottom at the bottom of the origin). The side is reversed when the
 * bubble goes out of the screen. data-toast-position-origin is the element it is placed by (selector, or "self";
 * by default its parent). The buttons [data-toast-container="#id"] open and close it (aria-expanded,
 * aria-controls); Escape and a click outside close it.
 * Events: component::action.open / component::action.close (on the element), component::open.finish /
 * component::close.finish.
 */
export default class Toast extends abstractComponent {

  // Space between the bubble and its origin when it is open (px); closed, it is 15px closer (slide in).
  static OFFSET = 5;

  static initComponent() {
    super.initComponent("toast");
  }

  create() {
    this.position = this.element.dataset.toastPosition || "left-center";
    this.positionClass = "";
    this.currentSide = this.position.split("-");
    const origin = this.element.dataset.toastPositionOrigin;
    this.originPosition = (origin === "self" ? this.element : (origin ? document.body.querySelector(origin) : null)) || this.element.parentNode;
    this.buttons = this.element.id ? document.querySelectorAll("*[data-toast-container='#" + this.element.id + "']") : [];
    this.buttons.forEach((button) => {
      button.setAttribute("aria-controls", this.element.id);
      button.setAttribute("aria-expanded", "false");
    });
    this.applyPosition(this.currentSide, false);
  }

  addEventListener() {
    super.addEventListener();
    DomEventManager.addListener("component::action.open", () => this.open(), this.element);
    DomEventManager.addListener("component::action.close", () => this.close(), this.element);
    this.buttons.forEach((button) => {
      DomEventManager.addListener("click", (event) => {
        event.preventDefault();
        event.stopPropagation();
        this.isOpen() ? this.close() : this.open();
      }, button);
    });
    this.element.addEventListener("transitionend", (event) => {
      if (event.target === this.element && event.propertyName === "opacity" && !this.isOpen()) {
        this.currentSide = this.position.split("-");
        this.applyPosition(this.currentSide, false);
      }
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
  }

  isOpen() {
    return this.element?.classList.contains("open");
  }

  open() {
    if (this.isOpen()) {
      return;
    }
    Debug.log("-- -- Component - Open : " + this.componentName + " -> " + this.uuid);
    this.currentSide = this.side();
    this.applyPosition(this.currentSide, false);
    // reflow: the transition starts from the closed position
    this.element.offsetHeight;
    this.applyPosition(this.currentSide, true);
    this.element.classList.add("open");
    this.setButtonsState(true);
    DomEventManager.dispatch("component::open.finish", {"componentName": this.componentName, "component": this});
  }

  close() {
    if (!this.isOpen()) {
      return;
    }
    Debug.log("-- -- Component - Close : " + this.componentName + " -> " + this.uuid);
    this.element.classList.remove("open");
    this.applyPosition(this.currentSide, false);
    this.setButtonsState(false);
    DomEventManager.dispatch("component::close.finish", {"componentName": this.componentName, "component": this});
  }

  /**
   * Side and alignment of data-toast-position, the side reversed when the bubble goes out of the screen.
   *
   * @return {string[]} [side, alignment]
   */
  side() {
    let [positionY, positionX] = this.position.split("-");
    const overrun = utils.dom.elementInViewportOverrunY(this.element);
    if (overrun === "bottom" && positionY === "bottom") {
      positionY = "top";
    } else if (overrun === "top" && positionY === "top") {
      positionY = "bottom";
    }
    if (overrun && positionX === "center" && (positionY === "right" || positionY === "left")) {
      positionX = overrun;
    }
    return [positionY, positionX];
  }

  /**
   * Position class "<side>-<alignment>", and top / left of the bubble from the box of its origin.
   *
   * The origin is any element (data-toast-position-origin): its box is measured in the coordinates of the containing
   * block of the bubble (its offsetParent), so the origin does not need to be that block (e.g. the button of the
   * account at the bottom of the menu, the bubble being placed in the header). The side puts the bubble next to the
   * origin, the alignment along it: center (middle of the origin), left / right (edge of a bubble above or below),
   * top / bottom (edge of a bubble on the left or on the right).
   *
   * The boxes are measured first, then the position is changed: a measure after a change of the position computes
   * the style in between, and the transition then starts from it (the bubble jumped at its closing). Only top and left
   * are set (right and bottom are emptied), so that the transition of the slide is on the same properties.
   *
   * @param {string[]} side - [side, alignment]
   * @param {boolean} shown - Offset of the open bubble, else 15px closer to its origin.
   * @return {void}
   */
  applyPosition([positionY, positionX], shown) {
    const offset = shown ? Toast.OFFSET : Toast.OFFSET - 15;
    const parent = this.element.offsetParent || document.body;
    const parentBox = parent.getBoundingClientRect();
    const originBox = this.originPosition.getBoundingClientRect();
    const origin = {
      top: originBox.top - parentBox.top - parent.clientTop + parent.scrollTop,
      left: originBox.left - parentBox.left - parent.clientLeft + parent.scrollLeft,
      width: originBox.width,
      height: originBox.height,
    };
    const width = this.element.offsetWidth;
    const height = this.element.offsetHeight;

    let top = null;
    let left = null;
    if (positionY === "bottom" || positionY === "top") {
      top = positionY === "bottom" ? origin.top + origin.height + offset : origin.top - height - offset;
      left = positionX === "left" ? origin.left : (positionX === "right" ? origin.left + origin.width - width : origin.left + (origin.width - width) / 2);
    } else if (positionY === "right" || positionY === "left") {
      left = positionY === "right" ? origin.left + origin.width + offset : origin.left - width - offset;
      top = positionX === "top" ? origin.top : (positionX === "bottom" ? origin.top + origin.height - height : origin.top + (origin.height - height) / 2);
    }

    if (this.positionClass) {
      this.element.classList.remove(this.positionClass);
    }
    this.positionClass = positionY + "-" + positionX;
    this.element.classList.add(this.positionClass);
    this.element.style.top = null === top ? "" : Math.round(top) + "px";
    this.element.style.left = null === left ? "" : Math.round(left) + "px";
    this.element.style.bottom = "";
    this.element.style.right = "";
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
  Toast.initComponent();
});
