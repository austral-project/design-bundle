/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
import {abstractComponent, DomEventManager} from "@austral/design";

/**
 * Switch of a list (theme @AustralDesign/list, block austral_list_cell_switch): the checkbox of an
 * Austral:Form:Fields:Toggle with data-list-switch="<url>", the URL of the other value.
 *
 * Changing it (a click on the toggle, its label or the Space key) goes to this URL: by the ReloadTrigger module when the
 * page uses it (the checkbox is added as a reload trigger element, without click, then reloadTrigger::send), else by a
 * navigation of the browser. A disabled checkbox (no URL) does nothing.
 */
export default class ListSwitch extends abstractComponent {

  static initComponent() {
    super.initComponent("list-switch");
  }

  create() {
  }

  addEventListener() {
    super.addEventListener();
    DomEventManager.addListener("change", () => {
      this.go();
    }, this.element);
  }

  /**
   * go
   * Goes to the URL of the switch.
   *
   * @return {void}
   */
  go() {
    const url = this.element.getAttribute("data-list-switch");
    if (!url || this.element.disabled) {
      return;
    }
    if (!this.element.hasAttribute("data-reload-trigger-uuid")) {
      DomEventManager.dispatch("reload-trigger::add", {element: this.element, clickEvent: false, options: {pathUrl: url}});
    }
    if (this.element.hasAttribute("data-reload-trigger-uuid")) {
      DomEventManager.dispatch("reloadTrigger::send", {pathUrl: url}, this.element);
      return;
    }
    window.location.assign(url);
  }
}
DomEventManager.addListener("component::initialize", () => {
  ListSwitch.initComponent();
});
