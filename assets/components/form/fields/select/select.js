/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
import {abstractField, DomEventManager, LibLoader} from "@austral/design";
import EntityModal from "./entity-modal.js";

export default class Select extends abstractField {

  static initComponent() {
    super.initComponent("select", () => {
    });
  }

  async waitLoadChoices() {
    let Choices = await LibLoader.choices();
    return Choices;
  }

  async create(element) {
    super.create(element);
    const Choices = await this.waitLoadChoices();

    if(this.element.dataset.selectOptions) {
      this.options = JSON.parse(element.dataset.selectOptions);
    }
    else {
      this.options = {};
    }
    // Choices loaded from a URL (initSource()): not an option of Choices.js
    this.source = this.options['source'] ?? null;
    delete this.options['source'];
    if(this.options['searchEnabled'] !== undefined && (this.options['tag'] !== undefined && this.options['tag'] === false)) {
      if(this.element.querySelectorAll("option").length < 20) {
        this.options['searchEnabled'] = false;
      }
    }
    else {
      this.options['searchEnabled'] = false;
    }
    // A multiple select shows its search above its choices: always enabled, unless the options disable it
    if(this.element.multiple) {
      this.options['searchEnabled'] = JSON.parse(this.element.dataset.selectOptions || "{}")['searchEnabled'] !== false;
    }
    // An empty option, the value "none" of a single select not required. Not for a multiple select: no value chosen is
    // its empty value, and Choices.js would take the empty option for a value chosen ("Only unique values can be added"
    // instead of the choices, the empty search being then a duplicate of it)
    if(!this.element.multiple && !this.element.querySelector("option[value='']") && (this.element.dataset.valueNull !== undefined || !this.element.hasAttribute("required")))
    {
      let option = document.createElement("option");
      option.setAttribute("value", "");
      option.innerText = this.element.getAttribute("data-select-null-label") ?? null;
      if(!this.element.querySelector("option[selected]"))
      {
        option.setAttribute("selected", "");
      }
      this.element.prepend(option);
    }

    this.valueSelectCache = this.element.innerHTML;
    // A multiple select: a button on each value to remove it (removeItemButton, given by form-bundle), by default
    if (this.element.multiple && this.options['removeItemButton'] === undefined) {
      this.options['removeItemButton'] = true;
    }
    this.options['itemSelectText'] = "";
    // Texts of Choices.js (English by default), translated by the template (data-select-labels)
    const labels = JSON.parse(this.element.dataset.selectLabels || "{}");
    if (labels.noResults && this.options['noResultsText'] === undefined) {
      this.options['noResultsText'] = labels.noResults;
    }
    if (labels.noChoices && this.options['noChoicesText'] === undefined) {
      this.options['noChoicesText'] = labels.noChoices;
    }
    this.options['allowHTML'] = true;
    this.options['resetScrollPosition'] = false;
    this.options["searchChoices"] = this.options['searchEnabled'];
    // The search keeps only the choices close to the text, wherever it is in the label (Fuse.js of Choices.js is very
    // approximate by default, threshold 0.6: "error" also found "Groups - create"; 0.2 keeps "Domain edit" for
    // "Domain - edit"); a multiple select shows all the choices found, as it shows all its choices
    this.options['fuseOptions'] = Object.assign({threshold: 0.2, ignoreLocation: true}, this.options['fuseOptions'] || {});
    if (this.element.multiple) {
      this.options['searchResultLimit'] = Math.max(this.element.options.length, 1);
    }
    this.initialValue = this.element.value;
    this.toggleElementsView(this.element.value);
    // A multiple select of an entity edited in a modal (data-entity-edit): a button "edit" on each value (EntityModal).
    // The options come from JSON (data-select-options): they never have a function callbackOnCreateTemplates
    const entityEdit = this.element.multiple && this.element.hasAttribute("data-entity-edit");
    if (entityEdit) {
      this.options['callbackOnCreateTemplates'] = EntityModal.valueTemplates(Choices);
    }
    const label = this.fieldRow.querySelector("label[for='" + CSS.escape(this.element.id) + "']");
    if (label) {
      label.id = label.id || this.element.id + "-label";
      this.options['labelId'] = label.id;
    }
    this.choices = new Choices(this.element, this.options);
    this.choicesElement = this.element.closest(".choices")
    this.initAccessibility();
    if (this.element.multiple) {
      this.initMultipleAccessibility();
    }
    if (entityEdit) {
      EntityModal.listenValues(this);
    }
    this.viewByChoice = null;
    this.addEventListenerChoice();
    this.initSource();
  }

  /**
   * Choices loaded from a URL (option "source" of data-select-options: {url, from}): when the field "from" of the same
   * form changes (the field of the same parent: the last part of the name of the select replaced by "from"), the
   * choices are those of the JSON of the URL, its "{value}" replaced by the value of the field: [{value, label}]. The
   * current value is kept when it is still a choice, the first choice is chosen otherwise.
   *
   * @return {void}
   */
  initSource() {
    if (!this.source?.url || !this.source?.from || !this.element.form) {
      return;
    }
    const name = this.element.name.replace(/\[[^\]]*\](\[\])?$/, "[" + this.source.from + "]");
    const from = this.element.form.querySelector("[name=\"" + CSS.escape(name) + "\"]");
    if (!from) {
      return;
    }
    DomEventManager.addListener("change", () => this.loadSource(from.value), from);
  }

  /**
   * Replaces the choices by those of the URL of the option "source" for a value of its field "from".
   *
   * @param {string} value
   * @return {Promise<void>}
   */
  async loadSource(value) {
    const response = await fetch(this.source.url.replace("{value}", encodeURIComponent(value)), {
      headers: {"Accept": "application/json"},
      credentials: "same-origin"
    });
    if (!response.ok) {
      return;
    }
    const choices = (await response.json()).map((choice) => ({value: String(choice.value), label: String(choice.label)}));
    const current = this.choices.getValue(true);
    const kept = choices.some((choice) => choice.value === current) ? current : (choices[0]?.value ?? "");
    this.choices.clearStore();
    this.choices.setChoices(choices.map((choice) => ({...choice, selected: choice.value === kept})), "value", "label", true);
    this.element.dispatchEvent(new Event("change", {bubbles: true}));
  }

  /**
   * Screen readers: the select is hidden, .choices takes its place. A single select is a combobox (role in the
   * templates of base/choices.js) named by the label of the field, with the attributes of the select: required, error,
   * description. Its list, and the search of a select with one, have their name and are linked (aria-controls); the
   * choice of the keyboard is aria-activedescendant, the value aria-selected. A search without result is said by a live
   * region. A multiple select: the group of its search, its choices and its values; the attributes are on its search.
   *
   * @return {void}
   */
  initAccessibility() {
    const labels = JSON.parse(this.element.dataset.selectLabels || "{}");
    const list = this.choicesElement.querySelector(".choices__list--dropdown > [role='listbox']");
    const search = this.choicesElement.querySelector(".choices__input--cloned");
    const field = this.element.multiple ? search : this.choicesElement;
    const name = this.options['labelId'] ? ["aria-labelledby", this.options['labelId']] : ["aria-label", this.element.getAttribute("aria-label") || this.element.title];
    if (name[1]) {
      [this.choicesElement, list].forEach((element) => element?.setAttribute(...name));
    }
    if (list) {
      list.id = this.element.id + "-list";
      this.choicesElement.matches("[role='combobox']") && this.choicesElement.setAttribute("aria-controls", list.id);
      search?.setAttribute("aria-controls", list.id);
    }
    if (search) {
      labels.search && search.setAttribute("aria-label", labels.search);
      // The choices of a multiple select are always shown
      this.element.multiple && search.setAttribute("aria-expanded", "true");
      this.searchStatus = document.createElement("span");
      this.searchStatus.className = "visually-hidden";
      this.searchStatus.setAttribute("role", "status");
      this.choicesElement.after(this.searchStatus);
      DomEventManager.addListener("search", (event) => {
        this.searchStatus.textContent = event.detail.resultCount ? "" : (this.options['noResultsText'] ?? "");
      }, this.element);
    }
    // Written on the select by the template and by abstractField (addEventListener()), also later (an error in AJAX)
    const attributes = ["aria-required", "aria-invalid", "aria-describedby"];
    const copy = () => attributes.forEach((attribute) => {
      const value = attribute === "aria-required" && this.element.required ? "true" : this.element.getAttribute(attribute);
      value === null ? field?.removeAttribute(attribute) : field?.setAttribute(attribute, value);
    });
    copy();
    this.attributesObserver = new MutationObserver(copy);
    this.attributesObserver.observe(this.element, {attributeFilter: [...attributes, "required"]});
  }

  /**
   * Keyboard and screen readers of a multiple select (3.1 rendering: the search and the choices on the left, the values
   * on the right). Tab: the search first (the arrows move in the choices, Enter adds one), then the buttons of the
   * values, one stop (the arrows move between them, Enter or Space removes the value), then the next field. The buttons
   * "edit" of the values of an entity edited in a modal (EntityModal) are in the same stop, before the button "remove"
   * of their value (Enter or Space opens the modal). The buttons are named with the label of their value, the list of
   * the values and the search are named (data-select-labels: remove, values, search, translated by the template). After
   * a removal, the focus goes to the button of the next value, else of the previous one, else to the search.
   *
   * @return {void}
   */
  initMultipleAccessibility() {
    const labels = JSON.parse(this.element.dataset.selectLabels || "{}");
    const inner = this.choicesElement.querySelector(".choices__inner");
    const input = inner.querySelector(".choices__input--cloned");
    const values = inner.querySelector(".choices__list--multiple");
    if (!input || !values) {
      return;
    }
    // The search before the values: first in the order of the tabulation, as it is the first panel
    inner.insertBefore(input, values);
    values.setAttribute("role", "list");
    if (labels.values) {
      values.setAttribute("aria-label", labels.values);
    }
    values.setAttribute("aria-live", "polite");
    // The list of the choices scrolls: Chrome makes it a stop of the tabulation (scroller without focusable element), the
    // arrows of the search already move in it
    const choiceList = this.choicesElement.querySelector(".choices__list--dropdown > .choices__list");
    if (choiceList) {
      choiceList.setAttribute("tabindex", "-1");
    }

    // The buttons of the values are one stop of the tabulation (roving tabindex): Tab goes to the button of the current
    // value, the arrows (up, down, left, right), Home and End move between the buttons, Tab or Shift+Tab leaves the list
    let current = 0;
    const buttonSelector = ".choices__button, [data-entity-modal-value]";
    const buttons = () => [...values.querySelectorAll(buttonSelector)];
    const nameButtons = () => {
      const list = buttons();
      current = Math.max(0, Math.min(current, list.length - 1));
      values.querySelectorAll(".choices__item").forEach((item) => {
        item.setAttribute("role", "listitem");
        const button = item.querySelector(".choices__button");
        if (button) {
          const label = (item.dataset.label || item.textContent.replace(button.textContent, "")).trim();
          button.setAttribute("aria-label", (labels.remove || "Remove %label%").replace("%label%", label));
          button.setAttribute("title", button.getAttribute("aria-label"));
        }
      });
      list.forEach((button, i) => button.setAttribute("tabindex", i === current ? "0" : "-1"));
    };
    nameButtons();
    // Choices.js renders again the values on each change (add, remove, highlight): the buttons are named again
    new MutationObserver(nameButtons).observe(values, {childList: true});
    const focusButton = (index) => {
      const list = buttons();
      if (!list.length) {
        input.focus();
        return;
      }
      current = Math.max(0, Math.min(index, list.length - 1));
      list.forEach((button, i) => button.setAttribute("tabindex", i === current ? "0" : "-1"));
      list[current].focus();
    };
    DomEventManager.addListener("focusin", (event) => {
      const index = buttons().indexOf(event.target);
      if (index !== -1 && index !== current) {
        focusButton(index);
      }
    }, values);

    // Keyboard on the button of a value, listened in capture on the parent of .choices, before Choices.js (its keydown,
    // in capture on .choices, would also add the choice highlighted in the list with Enter, and renders again the values,
    // the button then out of the page):
    // - Enter or Space: the value removed as by a click (mousedown of Choices.js, the change event included), then the
    //   focus on the button of the next value, else of the previous one, else on the search
    // - the arrows, Home and End: the focus on another button
    // A button "edit" (EntityModal): the arrows only, Enter or Space is its click
    DomEventManager.addListener("keydown", (event) => {
      const button = event.target.closest?.(buttonSelector);
      if (!button || !values.contains(button)) {
        return;
      }
      const index = buttons().indexOf(button);
      const moves = {ArrowDown: index + 1, ArrowRight: index + 1, ArrowUp: index - 1, ArrowLeft: index - 1, Home: 0, End: buttons().length - 1};
      if (event.key in moves) {
        event.preventDefault();
        event.stopPropagation();
        focusButton(moves[event.key]);
        return;
      }
      if ((event.key !== "Enter" && event.key !== " ") || !button.matches(".choices__button")) {
        return;
      }
      event.preventDefault();
      event.stopPropagation();
      button.dispatchEvent(new MouseEvent("mousedown", {bubbles: true, cancelable: true}));
      setTimeout(() => {
        focusButton(Math.min(index, buttons().length - 1));
      });
    }, this.choicesElement.parentElement, true);
  }

  choiceBuild() {
    this.choices = new Choices(this.element, this.options);
  }

  addEventListenerChoice() {
    super.addEventListener();

    // focusin / focusout: the focus is on .choices (single select) or on its input of search (multiple select); a
    // move of the focus inside .choices (input, button of a value) does not leave the field
    DomEventManager.addListener('focusin', () => {
      if(!this.element.disabled)
      {
        this.active();
        // A multiple select: the focus stays where it goes (the search or the button of a value), showDropdown() would
        // move it to the search
        this.choices.showDropdown(this.element.multiple);
      }
    }, this.choicesElement);

    DomEventManager.addListener('focusout', (event) => {
      if(!this.choicesElement.contains(event.relatedTarget)) {
        this.inactive();
      }
    }, this.choicesElement);

    let label = this.fieldRow.querySelector("label[for='"+this.element.getAttribute("id")+"']");
    if(label)
    {
      DomEventManager.addListener("click", ()=>{
        if(!this.element.disabled) {
          this.active();
          // The focus on the field, as the label of a native select: the keyboard goes on from it
          this.element.multiple || this.choicesElement.focus({preventScroll: true});
          this.choices.showDropdown();
          DomEventManager.dispatch("click", {}, this.element);
        }
      }, label);
    }

    DomEventManager.addListener("choice", (event) => {
      if(event.detail !== undefined && event.detail.choice.disabled !== true) {
        if(this.viewByChoice) {
          this.viewByChoice.changeValue(event.detail.choice.value);
        }
        // A single select: the value chosen, the dropdown closed. A multiple select: Choices.js adds the value itself, and
        // its list of choices stays open with the focus (hideDropdown() takes the focus out of the field)
        if(!this.element.multiple) {
          this.choices.setChoiceByValue(event.detail.choice.value);
          this.choices.hideDropdown();
          // The value is chosen before Choices.js, which then no longer dispatches the change of the select: the native
          // change of a choice (option "source" of the selects that depend on it, the forms…)
          if(event.detail.choice.value !== this.initialValue) {
            this.element.dispatchEvent(new Event("change", {bubbles: true}));
          }
        }
        let fieldContent = this.element.closest(".animate");
        if(fieldContent) {
          if(event.detail.choice.value) {
            fieldContent.classList.add('active');
          } else {
            fieldContent.classList.remove('active');
          }
        }
        DomEventManager.dispatch("component::form.change", { field: this, key: this.element.getAttribute("id"), value: event.detail.choice.value, change: event.detail.choice.value !== this.initialValue }, this.formContainer);
        DomEventManager.dispatch("select::auto-send", {}, this.element);
        this.initialValue = event.detail.choice.value;
        this.toggleElementsView(event.detail.choice.value);
      }
      this.toggleFields(!this.initialValue);
    }, this.element);


    DomEventManager.addListener("select:choice", (event) => {
      console.log(event);
      if(event.detail.value !== undefined)
      {
        this.choices.setChoiceByValue(event.detail.value);
      }
    }, this.element);

    if(this.element.dataset.autoSend)
    {
    }

  }

  toggleFields(enabled = true)
  {

  }

}
DomEventManager.addListener("component::initialize", () => {
  Select.initComponent();
});
