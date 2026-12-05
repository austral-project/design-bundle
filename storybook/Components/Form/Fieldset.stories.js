/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Fieldset of a form (Fieldset of form-bundle): component Austral:Form:Fieldset, used by austral-layout.html.twig
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

const argTypes = {
  label: {
    name: 'Label',
    description: 'Title of the fieldset (translated); empty: no title',
    control: {type: 'text'},
    table: {
      type: {summary: 'string|null'}
    }
  },
  theme: {
    name: 'Theme',
    description: 'Theme of the section of the fieldset (Fieldset::setTheme())',
    options: ['secondary', 'primary'],
    control: {type: 'select'},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'secondary'}
    }
  },
  collapse: {
    name: 'Collapse',
    description: 'Folded by its title (closed by default), only with a title',
    control: {type: 'boolean'},
    table: {
      type: {summary: 'boolean'},
      defaultValue: {summary: false}
    }
  },
  open: {
    name: 'Open',
    description: 'The collapsible fieldset is open',
    control: {type: 'boolean'},
    table: {
      type: {summary: 'boolean'},
      defaultValue: {summary: false}
    }
  },
};

/**
 * A text field of the fieldset: a row of the form (li.field-row).
 *
 * @param {string} name
 * @param {string} label
 * @param {string} size - col--N in a row of a group.
 * @return {string}
 */
const field = (name, label, size = "") => `
  <twig:Austral:Form:Row tag="li" class="${size}" name="${name}" typeField="text">
    <twig:block name="label_external"><twig:Austral:Form:Label tag="label" entitled="${label}" for="${name}"/></twig:block>
    <twig:block name="field"><twig:Austral:Form:Fields:Input type="text" id="${name}" name="${name}"/></twig:block>
  </twig:Austral:Form:Row>`;

/**
 * A fieldset with its fields.
 *
 * @param {string} name
 * @param {string} content
 * @return {string}
 */
const fieldset = (name, content) => `
  <twig:Austral:Form:Fieldset id="form-fieldset-${name}" name="${name}" label="{{ label }}" theme="{{ theme }}" collapse="{{ collapse }}" open="{{ open }}">
    <twig:block name="content">${content}</twig:block>
  </twig:Austral:Form:Fieldset>`;

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo">
        <div class="fieldsets-container">
          ${fieldset("demo", field("demo_title", "Title") + field("demo_subtitle", "Subtitle"))}
        </div>
      </div>`
  }),
};

const args = {
  label: "Fieldset",
  theme: "secondary",
  collapse: false,
  open: false,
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
  args:     {...args, label: "Main"},
};

export const Primary = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, label: "Primary", theme: "primary"},
};

export const WithoutTitle = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, label: ""},
};

export const Collapse = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, label: "Collapsible (closed)", collapse: true},
};

export const CollapseOpen = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, label: "Collapsible (open)", collapse: true, open: true},
};

export const WithGroup = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, label: "With a group"},
  render:   () => ({
    template: twig`
      <div class="area-container area-storybook-demo">
        <div class="fieldsets-container">
          ${fieldset("group", field("group_title", "Title") + `
            <li id="group-identity" class="groups-fields identity group-row auto">
              <ul class="fields-rows-container">${field("group_firstname", "Firstname", "col--4") + field("group_lastname", "Lastname")}</ul>
            </li>`)}
        </div>
      </div>`
  }),
};

export const Several = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, label: "First"},
  render:   () => ({
    template: twig`
      <div class="area-container area-storybook-demo">
        <div class="fieldsets-container">
          ${fieldset("first", field("first_title", "Title"))}
          <twig:Austral:Form:Fieldset id="form-fieldset-second" name="second" label="Second (primary, collapse)" theme="primary" collapse="{{ true }}">
            <twig:block name="content">${field("second_title", "Title")}</twig:block>
          </twig:Austral:Form:Fieldset>
        </div>
      </div>`
  }),
};
