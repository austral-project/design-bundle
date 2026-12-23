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
 *
 * The bar is smaller when it is sticky (padding, title): the browser must not move the scroll to keep the content
 * in place (scroll anchoring of Firefox, disabled by components/headband), otherwise the bar jumps. The class is
 * removed a few pixels after the threshold where it is added, so that it never switches back and forth.
 *
 * The height lost by the bar when it sticks is given back below it (--sticky-compensation, its margin-bottom in
 * components/headband): the height of the page does not change. Otherwise, near the bottom of a page a little taller
 * than the window, the page gets shorter than the scroll, the browser moves the scroll up, the bar is no longer
 * sticky and grows again: the scroll jumps.
 */
export default class Sticky extends abstractComponent {

  static initComponent() {
    super.initComponent("sticky-bandeau");
  }

  /**
   * Pixels between the threshold where the class "sticky" is added and the one where it is removed.
   *
   * @type {number}
   */
  static HYSTERESIS = 6;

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
    // The fonts and the images change the position measured at the creation
    this.addExternalListener("load", () => {
      this.updateOffset();
      this.requestUpdate();
    }, window, {passive: true});
  }

  destroy() {
    document.body.classList.remove("is-bandeau-sticky");
    this.element?.style.removeProperty("--sticky-compensation");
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
    const element = this.element;
    const keep = element.querySelector("[data-sticky-keep]");
    element.style.setProperty("--sticky-offset", (keep ? keep.offsetTop : 0)+"px");
  }

  /**
   * @return {void}
   */
  update() {
    const top = parseFloat(window.getComputedStyle(this.element).top);
    const threshold = (Number.isNaN(top) ? 0 : top) + 1 + (this.element.classList.contains("sticky") ? Sticky.HYSTERESIS : 0);
    const sticky = window.scrollY > 0 && this.element.getBoundingClientRect().top <= threshold;
    if (sticky !== this.element.classList.contains("sticky")) {
      this.setSticky(sticky);
    }
    document.body.classList.toggle("is-bandeau-sticky", sticky);
  }

  /**
   * The class "sticky", and the height the bar loses with it given back below it (--sticky-compensation): the height
   * of the page stays the same.
   *
   * @param {boolean} sticky
   * @return {void}
   */
  setSticky(sticky) {
    const element = this.element;
    if (sticky) {
      // The whole height first, then the exact one: the page is never shorter than the scroll while the sticky bar is
      // measured (the browser would move the scroll up at once)
      const height = element.offsetHeight;
      element.style.setProperty("--sticky-compensation", height+"px");
      element.classList.add("sticky");
      element.style.setProperty("--sticky-compensation", Math.max(0, height - element.offsetHeight)+"px");
    }
    else {
      element.classList.remove("sticky");
      element.style.removeProperty("--sticky-compensation");
    }
  }
}
DomEventManager.addListener("component::initialize", () => {
  Sticky.initComponent();
});
