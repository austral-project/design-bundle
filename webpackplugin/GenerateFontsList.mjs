/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import fs from "node:fs";
import { getScssFiles } from "./scssFiles.mjs";

/**
 * Webpack plugin writing the typographies of the design system in a JSON file, read by the stories of the Storybook
 * (Guidelines/Fonts).
 *
 * A typography is a class .font-* with a size (--font-size), its own or inherited by @extend. Its properties
 * (--font-family, --font-size, --font-weight, --font-line-height, --font-letter-spacing) are resolved with the SCSS
 * variables of each context: atoms/desktop.scss for "desktop", atoms/mobile.scss for "mobile", the other files for
 * both. A value var(--name) is replaced by the value of $name.
 */
export default class GenerateFontsList
{

  /**
   * Properties of a typography, in the order of the JSON file.
   *
   * @var {Array<string>}
   */
  static PROPERTIES = ["family", "size", "weight", "line-height", "letter-spacing"];

  /**
   * Files of each context: a file of the context replaces the common values.
   *
   * @var {object}
   */
  static CONTEXTS = {
    desktop: /[\\/]desktop\.scss$/,
    mobile: /[\\/]mobile\.scss$/
  };

  /**
   * constructor
   *
   * @param {Array<string>} folders     Absolute paths of the folders of styles, in order (the last value wins).
   * @param {string}        outputFile  Absolute path of the JSON file.
   * @return {void}
   */
  constructor(folders, outputFile)
  {
    /** @var {Array<string>} */
    this.folders = folders;
    /** @var {string} */
    this.outputFile = outputFile;
  }

  /**
   * apply
   *
   * @param {object} compiler  The Webpack compiler.
   * @return {void}
   */
  apply(compiler)
  {
    compiler.hooks.beforeCompile.tap("GenerateFontsList", () => {
      this.generate();
    });
  }

  /**
   * generate
   *
   * @return {void}
   */
  generate()
  {
    const files = getScssFiles(this.folders).map((file) => ({ file, content: fs.readFileSync(file, "utf8") }));
    const fonts = this.extractFonts(files);
    // Largest desktop size first
    const sorted = Object.fromEntries(Object.entries(fonts).sort(([, a], [, b]) =>
      (parseFloat(b.contexts.desktop.size) || 0) - (parseFloat(a.contexts.desktop.size) || 0)
    ));
    fs.writeFileSync(this.outputFile, JSON.stringify(sorted, null, 2));
    console.log(`[austral/design] ${Object.keys(sorted).length} fonts written to ${this.outputFile}`);
  }

  /**
   * extractFonts
   *
   * @param {Array<{file: string, content: string}>} files  The SCSS files and their content.
   * @return {object} The fonts by main class: {name, class, classMaster, contexts: {desktop: {...}, mobile: {...}}}.
   */
  extractFonts(files)
  {
    const contexts = this.extractContextVariables(files);
    const rules = this.extractRules(files.map(({ content }) => content).join("\n"));

    const fonts = {};
    for (const [keyname, rule] of Object.entries(rules))
    {
      const properties = this.getProperties(keyname, rules);
      if (properties.size === undefined)
      {
        continue;
      }
      fonts[keyname] = {
        name: `.${keyname}`,
        class: rule.classes,
        classMaster: keyname,
        contexts: Object.fromEntries(Object.entries(contexts).map(([context, variables]) => [
          context,
          Object.fromEntries(GenerateFontsList.PROPERTIES
            .filter((property) => properties[property] !== undefined)
            .map((property) => [property, this.resolve(properties[property], variables)]))
        ]))
      };
    }
    return fonts;
  }

  /**
   * extractContextVariables
   *
   * Returns the SCSS variables of each context: the variables of the common files, replaced by those of the files of
   * the context.
   *
   * @param {Array<{file: string, content: string}>} files  The SCSS files and their content.
   * @return {object} The variables (name without $ => value) by context.
   */
  extractContextVariables(files)
  {
    const isContextFile = (file) => Object.values(GenerateFontsList.CONTEXTS).some((pattern) => pattern.test(file));
    const common = this.extractVariables(files.filter(({ file }) => !isContextFile(file)));
    return Object.fromEntries(Object.entries(GenerateFontsList.CONTEXTS).map(([context, pattern]) => [
      context,
      { ...common, ...this.extractVariables(files.filter(({ file }) => pattern.test(file))) }
    ]));
  }

  /**
   * extractVariables
   *
   * @param {Array<{file: string, content: string}>} files  The SCSS files and their content.
   * @return {object} The variables: name without $ => value (the last definition wins).
   */
  extractVariables(files)
  {
    const variables = {};
    const variableRegex = /\$([a-zA-Z0-9_-]+)\s*:\s*([^;]+);/g;
    files.forEach(({ content }) => {
      let match;
      while ((match = variableRegex.exec(content)) !== null)
      {
        variables[match[1]] = match[2].replace(/\s*!default\s*$/, "").trim();
      }
    });
    return variables;
  }

  /**
   * extractRules
   *
   * Returns the rules whose selector only lists classes .font-* (e.g. ".font-1-3xl {"): their own properties and the
   * classes they extend. A class of a group of selectors has the classes of the group.
   *
   * @param {string} scssContent
   * @return {object} The rules by class (without dot): {classes, properties, extends}.
   */
  extractRules(scssContent)
  {
    const ruleRegex = /((?:\.font-[a-zA-Z0-9-]+\s*,\s*)*\.font-[a-zA-Z0-9-]+)\s*\{([^{}]*)\}/g;
    const propertyRegex = /--font-(family|size|weight|line-height|letter-spacing)\s*:\s*([^;]+);/g;
    const extendRegex = /@extend\s+\.(font-[a-zA-Z0-9-]+)/g;
    const rules = {};
    let match;
    while ((match = ruleRegex.exec(scssContent)) !== null)
    {
      const classes = match[1].split(",").map((name) => name.trim());
      const body = match[2];
      const properties = {};
      const parents = [];
      let item;
      while ((item = propertyRegex.exec(body)) !== null)
      {
        properties[item[1]] = item[2].trim();
      }
      while ((item = extendRegex.exec(body)) !== null)
      {
        parents.push(item[1]);
      }
      classes.forEach((name) => {
        const keyname = name.substring(1);
        const rule = rules[keyname] ??= { classes, properties: {}, extends: [] };
        Object.assign(rule.properties, properties);
        rule.extends.push(...parents);
      });
    }
    return rules;
  }

  /**
   * getProperties
   *
   * Returns the properties of a class: those of the classes it extends, replaced by its own.
   *
   * @param {string} keyname  Class without dot.
   * @param {object} rules    The rules by class.
   * @param {Array<string>} [path]  Classes already read (stops a loop of @extend).
   * @return {object} The properties: family, size, weight, line-height, letter-spacing.
   */
  getProperties(keyname, rules, path = [])
  {
    const rule = rules[keyname];
    if (!rule || path.includes(keyname))
    {
      return {};
    }
    const inherited = rule.extends.reduce(
      (properties, parent) => ({ ...properties, ...this.getProperties(parent, rules, [...path, keyname]) }),
      {}
    );
    return { ...inherited, ...rule.properties };
  }

  /**
   * resolve
   *
   * Replaces the references var(--name) and $name by the value of the SCSS variable $name, recursively.
   *
   * @param {string} value
   * @param {object} variables  The variables of the context.
   * @param {number} [depth]    Remaining levels of references.
   * @return {string}
   */
  resolve(value, variables, depth = 10)
  {
    const resolved = value
      .replace(/var\(--([a-zA-Z0-9_-]+)\)/g, (reference, name) => variables[name] ?? reference)
      .replace(/\$([a-zA-Z0-9_-]+)/g, (reference, name) => variables[name] ?? reference);
    return resolved !== value && depth > 0 ? this.resolve(resolved, variables, depth - 1) : resolved;
  }

}
