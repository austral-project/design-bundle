/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import fs from "node:fs";
import path from "node:path";

/**
 * Webpack plugin writing the pictos of the design system (assets/svg/<folder>/<name>.svg, named "<folder>/<name>")
 * in a JSON file read by the stories of the Storybook (Components/Picto, Guidelines/Picto), and in svg.json.
 */
export default class GenerateJsonPictoList
{

  /**
   * constructor
   *
   * @param {string} folderPath  Absolute path of the folder of the pictos.
   * @param {string} outputFile  Absolute path of the JSON file of the stories.
   * @param {string} svgFile     Absolute path of svg.json (written once, when the plugin is created).
   * @return {void}
   */
  constructor(folderPath, outputFile, svgFile)
  {
    /** @var {string} */
    this.folderPath = folderPath;
    /** @var {string} */
    this.outputFile = outputFile;
    /** @var {string} */
    this.svgFile = svgFile;
    fs.writeFileSync(this.svgFile, JSON.stringify(this.getPictos(), null, 2));
  }

  /**
   * apply
   *
   * @param {object} compiler  The Webpack compiler.
   * @return {void}
   */
  apply(compiler)
  {
    compiler.hooks.beforeCompile.tap("GenerateJsonPictoList", () => {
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
    const pictos = this.getPictos();
    fs.writeFileSync(this.outputFile, JSON.stringify(pictos, null, 2));
    console.log(`[austral/design] ${Object.keys(pictos).length} pictos written to ${this.outputFile}`);
  }

  /**
   * getPictos
   *
   * Reads the pictos at each call, so that a picto added during a watch is listed.
   *
   * @return {object} The pictos by name, sorted: {keyname, category, entitled, file, source}.
   */
  getPictos()
  {
    const pictos = {};
    for (const category of fs.readdirSync(this.folderPath))
    {
      const categoryPath = path.join(this.folderPath, category);
      if (!fs.statSync(categoryPath).isDirectory())
      {
        continue;
      }
      for (const file of fs.readdirSync(categoryPath))
      {
        if (path.extname(file) !== ".svg")
        {
          continue;
        }
        const entitled = path.basename(file, ".svg");
        const keyname = `${category}/${entitled}`;
        pictos[keyname] = {
          keyname: keyname,
          category: category,
          entitled: entitled,
          file: file,
          source: fs.readFileSync(path.join(categoryPath, file), "utf8")
        };
      }
    }
    return Object.fromEntries(Object.entries(pictos).sort(([a], [b]) => a.localeCompare(b, "en", { numeric: true })));
  }

}
