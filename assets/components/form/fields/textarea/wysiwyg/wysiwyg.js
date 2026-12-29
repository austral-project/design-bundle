/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { DomEventManager, LibLoader } from "@austral/design";
import abstractComponent from "@austral/design/core/abstract/abstractComponent";
import icons from "./icons";

/**
 * Editor of the textareas with data-wysiwyg (Wysiwyg field of austral/form-bundle), built on SunEditor 3.
 *
 * data-wysiwyg-options is the configuration of the field: "toolbar" (groups of [name, [buttons]]), "minHeight",
 * "icons" (button => picto class) and "tagStyles" (CSS properties allowed per tag, added to the defaults of
 * SunEditor). Their names are translated to SunEditor below. SunEditor and CodeMirror are
 * loaded by LibLoader only when a page has a wysiwyg field.
 *
 * "variables" ([{key, label, group}], option variables of the field) adds the button "variables" at the end of the
 * toolbar (or where the toolbar puts it): a dropdown of the variables, by group, which inserts %key% at the cursor.
 * Its texts come from data-wysiwyg-labels (form theme of the bundle), in English by default.
 *
 * "linkSelector" (true, option linkSelector of the field) adds the button "linkSelector" next to the link of the
 * toolbar (or where the toolbar puts it, at the end without link): it dispatches "wysiwyg::link-selector" on the
 * textarea (bubbles), for the component that offers the links to choose (e.g. the selector of the internal links of
 * austral/content-block-bundle). It answers with the event "wysiwyg::link" dispatched on the textarea ({url, label}):
 * the link is inserted at the selection of the editor, whose text becomes the text of the link, or at the cursor with
 * the label.
 *
 * "buttonLink" (URL, or true for "https://"; option buttonLink of the field) adds the button "buttonLink" after the link
 * of the toolbar (or where the toolbar puts it, at the end without link): the link of the cursor becomes a button
 * (attribute data-button) or a simple link again; without link, a button is inserted with the selected text and this URL,
 * changed as any link. The page that shows the content draws a[data-button].
 */
export default class Wysiwyg extends abstractComponent {

  // Buttons of the field => buttons of SunEditor (null: no equivalent).
  static BUTTONS = {
    "undo": "undo",
    "redo": "redo",
    "bold": "bold",
    "italic": "italic",
    "underline": "underline",
    "strikethrough": "strike",
    "superscript": "superscript",
    "subscript": "subscript",
    "clear": "removeFormat",
    "ul": "list_bulleted",
    "ol": "list_numbered",
    "paragraph": "align",
    "hr": "hr",
    "link": "link",
    // Link editor of the 3.1 admin (internal pages, emails, phones): not ported yet, the link of SunEditor is used.
    "austral-links": "link",
    "unlink": null,
    "codeview": "codeView",
    "fullscreen": "fullScreen",
    "showblocks": "showBlocks",
    "variables": "variables",
    "linkSelector": "linkSelector",
    "buttonLink": "buttonLink"
  };

  // Icons of the field => icons of SunEditor.
  static ICONS = {
    "undo": "undo",
    "redo": "redo",
    "bold": "bold",
    "italic": "italic",
    "underline": "underline",
    "strikethrough": "strike",
    "superscript": "superscript",
    "orderedlist": "list_numbered",
    "unorderedlist": "list_bulleted",
    "minus": "horizontal_line",
    "code": "code_view",
    "arrowsAlt": "expansion",
    "link": "link",
    "unlink": "unlink",
    "alignLeft": "align_left",
    "alignRight": "align_right",
    "alignCenter": "align_center",
    "alignJustify": "align_justify",
    "outdent": "outdent",
    "indent": "indent"
  };

  // Toolbar when the field gives none: all the buttons, in the groups of the default toolbar of austral/form-bundle.
  static DEFAULT_TOOLBAR = [
    ["actions", ["undo", "redo"]],
    ["style", ["bold", "italic", "underline", "clear", "strikethrough", "superscript", "subscript"]],
    ["para", ["ul", "ol", "paragraph", "hr"]],
    ["links", ["link"]],
    ["options", ["codeview", "fullscreen", "showblocks"]]
  ];

  // Icons when the field gives none: those of the default options of austral/form-bundle.
  static DEFAULT_ICONS = {
    "undo": "austral-picto-corner-rearward",
    "redo": "austral-picto-corner-forward",
    "italic": "austral-picto-italic",
    "bold": "austral-picto-bold",
    "link": "austral-picto-link",
    "unlink": "austral-picto-link-2",
    "underline": "austral-picto-underline",
    "strikethrough": "austral-picto-strike",
    "superscript": "austral-picto-superior",
    "orderedlist": "austral-picto-list-ol",
    "unorderedlist": "austral-picto-list-ul",
    "minus": "austral-picto-minus",
    "code": "austral-picto-code",
    "arrowsAlt": "austral-picto-maximize",
    "alignLeft": "austral-picto-align-left",
    "alignRight": "austral-picto-align-right",
    "alignJustify": "austral-picto-align-justify",
    "alignCenter": "austral-picto-align-center",
    "outdent": "austral-picto-indent-less",
    "indent": "austral-picto-indent-more"
  };

  // Key of a variable: the characters of VARIABLE_KEY_PATTERN of the Wysiwyg field of austral/form-bundle.
  static VARIABLE_KEY = /^[A-Za-z0-9_.-]+$/;

  // Texts of the button of the variables when the field gives none (data-wysiwyg-labels).
  static DEFAULT_LABELS = {
    "variables": "Insert a variable",
    "variablesOther": "Other",
    "linkSelector": "Internal link",
    "buttonLink": "Turn the link into a button",
    "buttonLinkText": "Button"
  };

  // Tags kept when pasting.
  static PASTE_TAGS = ["p", "ul", "ol", "li", "br", "b", "i", "u", "strong", "em", "span"];

  static initComponent() {
    super.initComponent("wysiwyg");
  }

  create(element) {
    super.create(element);
    this.initEditor();
  }

  addEventListener() {
    super.addEventListener();
    DomEventManager.addListener("wysiwyg::link", (event) => this.insertLink(event.detail ?? {}), this.element);
  }

  /**
   * Inserts a link at the selection of the editor (the selected text becomes the text of the link), or at the cursor
   * with its label (its URL without label). The URL is kept as given: the placeholder of an internal link too.
   *
   * @param {{url?: string, label?: string}} link
   * @return {void}
   */
  insertLink({ url, label }) {
    if(!this.editor || typeof url !== "string" || url === "") {
      return;
    }
    const $ = this.editor.$;
    // The selection of the editor before the focus went elsewhere (a modal of another component)
    $.focusManager.focus();
    const selected = $.selection.getRange().toString();
    const text = selected !== "" ? selected : (label || url);
    $.html.insert("<a href=\"" + Wysiwyg.escape(url) + "\">" + Wysiwyg.escape(text) + "</a>", { selectInserted: false, skipCharCount: false, skipCleaning: false });
  }

  /**
   * Loads SunEditor, then creates the editor on the textarea.
   *
   * @return {Promise<void>}
   */
  async initEditor() {
    const { SunEditor, plugins, langs, interfaces, CodeMirror } = await LibLoader.suneditor();
    this.formContainer = this.element.closest("form");
    this.field = this.element.closest(".field");
    let options = {};
    try {
      options = this.element.dataset.wysiwygOptions ? JSON.parse(this.element.dataset.wysiwygOptions) : {};
    }
    catch(e) {
      options = {};
    }

    let labels = {};
    try {
      labels = this.element.dataset.wysiwygLabels ? JSON.parse(this.element.dataset.wysiwygLabels) : {};
    }
    catch(e) {
      labels = {};
    }
    labels = { ...Wysiwyg.DEFAULT_LABELS, ...labels };

    const variables = Wysiwyg.variables(options.variables);
    const linkSelector = options.linkSelector === true;
    const buttonLink = options.buttonLink === true ? "https://" : (typeof options.buttonLink === "string" ? options.buttonLink : "");
    const buttonList = Wysiwyg.buttonList(options.toolbar ?? Wysiwyg.DEFAULT_TOOLBAR, variables.length > 0, linkSelector, buttonLink !== "");
    let editorPlugins = variables.length > 0 ? { ...plugins, variables: Wysiwyg.variablesPlugin(interfaces.PluginDropdown) } : plugins;
    if(linkSelector) {
      editorPlugins = { ...editorPlugins, linkSelector: Wysiwyg.linkSelectorPlugin(interfaces.PluginCommand, this.element, labels.linkSelector) };
    }
    if(buttonLink !== "") {
      editorPlugins = { ...editorPlugins, buttonLink: Wysiwyg.buttonLinkPlugin(interfaces.PluginCommand, buttonLink, labels) };
    }
    let editorOptions = {
      plugins: Wysiwyg.usedPlugins(editorPlugins, buttonList),
      buttonList: buttonList,
      icons: Wysiwyg.icons(options.icons ?? Wysiwyg.DEFAULT_ICONS),
      externalLibs: {
        codeMirror: { src: CodeMirror }
      },
      charCounter: true,
      finder_panel: false,
      height: "auto",
      minHeight: (options.minHeight ?? 150) + "px",
      elementWhitelist: "p|div|ul|ol|li|span|a|br|hr",
      attributeWhitelist: {
        "*": "lang|title|data-[a-z0-9-]+"
      },
      tagStyles: options.tagStyles ?? {},
      lang: langs[(document.documentElement.lang || "en").substring(0, 2)] ?? langs.en,
      events: {
        onChange: ({ $ }) => {
          this.element.value = Wysiwyg.variableLinks($.html.get(), variables, new URL(".", document.baseURI).href);
          DomEventManager.dispatch("component::form.change", { field: this, key: this.element.getAttribute("id"), change: true }, this.formContainer);
        },
        onFocus: () => {
          this.field?.classList.add("focus");
        },
        onBlur: () => {
          this.field?.classList.remove("focus");
        },
        onPaste: ({ data }) => Wysiwyg.cleanPaste(data)
      }
    };
    // Options of the plugin "variables" (only with variables: SunEditor knows this key only with the plugin)
    if(variables.length > 0) {
      editorOptions.variables = { items: variables, labels: labels };
    }
    this.editor = SunEditor.create(this.element, editorOptions);
  }

  /**
   * Toolbar of the field ([[group, [buttons]], ...]) => buttonList of SunEditor ([[buttons], ...]).
   * With variables, the button "variables" is kept where the toolbar puts it, or else added in its own group at the
   * end; without variables, it is removed. With the link selector, the button "linkSelector" is kept where the toolbar
   * puts it, or else added after the link (in its own group at the end without link); without it, it is removed. The
   * same for the button "buttonLink".
   */
  static buttonList(toolbar, withVariables = false, withLinkSelector = false, withButtonLink = false) {
    let buttonList = [];
    toolbar.forEach((group) => {
      let buttons = [];
      (Array.isArray(group) ? (group[1] ?? []) : []).forEach((name) => {
        let button = Wysiwyg.BUTTONS[name];
        if((button === "variables" && !withVariables) || (button === "linkSelector" && !withLinkSelector) || (button === "buttonLink" && !withButtonLink)) {
          return;
        }
        if(button && !buttons.includes(button)) {
          buttons.push(button);
        }
      });
      if(buttons.length > 0) {
        buttonList.push(buttons);
      }
    });
    if(buttonList.length === 0) {
      return Wysiwyg.buttonList(Wysiwyg.DEFAULT_TOOLBAR, withVariables, withLinkSelector, withButtonLink);
    }
    // The last added is the closest to the link
    [["buttonLink", withButtonLink], ["linkSelector", withLinkSelector]].forEach(([name, enabled]) => {
      if(!enabled || buttonList.flat().includes(name)) {
        return;
      }
      const links = buttonList.find((buttons) => buttons.includes("link"));
      if(links) {
        links.splice(links.indexOf("link") + 1, 0, name);
      }
      else {
        buttonList.push([name]);
      }
    });
    if(withVariables && !buttonList.flat().includes("variables")) {
      buttonList.push(["variables"]);
    }
    return buttonList;
  }

  /**
   * Variables of the field ([{key, label, group}]): only the entries whose key is valid, the label being the key
   * by default.
   *
   * @return {Array<{key: string, label: string, group: ?string}>}
   */
  static variables(variables) {
    if(!Array.isArray(variables)) {
      return [];
    }
    let result = [];
    variables.forEach((variable) => {
      const key = variable && typeof variable.key === "string" ? variable.key : "";
      if(!Wysiwyg.VARIABLE_KEY.test(key)) {
        return;
      }
      result.push({
        key: key,
        label: variable.label !== undefined && variable.label !== null && String(variable.label) !== "" ? String(variable.label) : key,
        group: variable.group !== undefined && variable.group !== null && String(variable.group) !== "" ? String(variable.group) : null
      });
    });
    return result;
  }

  /**
   * A link whose URL is a variable (href="%key%") stays as it is written: the form of the link of SunEditor gives it
   * the URL of the page as a relative URL (https://www.austral.test/admin/%key%).
   *
   * @param {string} html
   * @param {Array<{key: string}>} variables
   * @param {string} base folder of the page, absolute URL
   * @return {string}
   */
  static variableLinks(html, variables, base) {
    let result = String(html);
    variables.forEach(({ key }) => {
      result = result.replaceAll("href=\"" + base + "%" + key + "%", "href=\"%" + key + "%");
    });
    return result;
  }

  /**
   * Items of the dropdown of the variables: by group (in the order of their first variable, the variables without
   * group under "Other" at the end), each group headed by a disabled item. Texts escaped: SunEditor writes them as
   * HTML.
   *
   * @return {Array<Object>}
   */
  static variablesItems(variables, labels) {
    let groups = new Map();
    variables.forEach((variable, index) => {
      const group = variable.group ?? "";
      if(!groups.has(group)) {
        groups.set(group, []);
      }
      groups.get(group).push({ variable: variable, index: index });
    });
    if(groups.has("")) {
      const other = groups.get("");
      groups.delete("");
      groups.set("", other);
    }
    const withHeaders = groups.size > 1 || !groups.has("");
    let items = [];
    groups.forEach((entries, group) => {
      if(withHeaders) {
        const title = Wysiwyg.escape(group !== "" ? group : labels.variablesOther);
        items.push({
          command: "variables",
          title: title,
          innerHTML: title,
          className: "wysiwyg-variables-group",
          attrs: { "disabled": "disabled", "aria-disabled": "true" }
        });
      }
      entries.forEach(({ variable, index }) => {
        const label = Wysiwyg.escape(variable.label);
        items.push({
          command: "variables",
          value: String(index),
          title: label + " (%" + variable.key + "%)",
          innerHTML: label + " <code class=\"wysiwyg-variables-key\">%" + variable.key + "%</code>"
        });
      });
    });
    return items;
  }

  /**
   * Plugin "variables" of SunEditor: a dropdown of the variables of the field (option "variables" of the editor:
   * {items, labels}), which inserts %key% at the cursor.
   *
   * @param {Function} PluginDropdown base class of the dropdown plugins of SunEditor 3
   * @return {Function}
   */
  static variablesPlugin(PluginDropdown) {
    return class extends PluginDropdown {
      static key = "variables";
      static className = "";

      constructor(kernel, pluginOptions) {
        super(kernel);
        const labels = pluginOptions.labels ?? Wysiwyg.DEFAULT_LABELS;
        this.title = labels.variables;
        this.icon = "variables";
        this.items = pluginOptions.items ?? [];
        this.$.menu.initDropdownTarget(this.constructor, Wysiwyg.variablesItems(this.items, labels));
      }

      action(target) {
        const value = target.getAttribute("data-value");
        const variable = value !== null ? this.items[Number(value)] : null;
        if(variable && Wysiwyg.VARIABLE_KEY.test(variable.key)) {
          this.$.html.insert("%" + variable.key + "%", { selectInserted: false, skipCharCount: false, skipCleaning: false });
        }
        this.$.menu.dropdownOff();
      }
    };
  }

  /**
   * Plugin "linkSelector" of SunEditor: a button which asks for a link to choose, with the event
   * "wysiwyg::link-selector" dispatched on the textarea (bubbles); the link chosen comes back by "wysiwyg::link".
   *
   * @param {Function} PluginCommand base class of the command plugins of SunEditor 3
   * @param {HTMLTextAreaElement} textarea
   * @param {string} title
   * @return {Function}
   */
  static linkSelectorPlugin(PluginCommand, textarea, title) {
    return class extends PluginCommand {
      static key = "linkSelector";
      static className = "";

      constructor(kernel) {
        super(kernel);
        this.title = Wysiwyg.escape(title);
        this.icon = "link_selector";
      }

      action() {
        DomEventManager.dispatch("wysiwyg::link-selector", {}, textarea, { bubbles: true });
      }
    };
  }

  /**
   * Plugin "buttonLink" of SunEditor: the link of the cursor becomes a button (data-button), or a simple link again; a
   * button is inserted when the cursor is not in a link.
   *
   * @param {Function} PluginCommand base class of the command plugins of SunEditor 3
   * @param {string} url URL of an inserted button
   * @param {Object} labels
   * @return {Function}
   */
  static buttonLinkPlugin(PluginCommand, url, labels) {
    return class extends PluginCommand {
      static key = "buttonLink";
      static className = "";

      constructor(kernel) {
        super(kernel);
        this.title = Wysiwyg.escape(labels.buttonLink);
        this.icon = "button_link";
      }

      action() {
        const node = this.$.selection.getNode();
        const link = (node?.nodeType === Node.TEXT_NODE ? node.parentElement : node)?.closest?.("a[href]");
        if(link) {
          link.toggleAttribute("data-button");
          this.$.history.push(false);
          return;
        }
        const text = this.$.selection.getRange().toString() || labels.buttonLinkText;
        this.$.html.insert("<a href=\"" + Wysiwyg.escape(url) + "\" data-button=\"\">" + Wysiwyg.escape(text) + "</a>", { selectInserted: false, skipCharCount: false, skipCleaning: false });
      }
    };
  }

  /**
   * Text => HTML text: SunEditor writes the title and the content of the items of a dropdown as HTML.
   *
   * @return {string}
   */
  static escape(text) {
    return String(text)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  }

  // Plugins of SunEditor without their menu of styles (arrow next to the button): one list type only, as in 3.1.
  static WITHOUT_STYLE_MENU = ["list_bulleted", "list_numbered"];

  /**
   * Plugins of SunEditor used by the toolbar: SunEditor 3 creates every plugin it receives, even without a button.
   */
  static usedPlugins(plugins, buttonList) {
    let used = {};
    buttonList.flat().forEach((button) => {
      if(plugins[button]) {
        used[button] = Wysiwyg.WITHOUT_STYLE_MENU.includes(button) ? Wysiwyg.withoutStyleMenu(plugins[button]) : plugins[button];
      }
    });
    return used;
  }

  /**
   * Plugin of SunEditor without its menu of styles: SunEditor adds the arrow button (afterItem) next to the button
   * only when the plugin has one. The static key and the action of the plugin are kept.
   */
  static withoutStyleMenu(Plugin) {
    return class extends Plugin {
      constructor(kernel) {
        super(kernel);
        this.afterItem = null;
      }
    };
  }

  /**
   * Icons of the field ({button: "austral-picto-name"}) => icons of SunEditor, with the pictos of icons.js.
   * A picto missing from icons.js keeps the icon of SunEditor.
   */
  static icons(fieldIcons) {
    let result = {
      expansion: icons["maximize"],
      reduction: icons["minimize"],
      show_blocks: icons["content-left"],
      variables: icons["percent"],
      link_selector: icons["file-text"],
      button_link: icons["mouse-pointer"]
    };
    Object.entries(fieldIcons).forEach(([name, pictoClass]) => {
      let key = Wysiwyg.ICONS[name];
      let picto = String(pictoClass).replace(/^austral-picto-/, "");
      if(key && icons[picto]) {
        result[key] = icons[picto];
      }
    });
    return result;
  }

  /**
   * Keeps only the tags of PASTE_TAGS, without their attributes.
   */
  static cleanPaste(html) {
    return String(html).replace(/<(\/?)(\w*)[^>]*>?/gm, (match, slash, tag) => {
      return Wysiwyg.PASTE_TAGS.includes(tag.toLowerCase()) ? "<" + slash + tag.toLowerCase() + ">" : "";
    });
  }

}
DomEventManager.addListener("component::initialize", () => {
  Wysiwyg.initComponent();
});
