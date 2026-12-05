/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Checkbox: input type="checkbox" in a row (Austral:Form:Row typeField="checkbox"), its label next to it.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';
import { baseFieldArgTypes, baseFieldArgs, hidden, labelBlock } from './BaseField';

const argTypes = {
  ...baseFieldArgTypes,
  reverse: {
    name: 'Reverse',
    description: 'Label before the checkbox',
    control: {type: 'boolean'},
  },
  ...hidden("labelPosition", "beforeValue", "beforeBackground", "afterValue", "afterBackground"),
};

const args = {
  ...baseFieldArgs,
  id: "checkbox",
  name: "checkbox",
  label: "Checkbox",
  labelPosition: "default",
  reverse: false,
};

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" name="{{ name }}" typeField="checkbox" required="{{ required }}" disabled="{{ disabled }}" reverse="{{ reverse }}" errorValue="{{ errorValue }}" helperValue="{{ helperValue }}">
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Input type="checkbox" id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}" value="{{ value }}"/>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  })
};

export const Demo = {
  tags:     ['autodocs', '!dev'],
  viewMode: 'docs',
  argTypes: argTypes,
  args:     {...args, id: "checkbox_demo", name: "checkbox_demo"},
};

export const Default = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     args,
};

export const Reverse = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "checkbox_reverse", name: "checkbox_reverse", reverse: true},
};

export const Disabled = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "checkbox_disabled", name: "checkbox_disabled", disabled: true},
};

export const WithError = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "checkbox_error", name: "checkbox_error", errorValue: "Error message"},
};
