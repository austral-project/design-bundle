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
 * (Guidelines/Illustrations, Components/Picture), with a default illustration when the file does not exist or has no
 * illustration: the project fills it with [{"background": "" | "dark", "url": "..."}].
 */
export default class GenerateJsonIllustrations
{

  /**
   * constructor
   *
   * @param {string} outputFile   Absolute path of the JSON file.
   * @param {string} [defaultUrl] URL of the default illustration.
   * @return {void}
   */
  constructor(outputFile, defaultUrl = "/bundles/australdesign/images/storybook.png")
  {
    /** @var {string} */
    this.outputFile = outputFile;
    /** @var {string} */
    this.defaultUrl = defaultUrl;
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
   * @return {void}
   */
  generate()
  {
    if (this.hasIllustrations())
    {
      return;
    }
    fs.mkdirSync(path.dirname(this.outputFile), { recursive: true });
    // background: class of the block of the story ("" or "dark", assets/styles/storybook/storybook.scss)
    fs.writeFileSync(this.outputFile, JSON.stringify([{ background: "", url: this.defaultUrl }], null, 2));
    console.log(`[austral/design] default illustrations written to ${this.outputFile}`);
  }

  /**
   * hasIllustrations
   *
   * Checks that the file exists and lists at least one illustration.
   *
   * @return {boolean}
   */
  hasIllustrations()
  {
    if (!fs.existsSync(this.outputFile))
    {
      return false;
    }
    try
    {
      const illustrations = JSON.parse(fs.readFileSync(this.outputFile, "utf8"));
      return Array.isArray(illustrations) && illustrations.length > 0;
    }
    catch
    {
      return false;
    }
  }

}
