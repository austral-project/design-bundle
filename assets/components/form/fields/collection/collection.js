/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
import { abstractField, DomEventManager, Debug, utils } from "@austral/design";
import {v4 as uuidv4} from "uuid";

/**
 * Collection (Austral:Form:Fields:Collection): its entries, added from a template by its buttons [data-collection-add]
 * and deleted by their buttons [data-delete] (the buttons of an entry, not those of the collections inside it).
 * Options (data-collection): keyname, templates, keyPrefix (the key of a new entry: the prefix followed by 16
 * lowercase letters and digits, a UUID without it), max (the most entries, 0: no limit; the buttons "add" are disabled
 * at the limit). The placeholder of the key in a template is data-replace-id of the container ("__name__" by default).
 * After an entry is added or deleted, "component::collection.change" (detail: action "add" or "delete", entry) is
 * dispatched on the collection, up to its ancestors (bubbles).
 */
export default class Collection extends abstractField {

  static initComponent() {
    super.initComponent("collection", () => {
    });
  }

  create(element) {
    super.create(element);

    this.collectionParameters = Object.assign({
      templates: {},
      keyname: null,
      keyPrefix: null,
      max: 0
    }, JSON.parse(this.element.getAttribute("data-collection")));



    this.container = this.element.querySelector("*[data-collection-container='"+this.collectionParameters.keyname+"']");
    this.buttons = this.element.querySelectorAll("*[data-collection-add='"+this.collectionParameters.keyname+"']");


    for (const child of this.container.children) {
      this.listenerEmbed(child);
    }
    this.checkMax();

    this.buttons.forEach((button)=>{
      DomEventManager.addListener("click", () => {
        this.elementAdd(button.getAttribute("data-collection-add"));
      }, button);
    });

    DomEventManager.addListener("collection::remove-by-input", (event) => {
      event.detail.element.remove();
    }, this.element);
  }

  checkButtonHide()
  {
    this.buttons.forEach((button)=>{
      if(button.parentElement.classList.contains("toggle-view"))
      {
        if(this.container.children.length > 0)
        {
          button.parentElement.classList.remove("hide");
        }
        else
        {
          button.parentElement.classList.add("hide");
        }
      }
    });

  }

  /**
   * The buttons "add" are disabled when the collection has its maximum of entries.
   *
   * @return {void}
   */
  checkMax()
  {
    const full = this.isFull();
    this.buttons.forEach((button) => {
      button.disabled = full;
    });
  }

  /**
   * @return {boolean} The collection has its maximum of entries (option max, 0: no limit).
   */
  isFull()
  {
    const max = parseInt(this.collectionParameters.max ?? 0, 10);
    return max > 0 && this.container.children.length >= max;
  }

  /**
   * The key of a new entry: the option keyPrefix followed by 16 lowercase letters and digits, a UUID without it.
   *
   * @return {string}
   */
  newKey()
  {
    if (!this.collectionParameters.keyPrefix) {
      return uuidv4();
    }
    const values = new Uint32Array(4);
    window.crypto.getRandomValues(values);
    return this.collectionParameters.keyPrefix + Array.from(values).map((value) => value.toString(36).padStart(7, "0")).join("").slice(0, 16);
  }

  /**
   * Adds an entry from the template of its name (nothing when the collection is full).
   *
   * @param {string|null} templateName
   * @return {Element|null} The entry added.
   */
  elementAdd(templateName = null) {

    if(templateName &&this.collectionParameters.templates[templateName] !== undefined && !this.isFull()) {
      const objectId  = this.newKey();
      const placeholder = this.container.getAttribute("data-replace-id") || "__name__";
      let template     = this.collectionParameters.templates[templateName].split(placeholder).join(objectId);

      let regex = new RegExp("__FIELD_KEYNAME__", 'g');
      template = template.replace(regex, "other-"+utils.string.generateRandomString(4));

      const parsed = new DOMParser().parseFromString(template, "text/html");
      parsed.querySelector("*[data-embed-id]").setAttribute("data-embed-id", objectId);

      this.container.append(parsed.body.firstChild);
      this.checkButtonHide();

      let embed = this.container.querySelector("*[data-embed-id='"+objectId+"']");
      if(embed)
      {
        this.listenerEmbed(embed);
      }
      this.checkMax();
      DomEventManager.dispatch("component::collection.change", {action: "add", entry: embed}, this.element, {bubbles: true});
      DomEventManager.dispatch("components::load");
      return embed;
    }
    return null;
  }

  /**
   * Removes the entry when one of its [data-delete] buttons is clicked (the former admin component "delete" of 3.1).
   * "component::delete" is dispatched on the container of the entries before the removal.
   *
   * @param {Element} embed - The entry of the collection.
   * @return {void}
   */
  listenerEmbed(embed)
  {
    // Its own buttons: not those of the entries of a collection inside it
    let deleteButtons = Array.from(embed.querySelectorAll("*[data-delete]")).filter((button) => button.closest("[data-embed-id]") === embed);
    deleteButtons.forEach((button)=>{
      DomEventManager.addListener("click", (event) => {
        event.preventDefault();
        DomEventManager.dispatch("component::delete", {element: button, embed: embed}, embed.parentNode);
        embed.remove();
        this.checkButtonHide();
        this.checkMax();
        DomEventManager.dispatch("component::collection.change", {action: "delete", entry: embed}, this.element, {bubbles: true});
      }, button);
    });
  }

}
DomEventManager.addListener("component::initialize", () => {
  Collection.initComponent();
});
