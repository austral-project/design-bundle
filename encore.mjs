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
import { fileURLToPath } from "node:url";
import GenerateFontsList from "./webpackplugin/GenerateFontsList.mjs";
import GenerateJsonColors from "./webpackplugin/GenerateJsonColors.mjs";
import GenerateJsonIllustrations from "./webpackplugin/GenerateJsonIllustrations.mjs";
import GenerateJsonPictoList from "./webpackplugin/GenerateJsonPictoList.mjs";

const __dirname = path.dirname(fileURLToPath(import.meta.url));

const ASSETS = path.resolve(__dirname, "assets");

/**
 * Configures an Encore instance to build the sources of the design system.
 *
 * The bundle ships no build: the project builds the design system, through configureAustralAdmin() of
 * admin-bundle (encore.mjs) for the administration, or by calling this function for its own entries.
 *
 * @param {object} Encore  The Encore instance (import Encore from "@symfony/webpack-encore").
 * @param {object} options
 * @param {boolean} [options.debug]         Logs of the design system (default: not production).
 * @param {boolean} [options.debugContext]  Adds the call site to the logs (default: false).
 * @param {string}  [options.themePath]     Folder of the project overriding the theme (default: assets/theme of the
 *                                          working directory): a file there replaces the file of the same path in
 *                                          assets/styles/theme.
 * @param {boolean} [options.exports]       Generates the exports read by the stories of the Storybook (default:
 *                                          false): picto.json, colors.json, fonts.json and illustrations.json in
 *                                          options.exportPath.
 * @param {string}  [options.exportPath]    Folder of the exports (default: assets/export of the working directory).
 * @param {Array<{url: string, category?: string, background?: string}>} [options.illustrations]
 *                                          Illustrations of the project shown in the Storybook, after the logo of
 *                                          Austral (default: none): url is the public URL of the image, category the
 *                                          group of the illustration ("Illustrations" by default), background "dark"
 *                                          for a light image ("" by default). Written to illustrations.json.
 * @return {object} The Encore instance.
 */
export default function configureAustralDesign(Encore, options = {})
{
  const debug = options.debug ?? !Encore.isProduction();
  const debugContext = options.debugContext ?? false;
  const themePath = options.themePath ?? path.resolve(process.cwd(), "assets/theme");

  Encore
    .enableSassLoader()
    .addAliases({
      // Listed before "@austral/design": the first matching alias wins, the first existing path is used.
      "@austral/design/styles/theme": [themePath, path.join(ASSETS, "styles/theme")],
      "@austral/design": ASSETS
    })
    .configureDefinePlugin((definitions) => {
      definitions.__DEBUG__ = JSON.stringify(debug);
      definitions.__DEBUG_CONTEXT__ = JSON.stringify(debugContext);
    });

  // The pictos of the bundle (assets/svg/svg.json, not versioned) are imported by the selector of the field
  // Austral:Form:Fields:Picto: the plugin writes the file when it is created, at each build, exports or not.
  const exportPath = options.exportPath ?? path.resolve(process.cwd(), "assets/export");
  const pictoList = new GenerateJsonPictoList(path.join(ASSETS, "svg"), path.join(exportPath, "picto.json"), path.join(ASSETS, "svg/svg.json"));

  if (options.exports === true)
  {
    fs.mkdirSync(exportPath, { recursive: true });

    // Styles read for the colors and the fonts: those of the bundle, then the theme of the project (read last, its
    // values replace those of the bundle).
    const stylePaths = [path.join(ASSETS, "styles"), themePath].filter((folder) => fs.existsSync(folder));

    Encore
      .addPlugin(pictoList)
      .addPlugin(new GenerateJsonColors(stylePaths, path.join(exportPath, "colors.json")))
      .addPlugin(new GenerateFontsList(stylePaths, path.join(exportPath, "fonts.json")))
      .addPlugin(new GenerateJsonIllustrations(path.join(exportPath, "illustrations.json"), options.illustrations ?? []));
  }

  return Encore;
}

export { ASSETS as assetsPath };
