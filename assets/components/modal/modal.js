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
 * button, the overlay) and by Escape.
 *
 * Accessibility: role dialog and aria-modal (template); at the opening, the focus goes to [data-modal-autofocus] (else
 * the modal) and Tab stays in the modal; at the closing, it goes back to the element that had it.
 * Events: modal::<modalId>::open / modal::<modalId>::close (document), modal::open / modal::close (on the element),
 * modal::<modalId>::open.finish / modal::<modalId>::close.finish.
 */
export default class Modal extends abstractComponent {

  // Elements that can get the focus in the modal (the focus stays among them while it is open)
  static FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

  static initComponent() {
    super.initComponent("modal");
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
      theme: "full"
    }, options);

    this.modalContent = this.element.querySelector("*[data-modal-content]");
    this.buttonsOpen = document.querySelectorAll("*[data-modal-open='"+this.options.modalId+"']");
    this.buttonsClose = this.element.querySelectorAll("*[data-modal-close]");
    this.modalParentZIndex = this.element.closest("*[data-modal-z-index]");
    this.lastFocus = null;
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
        DomEventManager.dispatch("modal::"+this.options.modalId+"::close.finish", {});
      },
      onComplete:()=>{
        DomEventManager.dispatch("modal::"+this.options.modalId+"::open.finish", {});
      }
    }).pause();
    this.timeline.to(this.element, {duration: 0.2, opacity: 1});
    if(this.options.theme === "left")
    {
      this.timeline.to(this.element.querySelector(".modal-container"), {duration: 0.4, left: 0});
    }
    else if(this.options.theme === "right")
    {
      this.timeline.to(this.element.querySelector(".modal-container"), {duration: 0.4, right: 0});
    }
    else if(this.options.theme === "center")
    {
      this.timeline.to(this.element.querySelector(".modal-container"), {duration: 0.4, top: 0, opacity: 1});
    }
    else
    {
      this.timeline.to(this.element.querySelector(".modal-container"), {duration: 0.4, scaleY: 1, scaleX: 1, opacity: 1});
    }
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
                let elementReplace = this.element.querySelector(key);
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
      let scrollElement = this.modalContent.querySelectorAll(".field-row.error")[0];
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
      if(this.modalParentZIndex)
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
        this.lastFocus = document.activeElement;
      }
      this.element.classList.add("open");
      this.element.classList.add("view");
      document.body.classList.add("modal-open");
      this.timeline.timeScale(1).play();
      (this.element.querySelector("[data-modal-autofocus]") ?? this.element).focus({preventScroll: true});
    }
  }

  /**
   * Is this modal the open modal on top (the last open one)?
   *
   * @return {boolean}
   */
  isOnTop() {
    const open = document.querySelectorAll(".modal-area.open");
    return open.length > 0 && open[open.length - 1] === this.element;
  }

  /**
   * Escape closes the modal on top; Tab and Shift+Tab stay in it.
   *
   * @param {KeyboardEvent} event
   * @return {void}
   */
  keydown(event) {
    if (!this.element.classList.contains("open") || !this.isOnTop()) {
      return;
    }
    if (event.key === "Escape") {
      event.preventDefault();
      this.close();
      return;
    }
    if (event.key !== "Tab") {
      return;
    }
    const focusable = [...this.element.querySelectorAll(Modal.FOCUSABLE)].filter((element) => element.offsetParent !== null);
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
    this.buttonsClose = this.element.querySelectorAll("*[data-modal-close]");
    this.initButtonTrigger(true);
  }

}
DomEventManager.addListener("component::initialize", () => {
  Modal.initComponent();
});
