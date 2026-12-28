/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import {abstractModule, DomEventManager, Hook, Debug } from "@austral/design";

/**
 * The PageTransition class is responsible for managing page transitions,
 * including transition effects at the start and end of transitions,
 * as well as scroll-based transitions. This class extends the abstractModule,
 * enabling it to integrate easily into a modular architecture.
 *
 * It listens for specific events to trigger the appropriate transition behaviors
 * and provides methods for customizing those behaviors such as fade-in/out effects
 * and smooth scrolling.
 *
 * Event Listeners:
 * - `page-transition::start`: Triggers the transition start effect.
 * - `page-transition::end`: Triggers the transition end effect.
 * - `page-transition::scroll`: Handles scroll-based transitions.
 */
export default class PageTransition extends abstractModule {

  /**
   * Initializes and handles page transition events such as start, end, and scroll.
   * This method checks for the presence of a "data-page-transition" attribute on the
   * document body to determine initialization. It sets up event listeners for page
   * transition events and ensures appropriate methods are invoked within each event
   * lifecycle including triggering relevant dispatches upon the completion of transitions.
   *
   * @return {void} This method does not return a value.
   */
  async load() {
    let initialise = document.body.hasAttribute("data-page-transition");
    this.isFirstTransition = true;
    this.transitionIsStarted = false;
    this.transitionName = null;
    if (initialise) {
      Debug.log("PageTransition - Load");

      await Hook.run('pageTransition.load', {
        module: this,
      });

      this.isInitialise = true;
      DomEventManager.addListener("page-transition::start", () => {
        this.transitionStart().then(resolve => {
          DomEventManager.dispatch("page-transition::start.finish");
        });
      });
      DomEventManager.addListener("page-transition::end", () => {
        this.transitionEnd().then(resolve => {
          DomEventManager.dispatch("page-transition::end.finish");
        });
      });

      DomEventManager.addListener("page-transition::scroll", (event) => {
        this.transitionScroll(
          event.data.scrollContainer !== undefined && event.data.scrollContainer ? event.data.scrollContainer : window,
          event.data.scrollToElement !== undefined && event.data.scrollToElement ? event.data.scrollToElement : null,
          event.data.scrollTopOffset !== undefined && event.data.scrollTopOffset ? event.data.scrollTopOffset : 0,
          event.data.behavior !== undefined && event.data.behavior ? event.data.behavior : "instant",
        ).then(resolve => {
          DomEventManager.dispatch("page-transition::scroll.finish");
        });
      });
    }
  }

  getTransitionName() {
    return this.transitionName;
  }

  /**
   * Initiates the start of a page transition by triggering a fade-out animation
   * on the body container element and logging the transition start event.
   *
   * @return {Promise<void>} Resolves when the transition start operations are complete.
   */
  async transitionStart(transitionName = null)
  {
    this.transitionName = transitionName;
    Debug.log("PageTransition - Start - Start");
    await Hook.run('pageTransition.start', {
      module: this,
      transitionName: this.transitionName
    });
    Debug.log("PageTransition - Start - End");

  }

  /**
   * Handles the end of a page transition by logging a debug message and
   * updating the opacity of the body container element.
   *
   * @return {Promise<void>} A promise that resolves once the opacity animation has completed.
   */
  async transitionEnd()
  {
    let transitionName = this.transitionName;
    this.transitionName = null;
    Debug.log("PageTransition - End - Start");
    await Hook.run('pageTransition.end', {
      module: this,
      transitionName: transitionName
    });
    Debug.log("PageTransition - End - End");
  }

  /**
   * Scrolls the specified container to the given element or position with customizable offset and behavior.
   *
   * @param {HTMLElement|Window} [scrollContainer=window] The container in which the scroll should take place. Defaults to the window object.
   * @param {HTMLElement|string|null} [scrollToElement=null] The target element to scroll to. Can be a DOM element, a CSS selector string, or null.
   * @param {number} [scrollTopOffset=0] The offset to subtract from the target element's top position during the scroll. Defaults to 0.
   * @param {string} [behavior="instant"] The scrolling behavior, such as "smooth" or "instant". Defaults to "instant".
   * @return {Promise<void>} Does not return any value.
   */
  async transitionScroll(scrollContainer = window, scrollToElement = null, scrollTopOffset = 0, behavior = "instant")
  {
    Debug.log("PageTransition - Scroll");
    let scrollY = 0;
    if (typeof scrollToElement === "string" || scrollToElement instanceof String) {
      if(scrollToElement)
      {
        scrollToElement = document.querySelector(scrollToElement);
      }
    }
    let scrollContainerY = (scrollContainer === window || scrollContainer === null) ? window.scrollY : scrollContainer.scrollTop;
    if(scrollToElement) {
      scrollY = scrollToElement.getBoundingClientRect().top + scrollContainerY - scrollTopOffset;
    }
    let promise = Promise.resolve();
    promise.then(() => {
      setTimeout(()=>{
        if(scrollContainer) {
          scrollContainer.scroll({top: scrollY,  behavior: behavior});
        }
      });
      Debug.log("PageTransition Scroll - Fini");
    });
    return promise;
  }

  /**
   * Shows the element of an anchor, at its scroll-margin. To call once the page is initialized (event page::init): the
   * components created before it can change the height of the page. Without element, the scroll does not change.
   *
   * @param {string} hash The anchor with its "#", encoded or not.
   * @return {void}
   */
  scrollToAnchor(hash)
  {
    let id = hash.slice(1);
    try {
      id = decodeURIComponent(id);
    } catch(error) {
      Debug.log("PageTransition - Anchor not encoded", error);
    }
    if(id) {
      setTimeout(() => document.getElementById(id)?.scrollIntoView({behavior: "instant"}), 50);
    }
  }
}
