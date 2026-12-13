/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Tag: a neutral tag (a type, a category, a keyword), with an optional picto.
// Tag: a neutral tag (a type, a category, a keyword), with an optional picto.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';
import { PictoParser } from '../../_helper/PictoParser';

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    template: twig`
      <div class="section-container section-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Tag value="{{ value }}" size="{{ size }}" color="{{ color }}">
          ${args.picto ? '<twig:block name="picto"><twig:Austral:Picto name="'+args.picto+'"/></twig:block>' : ''}
        </twig:Austral:Tag>
      </div>
    `
  })
};

const argTypes = {
  sectionTheme: {
    name: 'Section color theme',
    description: 'Change the area color',
    options: ['section-theme-primary', 'section-theme-secondary'],
    control: {type: 'select', required: true},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'section-theme-primary'}}
  },
  value: {
    name: 'Value',
    description: 'The text (escaped)',
    control: {type: 'text'},
    table: {type: {summary: 'string'}, defaultValue: {summary: "''"}}
  },
  size: {
    name: 'Size',
    description: 'Size of the tag',
    options: ['sm', 'md', 'lg'],
    control: {type: 'radio', required: true},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'md'}}
  },
  color: {
    name: 'Color',
    description: 'Color of the tag',
    options: ['neutral', 'primary', 'secondary'],
    control: {type: 'radio', required: true},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'neutral'}}
  },
  picto: {
    name: 'Picto',
    description: 'Picto before the text (block picto)',
    options: PictoParser.getsKey("all", true),
    control: {type: 'select', required: false},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'null'}}
  },
};

const args = {
  sectionTheme: "section-theme-primary",
  value: "Title",
  size: "md",
  color: "neutral",
  picto: "austral-picto/text",
};

export const Default = {
  tags:     ['autodocs', '!dev'],
  argTypes: argTypes,
  args:     args,
};

/**
 * A grid of variants (Storybook only): a header line, then a line by variant with its name.
 *
 * @param {string[]} headers - Names of the columns.
 * @param {Array<[string, string[]]>} lines - Name of the line and its cells.
 * @return {string}
 */
const grid = (headers, lines) => `
  <div class="section-storybook-demo storybook-variants {{ sectionTheme }}" style="--storybook-variants-columns: ${headers.length}">
    <span></span>${headers.map((header) => `<span>${header}</span>`).join("")}
    ${lines.map(([name, cells]) => `<span>${name}</span>${cells.join("")}`).join("\n")}
  </div>`;

const picto = '<twig:block name="picto"><twig:Austral:Picto name="austral-picto/text"/></twig:block>';
const tag = (attributes, blocks = "") => `<twig:Austral:Tag ${attributes}>${blocks}</twig:Austral:Tag>`;

// A line by color, a column by size, with and without picto
export const Variants = {
  argTypes: {sectionTheme: argTypes.sectionTheme},
  args:     {sectionTheme: "section-theme-primary"},
  render:   () => ({
    template: twig`${grid(
      ["sm", "md", "lg", "sm + picto", "md + picto", "lg + picto"],
      ["neutral", "primary", "secondary"].map((color) => [color, [
        ...["sm", "md", "lg"].map((size) => tag(`value="Title" size="${size}" color="${color}"`)),
        ...["sm", "md", "lg"].map((size) => tag(`value="Title" size="${size}" color="${color}"`, picto)),
      ]])
    )}`
  }),
};
