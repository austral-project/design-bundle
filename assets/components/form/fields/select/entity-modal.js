/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
import { abstractComponent, Config, DomEventManager, Request } from "@austral/design";

/**
 * Select of an entity created or edited in a modal (EntityField of form-bundle): the URLs on the select,
 * data-entity-create and data-entity-edit (its "__id__" replaced by the value edited).
 *
 *   <select id="form_category" data-select data-entity-create="/…?view=modal" data-entity-edit="/…/__id__?view=modal">
 *   <button type="button" aria-controls="form_category" data-entity-modal="edit">…</button>
 *   <button type="button" aria-controls="form_category" data-entity-modal="create">…</button>
 *
 * The buttons of the form theme, at the end of the box of the row (data-entity-modal: "create", or "edit" for the value
 * of a single select, hidden without value; the select of the row, its id in aria-controls) and the button "edit" of each value of a multiple select (data-entity-modal-value, added by select.js to the
 * template of the values of Choices.js) open a modal: a clone of the Austral:Modal of the template
 * [data-entity-modal-template] (Austral:Form:Fields:EntityModal, rendered once in the page), with its own id, added to
 * the body and initialised as the other components. Its content is the templateHtml of the JSON of the URL (GET); the
 * form of the content (data-form-ajax) is sent by form-ajax.js. The modal is named by the first title of its content
 * (aria-labelledby), else by its aria-label. Closed, the modal and the components of its content are removed.
 *
 * Nested modals: a select of the form of a modal opens a modal over it (a level). The levels are in a stack, in the
 * order of their opening. The event "entity-field::saved" ({id, label, create}, dispatched by form-ajax.js before it
 * closes the modal) is for the select of the level on top only: create, the option added (value: id, label: label)
 * and chosen; edit, the label of the option and of its value changed. The label is text: escaped before it is given to
 * Choices.js (allowHTML).
 *
 * Security: only the URLs of the same origin (http, https) are loaded, the value is encoded in the URL, no modal
 * "edit" without value.
 */
export default class EntityModal extends abstractComponent {

  /**
   * The levels open, in the order of their opening: the last one is on top.
   *
   * @type {Array<{modal: HTMLElement, select: HTMLSelectElement, saved: boolean, focus: HTMLElement|null}>}
   */
  static stack = [];

  /**
   * Number of the modals cloned, for their ids.
   *
   * @type {number}
   */
  static count = 0;

  static initComponent() {
    super.initComponent("entity-modal");
  }

  /**
   * The mode of the button and its select: the select of its row (an id can be twice in the page, in a modal), its id
   * in aria-controls.
   *
   * @return {void}
   */
  create() {
    this.mode = this.element.getAttribute("data-entity-modal") === "edit" ? "edit" : "create";
    const row = this.element.closest(".field-row");
    const select = row ? row.querySelector("select[data-select]") : null;
    this.select = select && select.id === this.element.getAttribute("aria-controls") ? select : null;
  }

  /**
   * The click opens the modal; the button "edit" of a single select follows its value.
   *
   * @return {void}
   */
  addEventListener() {
    super.addEventListener();
    if (!this.select) {
      return;
    }
    DomEventManager.addListener("click", (event) => {
      event.preventDefault();
      EntityModal.open(this.select, this.mode, this.mode === "edit" ? this.select.value : null, this.element);
    }, this.element);
    if (this.mode === "edit") {
      this.toggle();
      this.addExternalListener("change", () => this.toggle(), this.select);
    }
  }

  /**
   * The button "edit" is hidden without value.
   *
   * @return {void}
   */
  toggle() {
    this.element.hidden = this.select.value === "";
  }

  /**
   * Opens a modal for a select: a clone of the modal of the template, the content of the URL in it.
   *
   * @param {HTMLSelectElement} select
   * @param {string} mode "create" or "edit"
   * @param {string|null} [value=null] The value edited
   * @param {HTMLElement|null} [button=null] The button that opens the modal (its state "load")
   * @return {Promise<void>}
   */
  static async open(select, mode, value = null, button = null) {
    const url = EntityModal.url(select, mode, value);
    const template = document.querySelector("template[data-entity-modal-template]");
    if (url === null || !template || (button && button.classList.contains("load"))) {
      return;
    }
    document.body.classList.add("load");
    if (button) {
      button.classList.add("load");
    }
    const modal = await EntityModal.createModal(template);
    const component = modal ? Config.getComponentByElement("modal", modal) : null;
    let loaded = false;
    if (component) {
      const level = {modal: modal, select: select, saved: false, focus: null};
      EntityModal.stack.push(level);
      const closed = () => {
        DomEventManager.removeListener("modal::" + modal.id + "::close.finish", closed);
        EntityModal.remove(level);
      };
      DomEventManager.addListener("modal::" + modal.id + "::close.finish", closed);
      await new Request(url, "GET").execute(async (fetchResponse) => {
        let json = null;
        try {
          json = await fetchResponse.json();
        } catch (e) {
          json = null;
        }
        if (json && json.status === "success" && typeof json.templateHtml === "string") {
          loaded = true;
          const templateHtml = new DOMParser().parseFromString(json.templateHtml, "text/html");
          component.innerHtml(templateHtml.body.innerHTML, button);
        }
      });
      if (!loaded) {
        closed();
      }
    }
    if (!loaded) {
      document.body.classList.remove("load");
      if (button) {
        button.classList.remove("load");
      }
    }
  }

  /**
   * The URL of the modal: data-entity-create, or data-entity-edit with the value (encoded) for "__id__". Null without
   * URL, without value to edit or for a URL of another origin.
   *
   * @param {HTMLSelectElement} select
   * @param {string} mode "create" or "edit"
   * @param {string|null} [value=null]
   * @return {string|null}
   */
  static url(select, mode, value = null) {
    if (mode === "edit") {
      const url = select.getAttribute("data-entity-edit");
      if (!url || value === null || value === "") {
        return null;
      }
      return EntityModal.sameOrigin(url.split("__id__").join(encodeURIComponent(value)));
    }
    const url = select.getAttribute("data-entity-create");
    return url ? EntityModal.sameOrigin(url) : null;
  }

  /**
   * The absolute URL when it is of the origin of the page (http or https), without credentials, null otherwise.
   *
   * @param {string} value
   * @return {string|null}
   */
  static sameOrigin(value) {
    let url = null;
    try {
      url = new URL(value, window.location.origin);
    } catch (e) {
      return null;
    }
    if (url.origin !== window.location.origin || !["http:", "https:"].includes(url.protocol) || url.username !== "" || url.password !== "") {
      return null;
    }
    return url.href;
  }

  /**
   * A clone of the modal of the template, with its own id, added to the body and initialised (components::load).
   *
   * @param {HTMLTemplateElement} template
   * @return {Promise<HTMLElement|null>} The modal, null when it can not be created (then removed)
   */
  static createModal(template) {
    return new Promise((resolve) => {
      const source = template.content.querySelector("[data-entity-modal-dialog]");
      if (!source) {
        resolve(null);
        return;
      }
      let options = {};
      try {
        options = JSON.parse(template.getAttribute("data-entity-modal-template")) || {};
      } catch (e) {
        options = {};
      }
      let modalOptions = {};
      try {
        modalOptions = JSON.parse(source.getAttribute("data-modal")) || {};
      } catch (e) {
        modalOptions = {};
      }
      let id = "";
      do {
        EntityModal.count += 1;
        id = (options.modal || "entity-modal") + "-" + EntityModal.count;
      } while (document.getElementById(id));
      const modal = document.importNode(source, true);
      modal.id = id;
      modal.setAttribute("data-modal", JSON.stringify(Object.assign(modalOptions, {modalId: id})));
      document.body.appendChild(modal);
      const content = modal.querySelector("[data-modal-content]");
      if (content) {
        new MutationObserver(() => EntityModal.labelled(modal)).observe(content, {childList: true});
      }
      DomEventManager.dispatch("components::load", {timeout: 0});
      EntityModal.whenReady(modal, (ready) => {
        if (!ready) {
          modal.remove();
        }
        resolve(ready);
      });
    });
  }

  /**
   * Resolves when the Modal component is initialised on the modal (its creation is asynchronous).
   *
   * @param {HTMLElement} modal
   * @param {function(HTMLElement|null): void} resolve
   * @param {number} [tries=0]
   * @return {void}
   */
  static whenReady(modal, resolve, tries = 0) {
    const component = Config.getComponentByElement("modal", modal);
    if (component && component.timeline) {
      resolve(modal);
      return;
    }
    if (tries >= 100) {
      resolve(null);
      return;
    }
    setTimeout(() => EntityModal.whenReady(modal, resolve, tries + 1), 50);
  }

  /**
   * The modal named by the first title of its content (aria-labelledby), else by its aria-label.
   *
   * @param {HTMLElement} modal
   * @return {void}
   */
  static labelled(modal) {
    const content = modal.querySelector("[data-modal-content]");
    const title = content ? content.querySelector("h1, h2") : null;
    if (!title) {
      modal.removeAttribute("aria-labelledby");
      return;
    }
    if (!title.id) {
      title.id = modal.id + "-title";
    }
    modal.setAttribute("aria-labelledby", title.id);
  }

  /**
   * Removes a level: the levels opened over it are closed, its modal and the components of its content destroyed and
   * out of the page. The focus goes to the element of the level (focus), when it is still in the page.
   *
   * @param {{modal: HTMLElement, select: HTMLSelectElement, saved: boolean, focus: HTMLElement|null}} level
   * @return {void}
   */
  static remove(level) {
    const index = EntityModal.stack.indexOf(level);
    if (index !== -1) {
      EntityModal.stack.slice(index + 1).reverse().forEach((over) => {
        DomEventManager.dispatch("modal::" + over.modal.id + "::close");
      });
      EntityModal.stack.splice(index, 1);
    }
    if (level.focus && level.focus.isConnected) {
      level.focus.focus({preventScroll: true});
    }
    if (!level.modal.isConnected) {
      return;
    }
    Config.reinit(level.modal);
    const uuid = level.modal.getAttribute("data-component-modal-uuid");
    if (uuid) {
      Config.removeComponent("modal", uuid);
    }
    if (level.modal.isConnected) {
      level.modal.remove();
    }
  }

  /**
   * The entity of the modal on top saved (event "entity-field::saved"): the option of its select added and chosen
   * (create) or its label changed (edit). Once by level, only when its modal is the open modal on top.
   *
   * @param {{id: string|number, label: string, create: boolean}} values
   * @return {void}
   */
  static saved(values) {
    const level = EntityModal.stack[EntityModal.stack.length - 1] ?? null;
    const modal = level ? Config.getComponentByElement("modal", level.modal) : null;
    if (!level || level.saved || !modal || !modal.isOnTop()) {
      return;
    }
    const id = values.id !== undefined && values.id !== null ? String(values.id) : "";
    const select = Config.getComponentByElement("select", level.select);
    if (id === "" || !select || !select.choices) {
      return;
    }
    level.saved = true;
    const label = values.label !== undefined && values.label !== null ? String(values.label) : id;
    if (values.create === true) {
      EntityModal.add(select, id, label);
    }
    else {
      level.focus = EntityModal.update(select, id, label);
    }
  }

  /**
   * Adds the option of a new entity to a select and chooses it. The select component reacts as to a choice of the
   * user (event "choice": the value of a single select, its label, the change of the form); a multiple select also
   * dispatches the change of the select.
   *
   * @param {Select} select The select component
   * @param {string} id
   * @param {string} label
   * @return {void}
   */
  static add(select, id, label) {
    select.choices.setChoices([{value: id, label: EntityModal.escape(label)}], "value", "label", false);
    select.choices.setChoiceByValue(id);
    DomEventManager.dispatch("choice", {choice: {value: id, disabled: false}}, select.element);
    if (select.element.multiple) {
      select.element.dispatchEvent(new Event("change", {bubbles: true}));
    }
  }

  /**
   * Changes the label of the option of an entity and of its value: the choices of Choices.js given again (its groups,
   * the values chosen kept), as the choices loaded from a URL (select.js). Choices.js 10 has no method to change a
   * choice: the choices are read in its store. The values of a multiple select are rendered again: the button "edit" of
   * the value, new, is returned for the focus (the one that opened the modal is no longer in the page).
   *
   * @param {Select} select The select component
   * @param {string} id
   * @param {string} label
   * @return {HTMLElement|null}
   */
  static update(select, id, label) {
    // Internal of Choices.js 10.1 (no public API to read the choices): to review on an upgrade of Choices.js
    const store = select.choices._store;
    if (!store || !store.choices.some((choice) => String(choice.value) === id)) {
      return null;
    }
    const chosen = [].concat(select.choices.getValue(true)).map((value) => String(value));
    const html = EntityModal.escape(label);
    const groups = {};
    const choices = [];
    store.choices.forEach((choice) => {
      const item = {
        value: choice.value,
        label: String(choice.value) === id ? html : choice.label,
        selected: chosen.includes(String(choice.value)),
        disabled: choice.disabled,
        placeholder: choice.placeholder,
        customProperties: choice.customProperties,
      };
      const group = store.groups.find((candidate) => candidate.id === choice.groupId);
      if (!group) {
        choices.push(item);
        return;
      }
      if (!groups[group.id]) {
        groups[group.id] = {id: group.id, label: group.value, disabled: group.disabled, choices: []};
        choices.push(groups[group.id]);
      }
      groups[group.id].choices.push(item);
    });
    select.choices.clearStore();
    select.choices.setChoices(choices, "value", "label", false);
    if (!select.element.multiple || !select.choicesElement) {
      return null;
    }
    return select.choicesElement.querySelector("[data-entity-modal-value=\"" + CSS.escape(id) + "\"]");
  }

  /**
   * The templates of Choices.js for a multiple select of an entity edited in a modal (callbackOnCreateTemplates): the
   * template of a value with its button "edit".
   *
   * @param {Function} Choices The class of Choices.js
   * @return {function(): object}
   */
  static valueTemplates(Choices) {
    return function () {
      return {
        item: function (config, data, removeItemButton) {
          const item = Choices.defaults.templates.item.call(this, config, data, removeItemButton);
          EntityModal.addValueButton(item, this.passedElement.element);
          return item;
        }
      };
    };
  }

  /**
   * Adds the button "edit" to a value of a multiple select: a clone of the template of the button, named with the label
   * of the value (text), before the button "remove" of Choices.js. The label of the value in data-label (read by
   * select.js for the name of the button "remove").
   *
   * @param {HTMLElement} item The value (.choices__item)
   * @param {HTMLSelectElement} select
   * @return {void}
   */
  static addValueButton(item, select) {
    const value = item.dataset.value ?? "";
    const template = document.querySelector("template[data-entity-modal-template]");
    const source = template ? template.content.querySelector("template[data-entity-modal-value-template]") : null;
    if (value === "" || !source || select.disabled) {
      return;
    }
    const button = document.importNode(source.content, true).querySelector("[data-entity-modal-value]");
    if (!button) {
      return;
    }
    const remove = item.querySelector("[data-button]");
    const label = item.textContent.replace(remove ? remove.textContent : "", "").trim();
    const text = (button.getAttribute("data-entity-modal-label") || "%label%").split("%label%").join(label);
    item.dataset.label = label;
    button.setAttribute("data-entity-modal-value", value);
    button.setAttribute("aria-controls", select.id);
    button.setAttribute("aria-label", text);
    button.setAttribute("title", text);
    const entitled = button.querySelector(".entitled");
    if (entitled) {
      entitled.textContent = text;
    }
    item.insertBefore(button, remove);
  }

  /**
   * The buttons "edit" of the values of a multiple select, listened in capture on the parent of .choices, before
   * Choices.js (its mousedown would highlight the value, its keydown would add the choice highlighted, its click
   * would open the list): the click opens the modal of the value.
   *
   * @param {Select} select The select component
   * @return {void}
   */
  static listenValues(select) {
    const container = select.choicesElement ? select.choicesElement.parentElement : null;
    if (!container) {
      return;
    }
    const valueButton = (event) => {
      const button = event.target.closest?.("[data-entity-modal-value]");
      return button && container.contains(button) ? button : null;
    };
    DomEventManager.addListener("mousedown", (event) => {
      if (valueButton(event)) {
        event.stopPropagation();
      }
    }, container, true);
    DomEventManager.addListener("keydown", (event) => {
      if (valueButton(event) && (event.key === "Enter" || event.key === " ")) {
        event.stopPropagation();
      }
    }, container, true);
    DomEventManager.addListener("click", (event) => {
      const button = valueButton(event);
      if (!button) {
        return;
      }
      event.preventDefault();
      event.stopPropagation();
      EntityModal.open(select.element, "edit", button.getAttribute("data-entity-modal-value"), button);
    }, container, true);
  }

  /**
   * A text escaped for Choices.js (allowHTML: its labels are HTML).
   *
   * @param {string} text
   * @return {string}
   */
  static escape(text) {
    const entities = {"&": "&amp;", "<": "&lt;", ">": "&gt;", "\"": "&quot;", "'": "&#039;"};
    return String(text).replace(/[&<>"']/g, (character) => entities[character]);
  }

}
DomEventManager.addListener("component::initialize", () => {
  EntityModal.initComponent();
});
DomEventManager.addListener("entity-field::saved", (event) => {
  EntityModal.saved(event.detail ?? {});
});
