/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
import {abstractModule, DomEventManager, Hook, Debug} from "@austral/design";

/**
 * Statuses of a notification (classes notification-<status>, see components/notification).
 *
 * @type {string[]}
 */
const STATUSES = ["success", "info", "warning", "error"];

/**
 * Time on screen by status, in milliseconds (0: stays until it is closed).
 *
 * @type {Object<string, number>}
 */
const TIMEOUTS = {success: 5000, info: 5000, warning: 8000, error: 0};

/**
 * Time before a text is written in the zone of the screen readers, in milliseconds: they must know the zone first.
 *
 * @type {number}
 */
const ANNOUNCE_DELAY = 100;

/**
 * Notifications of the page (flash messages): a stack fixed on the screen, in the design system (replaces the module
 * AlertSwal and SweetAlert2 in 4.0).
 *
 * The flash messages are rendered by the server (template @AustralDesign/components/notification/notifications.html.twig):
 * init() gives them their behaviour, at each initialization of the page (Page, also after a ReloadTrigger). A script
 * shows one with the event notification::show ({text, status, timeout}) or utils.notification.notify().
 *
 * - success and info leave after 5 s, warning after 8 s, error stays (data-notification-timeout in ms, 0: stays);
 * - the time stops while the pointer is over the notification or the focus is in it;
 * - each one has a close button (keyboard): for a notification of a script, a clone of the Austral:Button of the
 *   <template data-notification-template> of the server (a minimal button without template); the texts are written
 *   with textContent (never HTML);
 * - the screen readers get the text, without the close button, in a hidden zone aria-live of the page, empty at its loading
 *   (NVDA does not announce a status added with its text), removed with its notification; the errors have their own zone,
 *   assertive: an alert in a zone aria-live is read twice;
 * - no movement with prefers-reduced-motion.
 *
 * Hooks: "notification.initialise" ({module}). Event: notification::show.
 */
export default class Notification extends abstractModule {

  async load() {
    if (!this.isInitialise) {
      Debug.log("Notification - Load");
      this.isInitialise = true;
      /** @type {WeakMap<HTMLElement, HTMLElement>} text read by the screen readers, by notification */
      this.messages = new WeakMap();
      this.closeLabel = "Close";
      this.zone();
      this.zone(true);
      DomEventManager.addListener("notification::show", (event) => {
        this.show(event.detail || {});
      });
      await Hook.run("notification.initialise", {module: this});
    }
  }

  /**
   * init
   * Gives their behaviour to the notifications of the container not bound yet (rendered by the server).
   *
   * @param {Document|Element} container
   *
   * @return {void}
   */
  init(container = document) {
    const stack = container.querySelector ? container.querySelector("[data-notifications]") : null;
    if (stack && stack.dataset.notificationsClose) {
      this.closeLabel = stack.dataset.notificationsClose;
    }
    container.querySelectorAll("[data-notification]:not([data-notification-bound])").forEach((element) => {
      this.bind(element);
    });
  }

  /**
   * show
   * Adds a notification to the stack of the page.
   *
   * @param {{text: string, status?: string, timeout?: number}} options
   *
   * @return {HTMLElement|null} the notification, null without text
   */
  show(options) {
    const text = (options.text ?? options.title ?? "").toString();
    if ("" === text) {
      return null;
    }
    const status = STATUSES.includes(options.status) ? options.status : "info";
    const element = document.createElement("div");
    element.className = `notification notification-${status}`;
    element.setAttribute("data-notification", status);
    if (Number.isFinite(options.timeout)) {
      element.setAttribute("data-notification-timeout", String(options.timeout));
    }
    const paragraph = document.createElement("p");
    paragraph.className = "notification-text";
    paragraph.textContent = text;
    element.appendChild(paragraph);
    element.appendChild(this.closeButton());
    this.stack().appendChild(element);
    this.bind(element);

    return element;
  }

  /**
   * closeButton
   * The close button of a notification: a clone of the icon-only Austral:Button of the template rendered by the server
   * (<template data-notification-template>); a minimal button when the page has no template.
   *
   * @return {HTMLElement}
   */
  closeButton() {
    const template = document.querySelector("template[data-notification-template]");
    const button = template?.content.querySelector("[data-notification-close]");
    if (button) {
      return button.cloneNode(true);
    }
    const fallback = document.createElement("button");
    fallback.type = "button";
    fallback.className = "notification-close";
    fallback.setAttribute("data-notification-close", "");
    fallback.setAttribute("aria-label", this.closeLabel);
    fallback.textContent = "×";

    return fallback;
  }

  /**
   * stack
   *
   * @return {HTMLElement} the stack of the page, created at the end of the body when the page has none
   */
  stack() {
    let stack = document.querySelector("[data-notifications]");
    if (!stack) {
      stack = document.createElement("div");
      stack.className = "notifications";
      stack.setAttribute("data-notifications", "");
      document.body.appendChild(stack);
    }

    return stack;
  }

  /**
   * zone
   * Not in the stack, which is empty without notification and replaced with the content of the page.
   *
   * @param {boolean} assertive - The zone of the errors, which stop the text being read
   *
   * @return {HTMLElement} the hidden zone read by the screen readers, created at the end of the body when the page has none
   */
  zone(assertive = false) {
    const live = assertive ? "assertive" : "polite";
    let zone = document.querySelector("[data-notifications-live][aria-live='" + live + "']");
    if (!zone) {
      zone = document.createElement("div");
      zone.className = "visually-hidden";
      zone.setAttribute("aria-live", live);
      zone.setAttribute("data-notifications-live", "");
      document.body.appendChild(zone);
    }

    return zone;
  }

  /**
   * announce
   * Gives the text of a notification to the screen readers.
   *
   * @param {HTMLElement} element
   *
   * @return {HTMLElement} the text in its zone
   */
  announce(element) {
    const message = document.createElement("p");
    const assertive = "error" === element.getAttribute("data-notification");
    message.textContent = (element.querySelector(".notification-text") ?? element).textContent.trim();
    this.zone(assertive);
    setTimeout(() => {
      if (element.isConnected) {
        this.zone(assertive).appendChild(message);
      }
    }, ANNOUNCE_DELAY);

    return message;
  }

  /**
   * bind
   * Text for the screen readers, close button, timer (stopped while hovered or focused) and entrance of a notification.
   *
   * @param {HTMLElement} element
   *
   * @return {void}
   */
  bind(element) {
    element.setAttribute("data-notification-bound", "");
    this.messages.set(element, this.announce(element));
    const status = element.getAttribute("data-notification");
    const attribute = parseInt(element.getAttribute("data-notification-timeout") ?? "", 10);
    const timeout = Number.isNaN(attribute) ? (TIMEOUTS[status] ?? TIMEOUTS.info) : attribute;
    let timer = null;
    const start = () => {
      if (timeout > 0 && null === timer) {
        timer = setTimeout(() => this.close(element), timeout);
      }
    };
    const stop = () => {
      clearTimeout(timer);
      timer = null;
    };
    const close = element.querySelector("[data-notification-close]");
    if (close) {
      DomEventManager.addListener("click", () => this.close(element), close);
    }
    DomEventManager.addListener(["mouseenter", "focusin"], stop, element);
    DomEventManager.addListener(["mouseleave", "focusout"], (event) => {
      if (!element.contains(event.relatedTarget) && !element.matches(":hover")) {
        start();
      }
    }, element);
    requestAnimationFrame(() => element.classList.add("is-visible"));
    start();
  }

  /**
   * close
   * Removes a notification, after its exit transition (at once with prefers-reduced-motion).
   *
   * @param {HTMLElement} element
   *
   * @return {void}
   */
  close(element) {
    if (!element.isConnected || element.classList.contains("is-leaving")) {
      return;
    }
    this.messages.get(element)?.remove();
    element.classList.add("is-leaving");
    element.classList.remove("is-visible");
    const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    const remove = () => {
      DomEventManager.removeAllListeners(element);
      element.remove();
    };
    if (reduce) {
      remove();
      return;
    }
    element.addEventListener("transitionend", remove, {once: true});
    setTimeout(remove, 400);
  }
}
