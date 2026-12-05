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
 * Webpack plugin creating the JSON file of the illustrations read by the stories of the Storybook
 * (Guidelines/Illustrations, Components/Picture): the default illustration of the bundle first, then the illustrations
 * of the project (option illustrations of configureAustralDesign()).
 *
 * Each illustration is {"category": "...", "background": "" | "dark", "url": "..."}: category groups the illustrations in
 * the Storybook ("Illustrations" by default), background is the class of the block of the story ("dark" for a light
 * illustration, assets/styles/storybook/storybook.scss).
 */
export default class GenerateJsonIllustrations
{

  /**
   * constructor
   *
   * @param {string} outputFile                                         Absolute path of the JSON file.
   * @param {Array<{url: string, category?: string, background?: string}>} [illustrations] Illustrations of the project.
   * @param {{url: string, category?: string, background?: string}} [defaultIllustration]  Illustration of the bundle,
   *                                                                                       always first.
   * @return {void}
   */
  constructor(outputFile, illustrations = [], defaultIllustration = { category: "Logos", background: "dark", url: "/bundles/australdesign/images/storybook.png" })
  {
    /** @var {string} */
    this.outputFile = outputFile;
    /** @var {Array<{category: string, background: string, url: string}>} */
    this.illustrations = [
      this.normalize(defaultIllustration, "default"),
      ...illustrations.map((illustration, index) => this.normalize(illustration, `illustrations[${index}]`))
    ];
  }

  /**
   * apply
   *
   * @param {object} compiler  The Webpack compiler.
   * @return {void}
   */
  apply(compiler)
  {
    compiler.hooks.beforeCompile.tap("GenerateJsonIllustrations", () => {
      this.generate();
    });
  }

  /**
   * generate
   *
   * Writes the file only when its content changes: a new write at each compilation would start the watcher again.
   *
   * @return {void}
   */
  generate()
  {
    const content = JSON.stringify(this.illustrations, null, 2);
    if (fs.existsSync(this.outputFile) && fs.readFileSync(this.outputFile, "utf8") === content)
    {
      return;
    }
    fs.mkdirSync(path.dirname(this.outputFile), { recursive: true });
    fs.writeFileSync(this.outputFile, content);
    console.log(`[austral/design] ${this.illustrations.length} illustration(s) written to ${this.outputFile}`);
  }

  /**
   * normalize
   *
   * Checks an illustration and keeps only its keys category ("Illustrations" by default), background ("" by default)
   * and url.
   *
   * @param {{url: string, category?: string, background?: string}} illustration  The illustration.
   * @param {string} name                                                         Its name in the options, for the
   *                                                                              error message.
   * @return {{category: string, background: string, url: string}}
   * @throws {Error} When the url is missing, the category is not a non-empty string or the background is not "" or
   *                 "dark".
   */
  normalize(illustration, name)
  {
    const url = illustration?.url;
    if (typeof url !== "string" || url.trim() === "")
    {
      throw new Error(`[austral/design] ${name}: the key "url" is required.`);
    }
    const category = illustration.category ?? "Illustrations";
    if (typeof category !== "string" || category.trim() === "")
    {
      throw new Error(`[austral/design] ${name} (${url}): the key "category" must be a non-empty string.`);
    }
    const background = illustration.background ?? "";
    if (!["", "dark"].includes(background))
    {
      throw new Error(`[austral/design] ${name} (${url}): the key "background" must be "" or "dark", "${background}" given.`);
    }
    return { category: category, background: background, url: url };
  }

}
