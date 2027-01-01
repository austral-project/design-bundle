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
import languages from "./languages";

/**
 * Editor of the textareas with data-code-editor (Code field of austral/form-bundle), built on CodeMirror 5: colors, line
 * numbers, indentation of 2 spaces. The textarea always has the code, sent with the form.
 *
 * data-code-editor is the language of the code (languages.js; another name: a text without colors).
 * data-code-editor-language-field is the name of the field of the same form which has the language ("language" for the
 * field next to "content"): its value replaces data-code-editor, and the colors follow its changes.
 *
 * Tab indents the code: Escape, then Tab, leaves the editor with the keyboard. The text read by the screen readers comes
 * from data-code-editor-labels (form theme of the bundle), in English by default. CodeMirror is loaded by LibLoader only
 * when a page has a code editor.
 */
export default class CodeEditor extends abstractComponent {

  // Spaces of an indentation.
  static INDENT = 2;

  // Tab indents the selected lines, or adds the spaces up to the next indentation.
  static INDENT_KEYS = {
    "Tab": (editor) => editor.execCommand(editor.somethingSelected() ? "indentMore" : "insertSoftTab"),
    "Shift-Tab": "indentLess"
  };

  // After Escape: Tab is left to the browser, which goes to the next field.
  static LEAVE_KEYS = {
    "Tab": false,
    "Shift-Tab": false
  };

  // Texts when the field gives none (data-code-editor-labels).
  static DEFAULT_LABELS = {
    "leave": "Press Escape, then Tab, to leave the editor."
  };

  static initComponent() {
    super.initComponent("code-editor");
  }

  create(element) {
    super.create(element);
    this.formContainer = this.element.closest("form");
    this.field = this.element.closest(".field");
    this.fieldRow = this.element.closest(".field-row");
    this.label = this.element.labels?.[0] ?? null;
    this.languageField = this.findLanguageField();
    this.initEditor();
  }

  /**
   * Loads CodeMirror, then creates the editor on the textarea.
   *
   * @return {Promise<void>}
   */
  async initEditor() {
    const CodeMirror = await LibLoader.codemirror();
    // The component can be destroyed while CodeMirror is loaded
    if(!this.element) {
      return;
    }
    // The browser cannot show its message on a hidden textarea and would not send the form: the server checks the value
    const required = this.element.required;
    this.element.required = false;
    this.editor = CodeMirror.fromTextArea(this.element, {
      theme: "austral",
      mode: null,
      lineNumbers: true,
      matchBrackets: true,
      autoCloseBrackets: true,
      indentUnit: CodeEditor.INDENT,
      tabSize: CodeEditor.INDENT,
      indentWithTabs: false,
      viewportMargin: Infinity,
      readOnly: this.element.disabled ? "nocursor" : this.element.readOnly,
      screenReaderLabel: this.screenReaderLabel(),
      extraKeys: CodeEditor.INDENT_KEYS
    });
    if(required) {
      this.editor.getInputField().setAttribute("aria-required", "true");
    }
    ["aria-invalid", "aria-describedby"].filter((name) => this.element.hasAttribute(name)).forEach((name) => {
      this.editor.getInputField().setAttribute(name, this.element.getAttribute(name));
    });
    this.initEditorEvents();
    await this.updateLanguage();
  }

  /**
   * Events of the editor: the textarea follows the code, the row follows the focus.
   *
   * @return {void}
   */
  initEditorEvents() {
    this.editor.on("change", () => {
      this.editor.save();
      DomEventManager.dispatch("component::form.change", { field: this, key: this.element.getAttribute("id"), change: true }, this.formContainer);
    });
    this.editor.on("focus", (editor) => {
      editor.setOption("extraKeys", CodeEditor.INDENT_KEYS);
      this.fieldRow?.classList.add("focus");
    });
    this.editor.on("blur", () => {
      this.fieldRow?.classList.remove("focus");
    });
    this.editor.on("keydown", (editor, event) => {
      // The first Escape frees Tab, without closing the modal or the panel which has the field; the next one closes it
      if(event.key === "Escape" && editor.getOption("extraKeys") !== CodeEditor.LEAVE_KEYS) {
        editor.setOption("extraKeys", CodeEditor.LEAVE_KEYS);
        event.preventDefault();
        event.stopPropagation();
      }
    });
    if(this.label) {
      DomEventManager.addListener("click", () => this.editor.focus(), this.label);
    }
    if(this.languageField) {
      this.addExternalListener("change", () => this.updateLanguage(), this.languageField);
    }
    // An editor created in a hidden element (closed block, tab, modal) is measured when it is shown
    this.resizeObserver = new ResizeObserver(() => {
      const width = this.editor.getWrapperElement().offsetWidth;
      if(width > 0 && !this.isShown) {
        this.editor.refresh();
      }
      this.isShown = width > 0;
    });
    this.resizeObserver.observe(this.editor.getWrapperElement());
  }

  /**
   * The field of the form which has the language: the name of data-code-editor-language-field at the level of the
   * textarea (form[values][1][content] => form[values][1][language]).
   *
   * @return {HTMLElement|null}
   */
  findLanguageField() {
    const name = this.element.dataset.codeEditorLanguageField;
    if(!name || !this.formContainer) {
      return null;
    }
    const isNested = /\[[^\[\]]*\]$/.test(this.element.name);
    const fieldName = isNested ? this.element.name.replace(/\[[^\[\]]*\]$/, "[" + name + "]") : name;
    return this.formContainer.querySelector("[name='" + CSS.escape(fieldName) + "']");
  }

  /**
   * Loads the mode of the language of the field, then gives it to the editor.
   *
   * @return {Promise<void>}
   */
  async updateLanguage() {
    const name = this.languageField ? this.languageField.value : this.element.dataset.codeEditor;
    this.language = name;
    const language = Object.hasOwn(languages, name) ? languages[name] : null;
    if(language) {
      await language.load();
    }
    // Another language can be chosen, or the component destroyed, while the mode is loaded
    if(this.element && this.language === name) {
      this.editor.setOption("mode", language ? language.mode : null);
    }
  }

  /**
   * Label of the editor for the screen readers: the one of the field, then how to leave the editor.
   *
   * @return {string}
   */
  screenReaderLabel() {
    let labels = {};
    try {
      labels = this.element.dataset.codeEditorLabels ? JSON.parse(this.element.dataset.codeEditorLabels) : {};
    }
    catch(e) {
      labels = {};
    }
    labels = { ...CodeEditor.DEFAULT_LABELS, ...labels };
    return [this.label?.textContent.trim(), labels.leave].filter((text) => text).join(". ");
  }

  destroy() {
    this.resizeObserver?.disconnect();
    this.editor?.toTextArea();
    super.destroy();
  }

}
DomEventManager.addListener("component::initialize", () => {
  CodeEditor.initComponent();
});
