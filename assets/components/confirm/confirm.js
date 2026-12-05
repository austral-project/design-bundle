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
 * Confirmation of a form before it is sent (delete, duplicate, truncate of the admin).
 *
 *   <form method="post" action="…" data-confirm="Delete this element?" data-confirm-yes="Confirm" data-confirm-no="Cancel">
 *
 * The submit is stopped and the confirmation modal is opened (#modal-confirm, template
 * @AustralDesign/components/modal/confirm.html.twig, included once in the layout): its title is data-confirm, its
 * buttons data-confirm-yes and data-confirm-no. The form is sent only when the user confirms (requestSubmit, with the
 * button that sent it). Without the modal on the page, the confirmation of the browser is used. The texts come from
 * the template (translated by Twig): no inline script, compatible with a strict CSP.
 * Without JavaScript, the form is sent without confirmation: the action stays protected by POST + CSRF.
 */
export default class Confirm extends abstractComponent {

  // Id of the confirmation modal (Austral:Modal)
  static MODAL_ID = "modal-confirm";

  // Form waiting for the answer of the user
  static current = null;

  static initComponent() {
    super.initComponent("confirm");
    Confirm.bindModal();
  }

  /**
   * The confirm button of the modal sends the waiting form (once for the modal, also after a reload of the page).
   *
   * @return {void}
   */
  static bindModal() {
    const modal = document.getElementById(Confirm.MODAL_ID);
    const yes = modal?.querySelector("[data-confirm-yes]");
    if (!yes || yes.hasAttribute("data-confirm-bound")) {
      return;
    }
    yes.setAttribute("data-confirm-bound", "");
    DomEventManager.addListener("click", (event) => {
      event.preventDefault();
      DomEventManager.dispatch("modal::" + Confirm.MODAL_ID + "::close");
      Confirm.current?.send();
      Confirm.current = null;
    }, yes);
  }

  create() {
    this.confirmed = false;
    this.submitter = null;
  }

  addEventListener() {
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
   * Opens the confirmation modal with the texts of the form, or the confirmation of the browser without it.
   *
   * @return {void}
   */
  ask() {
    const modal = document.getElementById(Confirm.MODAL_ID);
    if (!modal) {
      if (window.confirm(this.element.dataset.confirm ?? "")) {
        this.send();
      }
      return;
    }
    Confirm.bindModal();
    this.setText(modal.querySelector("[data-confirm-title] .value"), this.element.dataset.confirm);
    this.setText(modal.querySelector("[data-confirm-yes] .entitled"), this.element.dataset.confirmYes);
    this.setText(modal.querySelector("[data-confirm-no] .entitled"), this.element.dataset.confirmNo);
    Confirm.current = this;
    DomEventManager.dispatch("modal::" + Confirm.MODAL_ID + "::open");
  }

  /**
   * Text of an element of the modal, kept when the form does not give one.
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
   * Sends the form: requestSubmit (validation, submit event, button that sent it), else submit().
   *
   * @return {void}
   */
  send() {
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
