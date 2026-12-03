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
 * getScssFiles
 *
 * Returns the SCSS files of the folders, recursively, in the order of the folders.
 *
 * @param {Array<string>} folders    Absolute paths of the folders.
 * @param {Array<RegExp>} [exclude]  Paths of files to ignore.
 * @return {Array<string>} The absolute paths of the files.
 */
export function getScssFiles(folders, exclude = [])
{
  const files = [];
  const walk = (dir) => {
    for (const item of fs.readdirSync(dir).sort())
    {
      const fullPath = path.join(dir, item);
      if (fs.statSync(fullPath).isDirectory())
      {
        walk(fullPath);
      }
      else if (fullPath.endsWith(".scss") && !exclude.some((pattern) => pattern.test(fullPath)))
      {
        files.push(fullPath);
      }
    }
  };
  folders.forEach(walk);
  return files;
}

/**
 * readScss
 *
 * Returns the content of the SCSS files of the folders, concatenated.
 *
 * @param {Array<string>} folders    Absolute paths of the folders.
 * @param {Array<RegExp>} [exclude]  Paths of files to ignore.
 * @return {string} The content.
 */
export function readScss(folders, exclude = [])
{
  return getScssFiles(folders, exclude).map((file) => fs.readFileSync(file, "utf8")).join("\n");
}
