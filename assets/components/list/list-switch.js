/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
import {abstractComponent, Debug, DomEventManager} from "@austral/design";

/**
 * Switch of a list (theme @AustralDesign/list, block austral_list_cell_switch): the checkbox of an
 * Austral:Form:Fields:Toggle with data-list-switch, in its form:
 *
 *   <form method="post" action="<URL of the other value>" class="austral-list-toggle" data-reload-trigger="">
 *     <input type="hidden" name="_token" value="…">
 *     <input type="checkbox" role="switch" data-list-switch="">
 *   </form>
 *
 * Changing it (a click on the toggle, its label or the Space key) sends this form in POST: in AJAX by the ReloadTrigger
 * module when the page uses it, else by the browser. A disabled checkbox (no URL) or a checkbox out of its form does
 * nothing.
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
      this.send();
    }, this.element);
  }

  /**
   * send
   * Sends the form of the switch, only the one of the theme (class austral-list-toggle): in a list written inside
   * another form, the browser ignores the form of the switch, and the other form must not be sent.
   *
   * @return {void}
   */
  send() {
    if (this.element.disabled) {
      return;
    }
    const form = this.element.closest("form.austral-list-toggle");
    if (!form) {
      Debug.log("ListSwitch - no form.austral-list-toggle around the switch: " + this.element.id);
      return;
    }
    if (typeof form.requestSubmit === "function") {
      form.requestSubmit();
    } else {
      HTMLFormElement.prototype.submit.call(form);
    }
  }
}
DomEventManager.addListener("component::initialize", () => {
  ListSwitch.initComponent();
});
