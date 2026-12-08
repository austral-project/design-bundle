/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { DomEventManager } from "@austral/design";
import abstractComponent from "@austral/design/core/abstract/abstractComponent";

/**
 * Bar stuck at the top of the window when the page is scrolled (Austral:Headband, styles in components/headband).
 *
 *   <header class="headband" data-sticky-bandeau="">
 *     <div class="headband-top">…</div>
 *     <div class="headband-main" data-sticky-keep="">…</div>
 *   </header>
 *
 * The CSS variable --sticky-offset of the element is the position of its part [data-sticky-keep]: with
 * "top: calc(-1 * var(--sticky-offset))", only this part stays visible. The element gets the class "sticky" and the
 * body "is-bandeau-sticky" when it reaches its top (stuck, or scrolled past when a parent hides the overflow).
 */
export default class Sticky extends abstractComponent {

  static initComponent() {
    super.initComponent("sticky-bandeau");
  }

  create() {
    this.ticking = false;
    this.updateOffset();
    this.update();
  }

  addEventListener() {
    super.addEventListener();
    // On the window: removed when the component is destroyed (reload of the content), see abstractComponent
    this.addExternalListener("scroll", () => this.requestUpdate(), window, {passive: true});
    this.addExternalListener("resize", () => {
      this.updateOffset();
      this.requestUpdate();
    }, window, {passive: true});
  }

  destroy() {
    document.body.classList.remove("is-bandeau-sticky");
    super.destroy();
  }

  /**
   * @return {void}
   */
  requestUpdate() {
    if (!this.ticking) {
      this.ticking = true;
      window.requestAnimationFrame(() => {
        this.ticking = false;
        // A frame asked before the destruction of the component
        if (this.element) {
          this.update();
        }
      });
    }
  }

  /**
   * @return {void}
   */
  updateOffset() {
    const keep = this.element.querySelector("[data-sticky-keep]");
    this.element.style.setProperty("--sticky-offset", (keep ? keep.offsetTop : 0)+"px");
  }

  /**
   * @return {void}
   */
  update() {
    const top = parseFloat(window.getComputedStyle(this.element).top);
    const sticky = window.scrollY > 0 && this.element.getBoundingClientRect().top <= (Number.isNaN(top) ? 0 : top) + 1;
    this.element.classList.toggle("sticky", sticky);
    document.body.classList.toggle("is-bandeau-sticky", sticky);
  }
}
DomEventManager.addListener("component::initialize", () => {
  Sticky.initComponent();
});
