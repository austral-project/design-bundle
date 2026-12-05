/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Title: Austral:Title, its tag (h1 to h6, span), its size (default: from the tag), a text before / after and a text
// under it.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

const argTypes = {
  sectionTheme: {
    name: 'Section color theme',
    description: 'Theme of the section around the title',
    options: ['section-theme-primary', 'section-theme-secondary'],
    control: {type: 'select'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'section-theme-primary'}},
  },
  htmlTag: {
    name: 'Tag',
    description: 'Tag of the title',
    options: ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'span'],
    control: {type: 'select'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'span'}},
  },
  size: {
    name: 'Size',
    description: 'default: the size of the tag (h1: lg, h2: md... span: the default values)',
    options: ['default', 'xl', 'lg', 'md', 'sm', 'xs', '2xs', '3xs'],
    control: {type: 'select'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'default'}},
  },
  value: {name: 'Value', description: 'Title', control: {type: 'text'}},
  before: {name: 'Before', description: 'Text before the title (sup title)', control: {type: 'text'}},
  after: {name: 'After', description: 'Text after the title (sub title)', control: {type: 'text'}},
  text: {name: 'Text', description: 'Text under the title', control: {type: 'text'}},
  center: {name: 'Center', description: 'Centered', control: {type: 'boolean'}},
};

const args = {
  sectionTheme: "section-theme-primary",
  htmlTag: "h2",
  size: "default",
  value: "This is a title",
  before: "",
  after: "",
  text: "",
  center: false,
};

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Title htmlTag="{{ htmlTag }}" size="{{ size }}" value="{{ value }}" center="{{ center }}" text="{{ text }}">
          ${args.before ? `<twig:block name="before">${args.before}</twig:block>` : ''}
          ${args.after ? `<twig:block name="after">${args.after}</twig:block>` : ''}
        </twig:Austral:Title>
      </div>`
  })
};

export const Demo = {
  tags:     ['autodocs', '!dev'],
  viewMode: 'docs',
  argTypes: argTypes,
  args:     args,
};

export const Default = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     args,
};

export const WithBefore = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, value: "Title", before: "Sup title"},
};

export const WithAfter = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, value: "Title", after: "Sub title"},
};

export const WithText = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, value: "Title", text: "A text under the title, to introduce the content of the section."},
};

export const Center = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, value: "Title", before: "Sup title", text: "A text under the title.", center: true},
};

// The tags with their default size, then the sizes on a h2
const tags = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'span'];
const sizes = ['xl', 'lg', 'md', 'sm', 'xs', '2xs', '3xs'];

export const Tags = {
  tags:     ['autodocs'],
  args:     {sectionTheme: "section-theme-primary"},
  render:   () => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        ${tags.map((tag) => `<twig:Austral:Title htmlTag="${tag}" value="Title ${tag}"/>`).join("\n")}
      </div>`
  }),
};

export const Sizes = {
  tags:     ['autodocs'],
  args:     {sectionTheme: "section-theme-primary"},
  render:   () => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        ${sizes.map((size) => `<twig:Austral:Title htmlTag="h2" size="${size}" value="Title ${size}"/>`).join("\n")}
      </div>`
  }),
};
