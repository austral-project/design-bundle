/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Choice list: checkboxes or radios one under the other (Austral:Form:Fields:ChoiceList), in a row
// typeField="choice-list". choices: {value, name, id, label, disabled, checked}, see choices() in BaseField.js.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';
import { baseFieldArgTypes, baseFieldArgs, choices, hidden, labelBlock } from './BaseField';

const labels = ["Value 1", "Value 2", "Value 3"];

const argTypes = {
  ...baseFieldArgTypes,
  type: {
    name: 'Type',
    description: 'Type of the inputs',
    options: ['checkbox', 'radio'],
    control: {type: 'select'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'checkbox'}},
  },
  ...hidden("choices", "labelPosition", "value", "disabled", "beforeValue", "beforeBackground", "afterValue", "afterBackground"),
};

const args = {
  ...baseFieldArgs,
  id: "choice_list_checkbox",
  name: "choice_list_checkbox",
  label: "Choice list",
  type: "checkbox",
  choices: choices("choice_list_checkbox", labels, {checked: ["value1"]}),
};

const argsRadio = {
  ...args,
  id: "choice_list_radio",
  name: "choice_list_radio",
  type: "radio",
  choices: choices("choice_list_radio", labels, {radio: true, checked: ["value1"]}),
};

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" name="{{ name }}" typeField="choice-list" required="{{ required }}" errorValue="{{ errorValue }}" helperValue="{{ helperValue }}">
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:ChoiceList choices="{{ choices }}" id="{{ id }}" name="{{ name }}" type="{{ type }}"/>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  })
};

export const Demo = {
  tags:     ['autodocs', '!dev'],
  viewMode: 'docs',
  argTypes: argTypes,
  args:     {...args, id: "choice_list_demo", name: "choice_list_demo", choices: choices("choice_list_demo", labels)},
};

export const Default = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     args,
};

export const ChoiceListCheckboxWithDisabled = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "choice_list_checkbox_disabled", name: "choice_list_checkbox_disabled", choices: choices("choice_list_checkbox_disabled", labels, {disabled: ["value2"]})},
};

export const ChoiceListCheckboxWithError = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "choice_list_checkbox_error", name: "choice_list_checkbox_error", errorValue: "Error message", choices: choices("choice_list_checkbox_error", labels)},
};

export const ChoiceListRadio = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     argsRadio,
};

export const ChoiceListRadioWithDisabled = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...argsRadio, id: "choice_list_radio_disabled", name: "choice_list_radio_disabled", choices: choices("choice_list_radio_disabled", labels, {radio: true, disabled: ["value2"]})},
};

export const ChoiceListRadioWithError = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...argsRadio, id: "choice_list_radio_error", name: "choice_list_radio_error", errorValue: "Error message", choices: choices("choice_list_radio_error", labels, {radio: true})},
};
