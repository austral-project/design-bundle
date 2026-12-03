/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import fs from "node:fs";
import { readScss } from "./scssFiles.mjs";

/**
 * Webpack plugin writing the colors of the design system (SCSS variables whose value is a color, or refers to a
 * color variable) in a JSON file, read by the stories of the Storybook (Guidelines/Colors).
 */
export default class GenerateJsonColors
{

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
    compiler.hooks.beforeCompile.tap("GenerateJsonColors", () => {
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
    const colors = this.extractColors(readScss(this.folders));
    // Natural order: base-50 before base-100 (a plain comparison puts base-100 before base-50)
    const sorted = Object.fromEntries(Object.entries(colors).sort(([a], [b]) => a.localeCompare(b, "en", { numeric: true })));
    fs.writeFileSync(this.outputFile, JSON.stringify(sorted, null, 2));
    console.log(`[austral/design] ${Object.keys(sorted).length} colors written to ${this.outputFile}`);
  }

  /**
   * extractColors
   *
   * @param {string} scssContent
   * @return {object} The colors by name: {entitled, color, hexa, css, sass}.
   */
  extractColors(scssContent)
  {
    const variableRegex = /\$([a-zA-Z0-9-_]+):\s*([^;]+);/g;
    const colorRegex = /(#([0-9a-fA-F]{3,8})|rgba?\([^)]*\)|hsla?\([^)]*\))/;
    const rawVariables = {};
    let match;
    while ((match = variableRegex.exec(scssContent)) !== null)
    {
      rawVariables[`$${match[1]}`] = match[2].trim();
    }

    const colors = {};
    for (const [sassName, value] of Object.entries(rawVariables))
    {
      let color = null;
      if (colorRegex.test(value))
      {
        color = value;
      }
      else
      {
        const reference = value.match(/\$[a-zA-Z0-9-_]+/);
        if (reference && rawVariables[reference[0]] && colorRegex.test(rawVariables[reference[0]]))
        {
          color = rawVariables[reference[0]];
        }
      }
      if (color === null)
      {
        continue;
      }
      const name = sassName.substring(1);
      colors[name] = {
        entitled: name,
        color: color,
        hexa: this.toHexa(color),
        css: `--${name}`,
        sass: sassName
      };
    }
    return colors;
  }

  /**
   * toHexa
   *
   * Converts an rgb() / rgba() color to hexadecimal; other colors are returned unchanged.
   *
   * @param {string} color
   * @return {string}
   */
  toHexa(color)
  {
    if (!color.startsWith("rgb"))
    {
      return color;
    }
    const [r, g, b] = color.replace(/^rgba?\(/, "").split(",").map((value) => parseInt(value.trim(), 10));
    return `#${((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1).toUpperCase()}`;
  }

}
