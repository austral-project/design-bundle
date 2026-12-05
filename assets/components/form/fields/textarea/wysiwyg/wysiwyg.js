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
    "showblocks": "showBlocks"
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

  // Tags kept when pasting.
  static PASTE_TAGS = ["p", "ul", "ol", "li", "br", "b", "i", "u", "strong", "em", "span"];

  static initComponent() {
    super.initComponent("wysiwyg");
  }

  create(element) {
    super.create(element);
    this.initEditor();
  }

  /**
   * Loads SunEditor, then creates the editor on the textarea.
   *
   * @return {Promise<void>}
   */
  async initEditor() {
    const { SunEditor, plugins, langs, CodeMirror } = await LibLoader.suneditor();
    this.formContainer = this.element.closest("form");
    this.field = this.element.closest(".field");
    let options = {};
    try {
      options = this.element.dataset.wysiwygOptions ? JSON.parse(this.element.dataset.wysiwygOptions) : {};
    }
    catch(e) {
      options = {};
    }

    const buttonList = Wysiwyg.buttonList(options.toolbar ?? Wysiwyg.DEFAULT_TOOLBAR);
    this.editor = SunEditor.create(this.element, {
      plugins: Wysiwyg.usedPlugins(plugins, buttonList),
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
          this.element.value = $.html.get();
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
    });
  }

  /**
   * Toolbar of the field ([[group, [buttons]], ...]) => buttonList of SunEditor ([[buttons], ...]).
   */
  static buttonList(toolbar) {
    let buttonList = [];
    toolbar.forEach((group) => {
      let buttons = [];
      (Array.isArray(group) ? (group[1] ?? []) : []).forEach((name) => {
        let button = Wysiwyg.BUTTONS[name];
        if(button && !buttons.includes(button)) {
          buttons.push(button);
        }
      });
      if(buttons.length > 0) {
        buttonList.push(buttons);
      }
    });
    return buttonList.length > 0 ? buttonList : Wysiwyg.buttonList(Wysiwyg.DEFAULT_TOOLBAR);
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
      show_blocks: icons["content-left"]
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
