/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
import { Config, DomEventManager, IconRegistry } from "@austral/design";

/**
 * Selector of the pictos, shared by the fields Austral:Form:Fields:Picto of the page (Austral:Form:Fields:PictoSelector,
 * template [data-picto-selector-template], rendered once in the page).
 *
 * At the first opening, the modal of the template is added to the body and initialised as the other components
 * (components::load), the pictos of the bundle (assets/svg/svg.json, a chunk loaded on demand) and the JSON files of
 * the option "sources" (austral_design.picto.sources) are loaded into the IconRegistry. The libraries are the
 * categories of the IconRegistry (without the option "hiddenLibraries"), austral-picto first: a button by library
 * (the current one in the current state) and a section by library, whose tiles are created when the library is shown
 * (lazy). Every part is a clone of a template rendered by Twig (the Austral:Button of a library, the Austral:Title and
 * the Austral:Tiles of a library, the tile of a picto or of an image, the Austral:Picto of the preview): only their
 * texts, their value and their picto are written here. Pictos registered later (event "icon-registry::register") are
 * added at the next opening.
 *
 * Without search, the current library is shown; the words of the search are looked for in the names and the labels of
 * every library; a library chosen empties the search. A tile writes its name in the field that opened the selector;
 * "Delete the picto" empties it. The tile of the value of that field is pressed (aria-pressed).
 */
export default class PictoSelector {

  /**
   * The selectors of the page, by id of their modal.
   *
   * @type {Object<string, PictoSelector>}
   */
  static instances = {};

  /**
   * The selector of the page: the first template [data-picto-selector-template] (a template rendered by another
   * request, e.g. a form loaded in a modal, is the same selector).
   *
   * @return {PictoSelector|null}
   */
  static get() {
    const template = document.querySelector("template[data-picto-selector-template]");
    if (!template) {
      return null;
    }
    let options = {};
    try {
      options = JSON.parse(template.getAttribute("data-picto-selector-template")) || {};
    } catch (e) {
      options = {};
    }
    options = Object.assign({modal: "picto-selector", sources: [], libraries: {}, hiddenLibraries: []}, options);
    if (!PictoSelector.instances[options.modal]) {
      PictoSelector.instances[options.modal] = new PictoSelector(template, options);
    }
    return PictoSelector.instances[options.modal];
  }

  /**
   * @param {HTMLTemplateElement} template
   * @param {object} options {modal, sources, libraries, hiddenLibraries}
   */
  constructor(template, options) {
    this.template = template;
    this.options = options;
    this.modal = null;
    this.loading = null;
    this.field = null;
    this.value = "";
    this.libraries = {};
    this.current = null;
    this.version = -1;
  }

  /**
   * Opens the selector for a field: loads it at the first opening, marks the value of the field and shows its library.
   *
   * @param {PictoField} field
   * @return {Promise<void>}
   */
  async open(field) {
    const modal = await this.load();
    if (!modal) {
      return;
    }
    this.build();
    this.field = field;
    this.value = field.getValue();
    this.modal.querySelectorAll("[data-picto-selector-clear]").forEach((clear) => {
      clear.hidden = this.value === "";
    });
    const icon = this.value !== "" ? IconRegistry.get(this.value) : null;
    const library = icon ? IconRegistry.category(icon) : null;
    this.selectLibrary(library && this.libraries[library] ? library : Object.keys(this.libraries)[0] ?? null);
    DomEventManager.dispatch("modal::" + this.options.modal + "::open");
  }

  /**
   * The modal added to the body and initialised, the pictos loaded: once.
   *
   * @return {Promise<HTMLElement|null>} The modal, null when it can not be created
   */
  load() {
    if (!this.loading) {
      this.loading = Promise.all([this.createModal(), this.loadPictos()]).then(([modal]) => {
        if (!modal) {
          // A new opening tries again
          this.loading = null;
        }
        return modal;
      });
    }
    return this.loading;
  }

  /**
   * @return {Promise<void>}
   */
  loadPictos() {
    const bundle = import("../../../../svg/svg.json")
      .then((module) => IconRegistry.registerMany(module.default ?? module))
      .catch((e) => console.error("[PictoSelector] Failed to load the pictos of the bundle:", e));
    return Promise.all([bundle, IconRegistry.loadFromJson(this.options.sources)]).then(() => undefined);
  }

  /**
   * @return {Promise<HTMLElement|null>}
   */
  createModal() {
    return new Promise((resolve) => {
      let modal = document.getElementById(this.options.modal);
      if (!modal) {
        const source = this.template.content.querySelector("[data-picto-selector]");
        if (!source) {
          resolve(null);
          return;
        }
        modal = document.importNode(source, true);
        document.body.appendChild(modal);
        DomEventManager.dispatch("components::load", {timeout: 0});
      }
      this.modal = modal;
      this.listen();
      PictoSelector.whenReady(modal, resolve);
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
    setTimeout(() => PictoSelector.whenReady(modal, resolve, tries + 1), 50);
  }

  /**
   * The choices, the libraries, "Delete the picto" and the search.
   *
   * @return {void}
   */
  listen() {
    DomEventManager.addListener("click", (event) => {
      const tile = event.target.closest("[data-picto-selector-value]");
      if (tile && this.modal.contains(tile)) {
        event.preventDefault();
        this.choose(tile.getAttribute("data-picto-selector-value"));
        return;
      }
      const library = event.target.closest("[data-picto-selector-library]");
      if (library && this.modal.contains(library)) {
        event.preventDefault();
        this.selectLibrary(library.getAttribute("data-picto-selector-library"));
        return;
      }
      const clear = event.target.closest("[data-picto-selector-clear]");
      if (clear && this.modal.contains(clear)) {
        event.preventDefault();
        this.choose("");
      }
    }, this.modal);
    const search = this.modal.querySelector("[data-picto-selector-search]");
    if (search) {
      DomEventManager.addListener("input", () => this.filter(), search);
    }
  }

  /**
   * The libraries of the IconRegistry: a button and a section by library, built again when the registry changed.
   *
   * @return {void}
   */
  build() {
    if (this.version === IconRegistry.version) {
      return;
    }
    this.version = IconRegistry.version;
    const libraries = {};
    Object.values(IconRegistry.all()).forEach((icon) => {
      const name = IconRegistry.category(icon);
      if (name === "" || this.options.hiddenLibraries.includes(name) || (!icon.source && !icon.url)) {
        return;
      }
      libraries[name] ??= {name: name, label: null, icons: []};
      libraries[name].label ??= icon.categoryEntitled || null;
      libraries[name].icons.push(icon);
    });
    const names = Object.keys(libraries).sort((a, b) => (a === "austral-picto" ? -1 : b === "austral-picto" ? 1 : 0));

    const list = this.modal.querySelector("[data-picto-selector-libraries]");
    const groups = this.modal.querySelector("[data-picto-selector-groups]");
    list.replaceChildren();
    groups.replaceChildren();
    this.libraries = {};
    names.forEach((name) => {
      const library = libraries[name];
      library.label = library.label || this.options.libraries[name] || name;
      const item = this.clone("data-picto-selector-library-template");
      library.button = item.querySelector("[data-picto-selector-library]");
      library.button.setAttribute("data-picto-selector-library", name);
      library.button.querySelector(".entitled").textContent = library.label;
      list.appendChild(item);

      library.group = this.clone("data-picto-selector-group-template").querySelector("[data-picto-selector-group]");
      library.group.setAttribute("data-picto-selector-group", name);
      library.group.querySelector("[data-picto-selector-group-title] .value").textContent = library.label;
      library.tiles = library.group.querySelector("[data-picto-selector-tiles]");
      library.built = false;
      groups.appendChild(library.group);
      this.libraries[name] = library;
    });
  }

  /**
   * The tiles of a library, created the first time it is shown.
   *
   * @param {object} library
   * @return {void}
   */
  buildTiles(library) {
    if (library.built) {
      return;
    }
    library.built = true;
    const fragment = document.createDocumentFragment();
    library.icons.forEach((icon) => {
      const tile = this.tile(icon);
      if (tile) {
        fragment.appendChild(tile);
      }
    });
    library.tiles.appendChild(fragment);
  }

  /**
   * The tile of a picto: a clone of the tile of a picto (its SVG) or of an image (its URL).
   *
   * @param {object} icon
   * @return {HTMLElement|null} The <li> of the tile
   */
  tile(icon) {
    const label = icon.entitled || icon.keyname.split("/").pop();
    const fragment = this.clone(icon.source ? "data-picto-selector-tile-template" : "data-picto-selector-tile-image-template");
    const button = fragment.querySelector("[data-picto-selector-value]");
    const tile = button ? button.closest("li") : null;
    if (!tile) {
      return null;
    }
    button.setAttribute("data-picto-selector-value", icon.keyname);
    button.setAttribute("data-picto-selector-search-value", (icon.keyname + " " + label).toLowerCase());
    button.setAttribute("aria-pressed", icon.keyname === this.value ? "true" : "false");
    button.setAttribute("title", label);
    const title = tile.querySelector(".tile-title");
    if (title) {
      title.textContent = label;
    }
    if (icon.source) {
      const picto = tile.querySelector(".picto");
      if (picto) {
        picto.innerHTML = icon.source;
      }
    }
    else {
      const image = tile.querySelector("img");
      if (image) {
        image.setAttribute("src", icon.url);
      }
    }
    return tile;
  }

  /**
   * The library chosen: its button in the current state, its pictos shown (the search is emptied).
   *
   * @param {string|null} name
   * @return {void}
   */
  selectLibrary(name) {
    Object.values(this.libraries).forEach((library) => {
      const current = library.name === name;
      library.button.classList.toggle("current", current);
      library.button.setAttribute("aria-current", current ? "true" : "false");
    });
    this.current = name;
    const search = this.modal.querySelector("[data-picto-selector-search]");
    if (search) {
      search.value = "";
    }
    this.filter();
  }

  /**
   * Without search, shows the current library; with a search, the pictos of every library that have every word of it
   * (and the libraries that have one). The tile of the value is pressed.
   *
   * @return {void}
   */
  filter() {
    const words = (this.modal.querySelector("[data-picto-selector-search]")?.value ?? "").toLowerCase().split(/\s+/).filter((word) => word !== "");
    Object.values(this.libraries).forEach((library) => {
      let visible = 0;
      if (words.length > 0) {
        const matches = library.icons.some((icon) => PictoSelector.matches(icon, words));
        if (matches) {
          this.buildTiles(library);
        }
      }
      else if (library.name === this.current) {
        this.buildTiles(library);
      }
      if (library.built && (words.length > 0 || library.name === this.current)) {
        library.tiles.querySelectorAll("[data-picto-selector-value]").forEach((button) => {
          const match = words.every((word) => button.getAttribute("data-picto-selector-search-value").includes(word));
          button.setAttribute("aria-pressed", button.getAttribute("data-picto-selector-value") === this.value ? "true" : "false");
          button.closest("li").hidden = !match;
          visible += match ? 1 : 0;
        });
      }
      library.group.hidden = visible === 0;
    });
  }

  /**
   * @param {object} icon
   * @param {string[]} words
   * @return {boolean}
   */
  static matches(icon, words) {
    const value = (icon.keyname + " " + (icon.entitled || "")).toLowerCase();
    return words.every((word) => value.includes(word));
  }

  /**
   * Writes the picto in the field that opened the selector ("" empties it) and closes the selector.
   *
   * @param {string} keyname
   * @return {void}
   */
  choose(keyname) {
    if (this.field) {
      this.field.setValue(keyname, keyname !== "" ? IconRegistry.get(keyname) : null);
    }
    DomEventManager.dispatch("modal::" + this.options.modal + "::close");
  }

  /**
   * The markup of the picto of a preview: a clone of the Austral:Picto of the template with the SVG of the picto, or
   * an image.
   *
   * @param {object|null} icon
   * @return {Node|null}
   */
  preview(icon) {
    if (!icon) {
      return null;
    }
    if (icon.source) {
      const picto = this.clone("data-picto-selector-preview-template").querySelector(".picto");
      if (picto) {
        picto.innerHTML = icon.source;
      }
      return picto;
    }
    if (icon.url) {
      const image = document.createElement("img");
      image.setAttribute("src", icon.url);
      image.setAttribute("alt", "");
      return image;
    }
    return null;
  }

  /**
   * A copy of the content of a template of the selector.
   *
   * @param {string} attribute The attribute of the template
   * @return {DocumentFragment}
   */
  clone(attribute) {
    const template = this.template.content.querySelector("template[" + attribute + "]");
    return template ? document.importNode(template.content, true) : document.createDocumentFragment();
  }

}
