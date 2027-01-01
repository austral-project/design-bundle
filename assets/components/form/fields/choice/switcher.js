/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
import {abstractField, DomEventManager, LibLoader} from "@austral/design";

export default class Switcher extends abstractField {

  static initComponent() {
    super.initComponent("switcher", () => {
    });
  }

  async create(element) {
    super.create(element);
    this.gsap = await LibLoader.gsap();
    this.choiceList = this.element.querySelectorAll(".switcher-item");

    this.switcherHighlight = this.element.querySelector(".switcher-highlight");
    this.switcherHighlightInitialyse = false;
    this.switcherHighlightDefaultBackground = this.switcherHighlight.style.background;

    let inputChecked = this.element.querySelector("input:checked");
    if(!inputChecked)
    {
      this.toggleElementsView(null);
    }


    this.choiceSelected = null;

    this.choiceList.forEach((choice) => {
      let input = choice.querySelector("input");

      let choiceOptions = Object.assign({
        background: null,
      }, input.dataset.choiceOptions ? JSON.parse(input.dataset.choiceOptions) : {});

      // Colors of the text of this choice: they replace the values of the theme (_switcher.scss)
      if(choiceOptions.color)
      {
        choice.style.setProperty('--switcher-item-label-color', choiceOptions.color);
      }
      if(choiceOptions.colorHover)
      {
        choice.style.setProperty('--switcher-item-label-hover-color', choiceOptions.colorHover);
      }
      if(choiceOptions.colorChecked)
      {
        choice.style.setProperty('--switcher-item-label-checked-color', choiceOptions.colorChecked);
      }


      DomEventManager.addListener("click", (event)=>{
        // The arrows of the keyboard: the browser clicks the radio they reach, it checks it (native change)
        if(event.target === input && input.type === "radio")
        {
          event.stopPropagation();
          return;
        }
        event.preventDefault();
        event.stopPropagation();

        if(!choice.classList.contains("disabled"))
        {
          DomEventManager.dispatch("click", {}, choice.querySelector(".field-style"));
        }
      }, choice);

      DomEventManager.addListener("field::change", ()=>{
        this.selectSwitch(choice, choiceOptions);
      }, input);

      DomEventManager.addListener("field::remove", ()=>{
        this.removeChoice();
      }, element);



      if(input && input.checked)  {
        this.selectSwitch(choice, choiceOptions);
      }

      DomEventManager.addListener(["keyDown:enter", "keyDown:spacebar"], (event)=>{
        DomEventManager.dispatch("click", {}, choice.querySelector(".field-style"));
      }, input);
    });

    // The size of the items changes without a new choice: window or frame resized, scrollbar, fonts loaded after the
    // component, switcher displayed after its creation (tab, modal)
    this.resizeObserver = new ResizeObserver(() => this.placeHighlight());
    this.choiceList.forEach((choice) => this.resizeObserver.observe(choice));
  }

  destroy() {
    this.resizeObserver?.disconnect();
    super.destroy();
  }

  /**
   * Puts the highlight on the selected item, without animation; nothing when it is already on it, or on its way to it
   * after a choice.
   *
   * @return {void}
   */
  placeHighlight() {
    if(!this.choiceSelected)
    {
      return;
    }
    this.placeHighlightOnLine(this.choiceSelected);
    let left = this.choiceSelected.offsetLeft;
    let width = this.choiceSelected.offsetWidth;
    if(left === this.highlightLeft && width === this.highlightWidth)
    {
      return;
    }
    this.highlightLeft = left;
    this.highlightWidth = width;
    this.gsap.killTweensOf(this.switcherHighlight);
    this.switcherHighlight.style.left = left+"px";
    this.switcherHighlight.style.width = width+"px";
  }

  /**
   * The items on several lines (small screen): the highlight has the line of the item. On one line, its place is the one
   * of the styles.
   *
   * @param {HTMLElement} choice
   * @return {void}
   */
  placeHighlightOnLine(choice) {
    const lines = Array.from(this.choiceList).filter((item) => item.offsetHeight > 0).map((item) => item.offsetTop);
    const several = Math.max(...lines) > Math.min(...lines);
    Object.assign(this.switcherHighlight.style, {
      top: several ? choice.offsetTop+"px" : "",
      height: several ? choice.offsetHeight+"px" : "",
      bottom: several ? "auto" : "",
      transform: several ? "none" : ""
    });
  }

  selectSwitch(choice, choiceOptions) {
    this.choiceSelected = choice;
    this.placeHighlightOnLine(choice);
    this.highlightLeft = choice.offsetLeft;
    this.highlightWidth = choice.offsetWidth;
    this.switcherHighlight.style.width = choice.offsetWidth+"px";
    if(!this.switcherHighlightInitialyse)
    {
      this.switcherHighlightInitialyse = true;
      this.switcherHighlight.style.left = choice.offsetLeft+"px";
    }
    else {
      this.gsap.to(this.switcherHighlight, {duration: 0.2, left: choice.offsetLeft+"px"});
    }
    if(choiceOptions.backgroundHighlight)
    {
      this.switcherHighlight.style.background = choiceOptions.backgroundHighlight;
    }
    else
    {
      this.switcherHighlight.style.background = this.switcherHighlightDefaultBackground;
    }

    let input = choice.querySelector("input");
    if(input) {
      this.toggleElementsView(input.value);
    }
  }

  removeChoice() {
    this.choiceSelected = null;
    this.switcherHighlight.style.width = "0px";
    this.switcherHighlight.style.left = "0px";
    this.switcherHighlight.style.background = this.switcherHighlightDefaultBackground;
    this.switcherHighlightInitialyse = false;
    this.element.querySelectorAll("input").forEach((input)=>{
      input.removeAttribute("checked");
      input.checked = false;
      input.closest(".field-item").classList.remove("field-is-checked");
      input.closest(".field").classList.remove("is-checked");
    });
    this.toggleElementsView(null);
  }

}
DomEventManager.addListener("component::initialize", () => {
  Switcher.initComponent();
});
