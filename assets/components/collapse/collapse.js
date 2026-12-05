/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { Config, Debug, DomEventManager, utils } from "@austral/design";
import abstractComponent from "@austral/design/core/abstract/abstractComponent";

export default class Collapse extends abstractComponent {

  static initComponent() {
    super.initComponent("collapse");
  }

  create(element, elementEvent) {
    this.element = element;
    this.collapseId = this.element.dataset.collapse;
    this.triggers = this.element.querySelectorAll("*[data-collapse-trigger='"+this.collapseId+"']");
    [].forEach.call(this.triggers, (el) => {
      DomEventManager.addListener("click", () => {
        this.openClose();
      }, el);
    });

    DomEventManager.addListener("component::action.open", () => {
      this.open();
    }, this.element);

    DomEventManager.addListener("component::action.open-close", () => {
      this.open();
      [].forEach.call(Object.entries(Config.getComponentsByType("collapse")), (componentArray) => {
        let component = componentArray[1];
        if(component && component.isOpen()) {
          if(this.uuid !== component.uuid)
          {
            DomEventManager.dispatch("component::action.close", {}, component.element);
          }
        }
      });
    }, this.element);

    DomEventManager.addListener("component::action.close", () => {
      this.close();
    }, this.element);

  }

  addEventListener() {
    super.addEventListener();
  }

  openClose() {
    if(this.element.classList.contains("is-open"))
    {
      this.close();
    }
    else
    {
      this.open();
    }
  }

  isOpen()
  {
    return this.element.classList.contains('is-open');
  }

  open() {
    this.element.classList.add('is-open');
    this.setExpanded(true);
  }

  close() {
    this.element.classList.remove('is-open');
    this.setExpanded(false);
  }

  /**
   * aria-expanded of the triggers which are buttons.
   *
   * @param {boolean} expanded
   * @return {void}
   */
  setExpanded(expanded) {
    [].forEach.call(this.triggers, (el) => {
      if (el.tagName === "BUTTON") {
        el.setAttribute("aria-expanded", expanded ? "true" : "false");
      }
    });
  }

}
DomEventManager.addListener("component::initialize", () => {
  Collapse.initComponent();
});
