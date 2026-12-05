/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Switcher: radios shown side by side as a segmented control (Austral:Form:Fields:Switcher), in a row
// typeField="switcher". Themes solid, soft, underline; sizes full (the width of the row) or compact.
// The colors of a choice: data-choice-options (backgroundHighlight, colorHover, colorChecked), see switcher.js.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';
import { baseFieldArgTypes, baseFieldArgs, choices, hidden, labelBlock } from './BaseField';

const labels = ["Value 1", "Value 2", "Value 3"];

const argTypes = {
  ...baseFieldArgTypes,
  theme: {
    name: 'Theme',
    description: 'Theme of the switcher',
    options: ['solid', 'soft', 'underline'],
    control: {type: 'select'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'solid'}},
  },
  size: {
    name: 'Size',
    description: 'full: the width of the row; compact: the width of the choices',
    options: ['full', 'compact'],
    control: {type: 'select'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'full'}},
  },
  ...hidden("choices", "labelPosition", "value", "disabled", "required", "beforeValue", "beforeBackground", "afterValue", "afterBackground"),
};

const args = {
  ...baseFieldArgs,
  id: "switcher",
  name: "switcher",
  label: "Switcher",
  theme: "solid",
  size: "full",
  choices: choices("switcher", labels, {radio: true, checked: ["value1"]}),
};

/**
 * Args of a story: its id, name and choices from its key.
 *
 * @param {string} key
 * @param {Object} values - Other args.
 * @param {Object} options - Options of choices().
 * @return {Object}
 */
const story = (key, values = {}, options = {}) => ({
  ...args,
  id: `switcher_${key}`,
  name: `switcher_${key}`,
  choices: choices(`switcher_${key}`, labels, {radio: true, checked: ["value1"], ...options}),
  ...values,
});

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" name="{{ name }}" typeField="switcher" errorValue="{{ errorValue }}" helperValue="{{ helperValue }}">
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Switcher choices="{{ choices }}" id="{{ id }}" name="{{ name }}" theme="{{ theme }}" size="{{ size }}"/>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  })
};

export const Demo = {
  tags:     ['autodocs', '!dev'],
  viewMode: 'docs',
  argTypes: argTypes,
  args:     story("demo"),
};

export const ThemeSolid = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     story("solid"),
};

export const ThemeSoft = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     story("soft", {theme: "soft"}),
};

export const ThemeUnderline = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     story("underline", {theme: "underline"}),
};

export const Compact = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     story("compact", {size: "compact"}),
};

export const WithDisabled = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     story("disabled", {}, {disabled: ["value2"]}),
};

export const WithColors = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     story("colors", {label: "Status"}, {datas: {
    value1: {"data-choice-options": {backgroundHighlight: "var(--color-3-100)", colorHover: "var(--color-3-900)", colorChecked: "var(--color-3-900)"}},
    value2: {"data-choice-options": {backgroundHighlight: "var(--color-5-100)", colorHover: "var(--color-5-900)", colorChecked: "var(--color-5-900)"}},
  }}),
};

export const WithError = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     story("error", {errorValue: "Error message"}),
};
