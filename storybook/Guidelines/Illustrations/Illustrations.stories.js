/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { twig } from '@sensiolabs/storybook-symfony-webpack5';
import {IllustrationParser} from "../../_helper/IllustrationParser";
// Guidelines / Illustrations: the illustrations of assets/export/illustrations.json, a title and a grid per category.
export default {
  render: (args) => ({
    tags: ['autodocs'],
    template: twig`
      <div class="storybook-categories">
      ${IllustrationParser.categories().map(category =>
        `<section class="storybook-category">
          <h3 class="storybook-category-title">${category}</h3>
          <ul class="storybook-card-container">
          ${args.illustrations.filter(illustration => illustration.category === category).map(illustration =>
            `<li class="storybook-card-content">
                <div class="picture-content ${illustration.background}"><img src="${illustration.url}" alt="" loading="lazy"></div>
                <a class="link" target="_blank" href="${illustration.url}">Download</a>
              </li>`
            ).join('')}
          </ul>
        </section>`
      ).join('')}
      </div>
    `
  })
};

const argTypes = {
  size: {
    name: 'size',
    description: 'Size picto',
    options: [""],
    control: {
      type: 'select',
      required: true,
    },
    table: {
      type: {summary: 'string'}
    }
  },
};
export const Default = {
  viewMode: 'docs',
  tags:     ['autodocs', '!dev'],
  argTypes: argTypes,
  args: {
    illustrations: IllustrationParser.getsAll()
  }
};
