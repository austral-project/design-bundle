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
  }

  selectSwitch(choice, choiceOptions) {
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
    this.switcherHighlight.style.width = "0px";
    this.switcherHighlight.style.left = "0px";
    this.switcherHighlight.style.background = this.switcherHighlightDefaultBackground;
    this.switcherHighlightInitialyse = false;
    this.element.querySelectorAll("input").forEach((input)=>{
      input.removeAttribute("checked");
      input.removeAttribute("aria-checked");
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
