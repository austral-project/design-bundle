/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { Debug, DomEventManager } from "@austral/design";
import abstractComponent from "@austral/design/core/abstract/abstractComponent";

/**
 * Confirmation of a POST before it is sent (delete, duplicate, truncate of the admin), in the confirmation modal
 * (#modal-confirm, template @AustralDesign/components/modal/confirm.html.twig, included once in the layout): its title
 * is data-confirm, the text after it data-confirm-text (hidden without it), its buttons data-confirm-yes and
 * data-confirm-no. Two uses:
 *
 *   <form method="post" action="…" data-confirm="Delete this element?" data-confirm-yes="Confirm" data-confirm-no="Cancel">
 *
 * The submit is stopped and the modal is opened. The form is sent only when the user confirms (requestSubmit, with the
 * button that sent it). Without the modal on the page, the confirmation of the browser is used.
 *
 *   <button type="button" data-confirm-url="…" data-confirm="Delete this element?" data-confirm-yes="Confirm" data-confirm-no="Cancel">
 *
 * No form in the page (e.g. one button per row of a list, one modal for all of them): the click writes the URL in the
 * action of the form of the modal ([data-confirm-form], with the CSRF token given to the template) and opens the modal;
 * the confirm button sends that form: by the ReloadTrigger module (AJAX) when it has data-reload-trigger, else a native
 * POST. It is sent once until the next opening. data-confirm is required (the component is found by it). Without the
 * modal or its form on the page, the button does nothing (Debug log).
 *
 *   <button type="button" data-confirm="Delete this block?" data-confirm-yes="Delete" data-confirm-no="Cancel">
 *
 * An action of the page (no form, no URL, e.g. the removal of an element in an editor): the click opens the modal; when
 * the user confirms, "confirm::accepted" is dispatched on the button, up to its ancestors (bubbles), where the page
 * does the action. Without the modal on the page, the confirmation of the browser is used.
 *
 * The texts come from the template (translated by Twig): no inline script, compatible with a strict CSP.
 * The color and the style of the confirm button of the modal are given by the element, as its texts:
 * data-confirm-color (primary, secondary, tertiary: the danger color, e.g. a deletion) and data-confirm-theme (solid,
 * outline, soft, ghost, link). Without them, the button gets back the color and the style of the template.
 *
 * Without JavaScript, a form is sent without confirmation (the action stays protected by POST + CSRF) and a button
 * [data-confirm-url] does nothing.
 *
 * Only a URL of the site is confirmed and sent (defense in depth, the templates already check it): the action of the
 * form, or data-confirm-url, resolved against the base URL of the page must have the origin of the page. Another
 * URL is refused (Debug log): nothing is sent, the CSRF token of the form of the modal never goes to another site.
 */
export default class Confirm extends abstractComponent {

  // Id of the confirmation modal (Austral:Modal)
  static MODAL_ID = "modal-confirm";

  // Form [data-confirm] or button of an action of the page waiting for the answer of the user; null: the form of the
  // modal is sent (data-confirm-url)
  static current = null;

  static initComponent() {
    super.initComponent("confirm");
    Confirm.bindModal();
  }

  /**
   * True when the URL, resolved against the base URL of the page, has the origin of the page.
   *
   * @param {string} url
   * @return {boolean}
   */
  static isSameOrigin(url) {
    try {
      return new URL(url, document.baseURI).origin === window.location.origin;
    } catch {
      return false;
    }
  }

  /**
   * The submit of the form of the modal (its confirm button), bound once for the modal, also after a reload of the
   * page. Listened in the capture phase on the modal, so before the listener of the ReloadTrigger module on the form:
   * - a waiting form [data-confirm]: the submit of the modal is stopped (it does not reach ReloadTrigger), the modal is
   *   closed and the waiting form is sent (with its own data-reload-trigger, if it has one);
   * - data-confirm-url: without action, or already sent since the opening, the submit is stopped; else the modal is
   *   closed and the submit goes on (ReloadTrigger sends it in AJAX when the form has data-reload-trigger, else a
   *   native POST).
   *
   * @return {void}
   */
  static bindModal() {
    const modal = document.getElementById(Confirm.MODAL_ID);
    if (!modal?.querySelector("[data-confirm-form]") || modal.hasAttribute("data-confirm-bound")) {
      return;
    }
    modal.setAttribute("data-confirm-bound", "");
    DomEventManager.addListener("submit", (event) => {
      const form = event.target;
      if (!(form instanceof HTMLFormElement) || !form.hasAttribute("data-confirm-form")) {
        return;
      }
      const current = Confirm.current;
      Confirm.current = null;
      if (current || !form.getAttribute("action") || form.hasAttribute("data-confirm-sent")) {
        event.preventDefault();
        event.stopPropagation();
        if (current) {
          DomEventManager.dispatch("modal::" + Confirm.MODAL_ID + "::close");
          current.send();
        }
        return;
      }
      form.setAttribute("data-confirm-sent", "");
      DomEventManager.dispatch("modal::" + Confirm.MODAL_ID + "::close");
    }, modal, true);
  }

  create() {
    this.confirmed = false;
    this.submitter = null;
  }

  /**
   * A button [data-confirm-url] asks at the click, a form [data-confirm] at the submit.
   *
   * @return {void}
   */
  addEventListener() {
    if (this.element.tagName !== "FORM" && this.element.hasAttribute("data-confirm-url")) {
      this.element.addEventListener("click", (event) => {
        event.preventDefault();
        this.askUrl();
      });
      return;
    }
    if (this.element.tagName !== "FORM") {
      this.element.addEventListener("click", (event) => {
        event.preventDefault();
        this.askAction();
      });
      return;
    }
    this.element.addEventListener("submit", (event) => {
      if (this.confirmed) {
        this.confirmed = false;
        return;
      }
      event.preventDefault();
      this.submitter = event.submitter ?? null;
      this.ask();
    });
  }

  /**
   * Opens the confirmation modal with the texts of the form, or the confirmation of the browser without it. The action
   * of the form of the modal is removed: only the waiting form can be sent.
   *
   * @return {void}
   */
  ask() {
    // The attribute, not form.action: an input named "action" would hide the property
    const action = this.element.getAttribute("action") ?? "";
    if (!Confirm.isSameOrigin(action)) {
      Debug.log("Confirm - The action of the form is not a URL of the site: " + action);
      return;
    }
    const modal = document.getElementById(Confirm.MODAL_ID);
    if (!modal) {
      if (window.confirm(this.element.dataset.confirm ?? "")) {
        this.send();
      }
      return;
    }
    Confirm.bindModal();
    modal.querySelector("[data-confirm-form]")?.removeAttribute("action");
    this.open(modal, this);
  }

  /**
   * Button [data-confirm-url]: writes its URL in the action of the form of the modal (which can be sent again) and
   * opens the modal with its texts. Without the modal or its form on the page, or for a URL that is not of the site,
   * nothing is done.
   *
   * @return {void}
   */
  askUrl() {
    const url = this.element.dataset.confirmUrl ?? "";
    if (!Confirm.isSameOrigin(url)) {
      Debug.log("Confirm - data-confirm-url is not a URL of the site: " + url);
      return;
    }
    const modal = document.getElementById(Confirm.MODAL_ID);
    const form = modal?.querySelector("[data-confirm-form]");
    if (!form) {
      Debug.log("Confirm - No form [data-confirm-form] in #" + Confirm.MODAL_ID + ": " + url);
      return;
    }
    Confirm.bindModal();
    form.setAttribute("action", url);
    form.removeAttribute("data-confirm-sent");
    this.open(modal, null);
  }

  /**
   * An action of the page (a button without URL): opens the modal with its texts, the action is done at the
   * confirmation (send()). The action of the form of the modal is removed: only this button is answered. Without the
   * modal, the confirmation of the browser.
   *
   * @return {void}
   */
  askAction() {
    const modal = document.getElementById(Confirm.MODAL_ID);
    if (!modal?.querySelector("[data-confirm-form]")) {
      if (window.confirm(this.element.dataset.confirm ?? "")) {
        this.send();
      }
      return;
    }
    Confirm.bindModal();
    modal.querySelector("[data-confirm-form]").removeAttribute("action");
    this.open(modal, this);
  }

  /**
   * Writes the texts of the element in the modal and opens it.
   *
   * @param {HTMLElement} modal
   * @param {Confirm|null} current - The form to send (or the action to do) at the confirmation, null for the form of
   *                                 the modal
   * @return {void}
   */
  open(modal, current) {
    this.setText(modal.querySelector("[data-confirm-title] .value"), this.element.dataset.confirm);
    this.setText(modal.querySelector("[data-confirm-yes] .entitled"), this.element.dataset.confirmYes);
    this.setText(modal.querySelector("[data-confirm-no] .entitled"), this.element.dataset.confirmNo);
    this.setDescription(modal.querySelector("[data-confirm-text]"));
    this.setButtonStyle(modal.querySelector("[data-confirm-yes]"));
    Confirm.current = current;
    DomEventManager.dispatch("modal::" + Confirm.MODAL_ID + "::open");
  }

  /**
   * Text after the title: the one of the element (data-confirm-text), hidden without it (it belongs to one action,
   * it is not kept for the next confirmation).
   *
   * @param {HTMLElement|null} element
   * @return {void}
   */
  setDescription(element) {
    if (!element) {
      return;
    }
    const value = this.element.dataset.confirmText ?? "";
    (element.querySelector("p") ?? element).textContent = value;
    element.hidden = "" === value;
  }

  /**
   * Color and style of the confirm button: those of the element (data-confirm-color, data-confirm-theme), else those of
   * the template, kept on the button at the first opening (the modal is shared by every confirmation).
   *
   * @param {HTMLElement|null} button
   * @return {void}
   */
  setButtonStyle(button) {
    if (!button) {
      return;
    }
    for (const [name, value] of [["color", this.element.dataset.confirmColor], ["theme", this.element.dataset.confirmTheme]]) {
      const key = "confirmDefault" + name.charAt(0).toUpperCase() + name.slice(1);
      const current = [...button.classList].find((className) => className.startsWith(name + "-"));
      if (button.dataset[key] === undefined) {
        button.dataset[key] = current ? current.slice(name.length + 1) : "";
      }
      const next = value || button.dataset[key];
      if (current) {
        button.classList.remove(current);
      }
      if (next) {
        button.classList.add(name + "-" + next);
      }
    }
  }

  /**
   * Text of an element of the modal, kept when the form or the button does not give one.
   *
   * @param {HTMLElement|null} element
   * @param {string|undefined} text
   * @return {void}
   */
  setText(element, text) {
    if (element && text) {
      element.textContent = text;
    }
  }

  /**
   * Sends the form: requestSubmit (validation, submit event, button that sent it), else submit(). For an action of the
   * page (a button without URL): "confirm::accepted" on the button, up to its ancestors.
   *
   * @return {void}
   */
  send() {
    if (this.element.tagName !== "FORM") {
      DomEventManager.dispatch("confirm::accepted", {button: this.element}, this.element, {bubbles: true});
      return;
    }
    this.confirmed = true;
    if (typeof this.element.requestSubmit === "function") {
      this.element.requestSubmit(this.submitter?.form === this.element ? this.submitter : null);
    } else {
      HTMLFormElement.prototype.submit.call(this.element);
    }
  }
}

DomEventManager.addListener("component::initialize", () => {
  Confirm.initComponent();
});
