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

  addEventListener() {
    DomEventManager.addListener("click", () => this.copy(), this.element);
  }

  /**
   * copy
   * Copies the value, or the text of the element, then tells it with a notification of the design system (module
   * Notification); data-clipboard-message: text translated by the page.
   *
   * @return {Promise<void>}
   */
  async copy() {
    await this.write(this.element.getAttribute("data-clipboard-value") ?? this.element.textContent);
    notify({
      text: this.element.dataset.clipboardMessage || "Copied.",
      status: "success",
    });
  }

  /**
   * write
   * With the browser, which leaves the focus where it is. ClipboardJS where it is not possible (a site without HTTPS, a
   * refusal): it gives the focus to a hidden field, then the focus goes back to its element.
   *
   * @param {string} text
   *
   * @return {Promise<void>}
   */
  async write(text) {
    try {
      await navigator.clipboard.writeText(text);
    }
    catch {
      const focused = document.activeElement;
      const ClipboardJS = await LibLoader.clipboard();
      ClipboardJS.copy(text);
      focused?.focus({preventScroll: true});
    }
  }

}
DomEventManager.addListener("component::initialize", () => {
  Clipboard.initComponent();
});
