/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */


import {abstractComponent, DomEventManager, LibLoader, utils, Request, Config} from "@austral/design";
import gsap from "gsap";

/**
 * Modal (Austral:Modal): opened by its buttons [data-modal-open="<modalId>"], closed by [data-modal-close] (its close
 * button, the overlay) and by Escape. With the option "open" (prop of Austral:Modal), it is open when the page is loaded.
 *
 * Nested modals: a modal opens over the open ones without closing them (a stack, in the order of the opening). The last
 * one opened is on top: the highest z-index (--modal-stack-level), Escape and Tab for it only. Closing it goes back to
 * the one below. A modal can be written in the content of another one (e.g. the modal of an upload field in a form
 * modal): its buttons [data-modal-close] are its own, not those of the parent; closing the parent closes it first.
 *
 * Accessibility: role dialog and aria-modal (template); at the opening, the focus goes to [data-modal-autofocus] (else
 * its first field, else the modal) and Tab stays in the modal; at the closing, it goes back to the element that had it, or to the button of
 * the menu that held this element (component toast: the menu is closed in the meantime).
 * Events: modal::<modalId>::open / modal::<modalId>::close (document), modal::open / modal::close (on the element),
 * modal::<modalId>::open.finish / modal::<modalId>::close.finish.
 */
export default class Modal extends abstractComponent {

  // Elements that can get the focus in the modal (the focus stays among them while it is open)
  static FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

  // Fields of a modal: the first one gets the focus at the opening, the screen readers then say "dialog" and its name
  static FIELDS = 'input:not([disabled]):not([type="hidden"]):not([type="file"]), textarea:not([disabled]), select:not([disabled]), [role="combobox"]:not([aria-disabled="true"]), [contenteditable="true"]';

  // Open modals, in the order of their opening: the last one is on top
  static stack = [];

  static initComponent() {
    super.initComponent("modal");
  }

  /**
   * Removes from the stack the modals no longer in the page (content reloaded, component destroyed).
   *
   * @return {void}
   */
  static pruneStack() {
    Modal.stack = Modal.stack.filter((modal) => modal.element && modal.element.isConnected);
  }

  /**
   * The open modal on top (the last one opened), null when none is open.
   *
   * @return {Modal|null}
   */
  static top() {
    Modal.pruneStack();
    return Modal.stack.length > 0 ? Modal.stack[Modal.stack.length - 1] : null;
  }

  /**
   * The element that gets the focus back when the modal is closed: the one that has it, or the button of its menu when
   * it is in a menu of actions (component toast), hidden once the menu is closed.
   *
   * @return {Element|null}
   */
  static focusOrigin() {
    const menu = document.activeElement?.closest("[data-toast][id]");
    return (menu ? document.querySelector("[data-toast-container='#" + CSS.escape(menu.id) + "']") : null) ?? document.activeElement;
  }

  async create() {
    this.gsap = await LibLoader.gsap();
    let options = {};
    try {
      options = JSON.parse(this.element.getAttribute("data-modal"));
    }catch(e){

    }
    this.options = Object.assign({
      modalId: "modal-master",
      theme: "full",
      open: false,
      dismissible: true
    }, options);

    this.modalContent = this.ownElement("*[data-modal-content]");
    this.modalContainer = this.ownElement(".modal-container");
    this.buttonsOpen = document.querySelectorAll("*[data-modal-open='"+this.options.modalId+"']");
    this.buttonsClose = this.ownElements("*[data-modal-close]");
    this.modalParentZIndex = this.element.closest("*[data-modal-z-index]");
    this.lastFocus = null;
    this.stackLevel = 0;
    if (!this.element.hasAttribute("tabindex")) {
      this.element.setAttribute("tabindex", "-1");
    }
    // On the document: removed when the component is destroyed (reload of the content), see abstractComponent
    this.addExternalListener("keydown", (event) => this.keydown(event), document);

    this.initButtonTrigger();

    this.addExternalListener("modal::"+this.options.modalId+"::open", () => {
      this.open();
    }, document);
    this.addExternalListener("modal::"+this.options.modalId+"::close", () => {
      this.close();
    }, document);

    DomEventManager.addListener("modal::close", (event)=>{
      this.close();
    }, this.element);
    DomEventManager.addListener("modal::open", (event)=>{
      this.open();
    }, this.element);

    this.timeline = this.gsap.timeline({
      onReverseComplete:()=>{
        this.element.classList.remove("view");
        // Its level in the stack is kept during the closing animation (it stays over the modal below)
        if (!Modal.stack.includes(this)) {
          this.element.style.removeProperty("--modal-stack-level");
        }
        DomEventManager.dispatch("modal::"+this.options.modalId+"::close.finish", {});
      },
      onComplete:()=>{
        DomEventManager.dispatch("modal::"+this.options.modalId+"::open.finish", {});
      }
    }).pause();
    this.timeline.to(this.element, {duration: 0.2, opacity: 1});
    if(this.options.theme === "left")
    {
      this.timeline.to(this.modalContainer, {duration: 0.4, left: 0});
    }
    else if(this.options.theme === "right")
    {
      this.timeline.to(this.modalContainer, {duration: 0.4, right: 0});
    }
    else if(this.options.theme === "center")
    {
      this.timeline.to(this.modalContainer, {duration: 0.4, top: 0, opacity: 1});
    }
    else
    {
      this.timeline.to(this.modalContainer, {duration: 0.4, scaleY: 1, scaleX: 1, opacity: 1});
    }

    if(this.options.open)
    {
      this.open();
    }
  }

  /**
   * The elements of this modal matching the selector, without those of the modals written in its content.
   *
   * @param {string} selector
   * @return {Element[]}
   */
  ownElements(selector) {
    return [...this.element.querySelectorAll(selector)].filter((element) => element.closest("[data-modal]") === this.element);
  }

  /**
   * The first element of this modal matching the selector, not in a modal written in its content.
   *
   * @param {string} selector
   * @return {Element|null}
   */
  ownElement(selector) {
    return this.ownElements(selector)[0] ?? null;
  }

  initButtonTrigger(refresh = false)
  {
    this.buttonsOpen.forEach((button) => {
      if(!button.hasAttribute("data-modal-button-initialize") || refresh === false)
      {
        button.setAttribute("data-modal-button-initialize", "");
        DomEventManager.removeAllListeners(button, "click");
        DomEventManager.addListener("click", (event)=>{

          if(button.hasAttribute("data-modal-url"))
          {
            document.body.classList.add("load");
            button.classList.add("load");
            var request = new Request(
              button.dataset.modalUrl,
              "GET",
            );
            request.execute((fetchResponse)=>{
              fetchResponse.json().then((json) => {
                if(json.status === "success")
                {
                  let parser = new DOMParser();
                  let templateHtml = parser.parseFromString(json.templateHtml, "text/html");
                  this.innerHtml(templateHtml.body.innerHTML, button);
                }
                else
                {
                  document.body.classList.remove("load");
                  button.classList.remove("load");
                }
              })
            });
          }
          else
          {
            // data-modal-close="<modalId>" on an opening button: closes this other modal on purpose (a modal opened
            // over another one does not close it otherwise)
            if(button.hasAttribute("data-modal-close"))
            {
              let modalId = button.getAttribute("data-modal-close");
              if(modalId)
              {
                DomEventManager.dispatch("modal::"+modalId+"::close");
              }
            }
            if(button.hasAttribute("data-modal-replaces"))
            {
              let replaces = JSON.parse(button.getAttribute("data-modal-replaces"));
              for (const [key, value] of Object.entries(replaces)) {
                let elementReplace = this.ownElement(key) ?? this.element.querySelector(key);
                if(elementReplace)
                {
                  if(key.includes("*[data-modal-replaces-path]") && elementReplace.href !== undefined)
                  {
                    elementReplace.href = value;
                    DomEventManager.dispatch('refresh-url', {}, elementReplace);
                  }
                  else
                  {
                    elementReplace.innerHTML = value;
                  }
                }
              }
            }
            this.open();
          }
        }, button);
      }
    });

    this.buttonsClose.forEach((button) => {
      if(!button.hasAttribute("data-modal-button-initialize") || refresh === false)
      {
        DomEventManager.removeAllListeners(button, "click");
        DomEventManager.removeListener("click", (event)=>{}, button);
        DomEventManager.addListener("click", (event)=>{
          this.close();
        }, button);
      }
    });
  }

  innerHtml(html, button = null) {
    this.modalContent.innerHTML = html;
    setTimeout(()=>{
      DomEventManager.dispatch("components::load");
      DomEventManager.dispatch("reload-trigger::load");
      document.body.classList.remove("load");
      if(button)
      {
        button.classList.remove("load");
      }
      this.open();

      let scrollOffset = 100;
      let scrollElement = this.ownElements(".field-row.error").find((element) => this.modalContent.contains(element));
      if(scrollElement)
      {
        let firstErrorInput = scrollElement.querySelector("input, select");
        firstErrorInput.focus({preventScroll: true});
        Config.getModule("PageTransition")?.transitionScroll(
          this.modalContent,
          firstErrorInput,
          scrollOffset,
          "smooth"
        );
      }
      else
      {
        Config.getModule("PageTransition")?.transitionScroll(
          this.modalContent,
          null,
          0,
          "instant"
        );
      }

      if(button && button.hasAttribute("data-modal-close"))
      {
        let modalId = button.getAttribute("data-modal-close");
        if(modalId)
        {
          DomEventManager.dispatch("modal::"+modalId+"::close");
        }
      }

    }, 100);
  }

  close() {
    Debug.log("Modal - Close");
    if(this.element && this.element.classList.contains("open"))
    {
      // The modals open in its content close first (top first): they cannot stay visible without it
      Modal.stack
        .filter((modal) => modal !== this && modal.element && this.element.contains(modal.element))
        .reverse()
        .forEach((modal) => modal.close());

      Modal.stack = Modal.stack.filter((modal) => modal !== this);
      // The parent [data-modal-z-index] keeps its class while another modal in it is open
      if(this.modalParentZIndex && !Modal.stack.some((modal) => modal.modalParentZIndex === this.modalParentZIndex))
      {
        this.modalParentZIndex.classList.remove("modal-parent-z-index");
      }
      this.element.classList.remove("open");
      this.timeline.timeScale(2).reverse();
      if(document.querySelectorAll(".modal-area.open").length === 0)
      {
        document.body.classList.remove("modal-open");
      }
      if (this.lastFocus && document.contains(this.lastFocus)) {
        this.lastFocus.focus({preventScroll: true});
      }
      this.lastFocus = null;
    }
  }

  open() {
    Debug.log("Modal - Open");
    if(this.element) {
      if(this.modalParentZIndex)
      {
        this.modalParentZIndex.classList.add("modal-parent-z-index");
      }
      if (!this.element.classList.contains("open")) {
        this.lastFocus = Modal.focusOrigin();
      }
      this.pushOnStack();
      this.element.classList.add("open");
      this.element.classList.add("view");
      document.body.classList.add("modal-open");
      this.timeline.timeScale(1).play();
      (this.ownElement("[data-modal-autofocus]") ?? this.firstField() ?? this.element).focus({preventScroll: true});
      if (!this.element.contains(document.activeElement)) {
        this.element.focus({preventScroll: true});
      }
    }
  }

  /**
   * The first field shown in the modal; the checked one of a group of radios.
   *
   * @return {HTMLElement|null}
   */
  firstField() {
    const field = this.ownElements(Modal.FIELDS).find((element) => element.offsetParent !== null && element.tabIndex >= 0) ?? null;
    if (field?.type !== "radio") {
      return field;
    }
    return this.ownElements("input[type='radio']:checked").find((radio) => radio.name === field.name) ?? field;
  }

  /**
   * Puts the modal on top of the stack (once: a modal already open keeps its place), with a z-index over the open
   * modals: --modal-stack-level (CSSOM, allowed by the CSP), read by modal.scss.
   *
   * @return {void}
   */
  pushOnStack() {
    Modal.pruneStack();
    if (Modal.stack.includes(this)) {
      return;
    }
    this.stackLevel = Modal.stack.reduce((level, modal) => Math.max(level, modal.stackLevel + 1), 0);
    this.element.style.setProperty("--modal-stack-level", String(this.stackLevel));
    Modal.stack.push(this);
  }

  /**
   * Is this modal the open modal on top (the last one opened)?
   *
   * @return {boolean}
   */
  isOnTop() {
    return Modal.top() === this;
  }

  /**
   * Escape closes the modal on top (not with "dismissible: false"); Tab and Shift+Tab stay in it.
   *
   * @param {KeyboardEvent} event
   * @return {void}
   */
  keydown(event) {
    // Already handled (e.g. Escape has closed the modal on top: the one below, now on top, stays open)
    if (event.defaultPrevented || !this.element || !this.element.classList.contains("open") || !this.isOnTop()) {
      return;
    }
    if (event.key === "Escape") {
      event.preventDefault();
      if (this.options.dismissible) {
        this.close();
      }
      return;
    }
    if (event.key !== "Tab") {
      return;
    }
    const focusable = this.ownElements(Modal.FOCUSABLE).filter((element) => element.offsetParent !== null);
    if (focusable.length === 0) {
      event.preventDefault();
      this.element.focus({preventScroll: true});
      return;
    }
    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    if (event.shiftKey && (document.activeElement === first || document.activeElement === this.element)) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  }

  refreshComponent() {
    this.buttonsOpen = document.querySelectorAll("*[data-modal-open='"+this.options.modalId+"']");
    this.buttonsClose = this.ownElements("*[data-modal-close]");
    this.initButtonTrigger(true);
  }

  destroy() {
    Modal.stack = Modal.stack.filter((modal) => modal !== this);
    super.destroy();
    if (document.querySelectorAll(".modal-area.open").length === 0) {
      document.body.classList.remove("modal-open");
    }
  }

}
DomEventManager.addListener("component::initialize", () => {
  Modal.initComponent();
});
