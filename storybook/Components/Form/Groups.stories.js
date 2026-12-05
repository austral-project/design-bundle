/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Groups of fields (Group of form-bundle): markup of templates/form/austral-layout.html.twig
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

const argTypes = {
  sectionTheme: {
    name: 'Section color theme',
    description: 'Change the area color',
    options: ['section-theme-primary', 'section-theme-secondary'],
    control: {type: 'select', required: true},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'section-theme-primary'}
    }
  },
  direction: {
    name: 'Direction',
    description: 'Group::direction',
    options: ['group-row', 'group-column'],
    control: {type: 'select'},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'group-row'}
    }
  },
  style: {
    name: 'Style',
    description: 'Group::style: card-content (Group::STYLE_CARD), each child on a card',
    options: ['', 'card-content'],
    control: {type: 'select'},
    table: {
      type: {summary: 'string|null'},
      defaultValue: {summary: ''}
    }
  },
  label: {
    name: 'Label',
    description: 'Title of the group',
    control: {type: 'text'},
    table: {
      type: {summary: 'string|null'}
    }
  },
};

/**
 * A field of the group: a row of the form (li.field-row), its size (col--N) in its class.
 *
 * @param {string} name
 * @param {string} label
 * @param {string} size
 * @param {string} type - text or textarea.
 * @return {string}
 */
const field = (name, label, size = "", type = "text") => `
  <twig:Austral:Form:Row tag="li" class="${size}" name="${name}" typeField="${type}">
    <twig:block name="label_external"><twig:Austral:Form:Label tag="label" entitled="${label}" for="${name}"/></twig:block>
    <twig:block name="field">
      ${type === "textarea"
        ? `<twig:Austral:Form:Fields:Textarea id="${name}" name="${name}"/>`
        : `<twig:Austral:Form:Fields:Input type="text" id="${name}" name="${name}"/>`}
    </twig:block>
  </twig:Austral:Form:Row>`;

/**
 * A group: li.groups-fields, its title and its children.
 *
 * @param {string} name
 * @param {string} classes - Direction, size and style.
 * @param {string} children
 * @param {string|null} label
 * @return {string}
 */
const group = (name, classes, children, label = null) => `
  <li id="group-${name}" class="groups-fields ${name} ${classes}">
    ${label ? `<twig:Austral:Title htmlTag="h3" theme="title-3" size="md" value="${label}" class="field-group-entitled"/>` : ""}
    <ul class="fields-rows-container">${children}</ul>
  </li>`;

const render = (content) => ({
  template: twig`
    <div class="area-container area-storybook-demo {{ sectionTheme }}">
      <ul class="fields-rows-container">${content}</ul>
    </div>`
});

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => render(group("demo", [args.direction, "auto", args.style].filter(Boolean).join(" "),
    field("demo_title", "Title") + field("demo_subtitle", "Subtitle") + field("demo_reference", "Reference", "col--3"),
    args.label
  )),
};

const args = {
  sectionTheme: "section-theme-primary",
  direction: "group-row",
  style: "",
  label: "Group",
};

export const Demo = {
  tags:     ['autodocs', '!dev'],
  viewMode: 'docs',
  argTypes: argTypes,
  args:     args,
};

export const Row = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, label: "Row"},
};

export const Column = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, direction: "group-column", label: "Column"},
};

export const Sizes = {
  tags:     ['autodocs'],
  args:     {sectionTheme: "section-theme-primary"},
  render:   () => render(group("sizes", "group-row auto",
    field("sizes_firstname", "Firstname", "col--3") + field("sizes_lastname", "Lastname", "col--3") + field("sizes_email", "Email"),
    "Sizes: col--3, col--3, auto"
  )),
};

export const Nested = {
  tags:     ['autodocs'],
  args:     {sectionTheme: "section-theme-primary"},
  render:   () => render(group("nested", "group-row auto",
    group("nested_left", "group-column col--6", field("nested_title", "Title") + field("nested_subtitle", "Subtitle"))
    + group("nested_right", "group-column auto", field("nested_description", "Description", "", "textarea")),
    "Nested: a column of fields, a textarea which takes the height"
  )),
};

export const CardContent = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, style: "card-content", label: "Card content"},
};

export const CardContentColumn = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, direction: "group-column", style: "card-content", label: "Card content column"},
};

export const CardContentSecondary = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, style: "card-content", label: "Card content", sectionTheme: "section-theme-secondary"},
};

export const CardContentColumnSecondary = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, direction: "group-column", style: "card-content", label: "Card content column", sectionTheme: "section-theme-secondary"},
};
