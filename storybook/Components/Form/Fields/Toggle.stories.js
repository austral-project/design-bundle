/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Toggle: a checkbox shown as a switch (Austral:Form:Fields:Toggle), in a row typeField="checkbox".
import { twig } from '@sensiolabs/storybook-symfony-webpack5';
import { baseFieldArgTypes, baseFieldArgs, hidden, labelBlock } from './BaseField';

const argTypes = {
  ...baseFieldArgTypes,
  reverse: {
    name: 'Reverse',
    description: 'Label before the toggle',
    control: {type: 'boolean'},
  },
  ...hidden("labelPosition", "beforeValue", "beforeBackground", "afterValue", "afterBackground"),
};

const args = {
  ...baseFieldArgs,
  id: "toggle",
  name: "toggle",
  label: "Toggle",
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
            <twig:Austral:Form:Fields:Toggle type="checkbox" id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}" value="{{ value }}"/>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  })
};

export const Demo = {
  tags:     ['autodocs', '!dev'],
  viewMode: 'docs',
  argTypes: argTypes,
  args:     {...args, id: "toggle_demo", name: "toggle_demo"},
};

export const Default = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     args,
};

export const Reverse = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "toggle_reverse", name: "toggle_reverse", reverse: true},
};

export const Disabled = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "toggle_disabled", name: "toggle_disabled", disabled: true},
};

export const WithError = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "toggle_error", name: "toggle_error", errorValue: "Error message"},
};
