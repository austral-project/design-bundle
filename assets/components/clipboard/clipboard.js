/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
import {abstractComponent, DomEventManager, LibLoader} from "@austral/design";
import { notify } from "../../utils/notification";

export default class Clipboard extends abstractComponent {

  static initComponent() {
    super.initComponent("clipboard");
  }

  async create() {
    let ClipboardJS = await LibLoader.clipboard();
    var clipboardJs = new ClipboardJS(this.element, {
      text: (trigger) => {
        return this.element.hasAttribute("data-clipboard-value") ?
          this.element.getAttribute("data-clipboard-value") :
          this.element.textContent;
      }
    });
    clipboardJs.on('success', (e) => {
      // Notification of the design system (module Notification); data-clipboard-message: text translated by the page
      notify({
        text: this.element.dataset.clipboardMessage || "Copied.",
        status: "success",
      });
    });
  }

  addEventListener() {
  }


}
DomEventManager.addListener("component::initialize", () => {
  Clipboard.initComponent();
});
