/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Textarea: Austral:Form:Fields:Textarea in a row typeField="textarea".
import { twig } from '@sensiolabs/storybook-symfony-webpack5';
import { baseFieldArgTypes, baseFieldArgs, hidden, labelBlock } from './BaseField';

const argTypes = {
  ...baseFieldArgTypes,
  ...hidden("beforeValue", "beforeBackground", "afterValue", "afterBackground"),
};

const args = {
  ...baseFieldArgs,
  id: "textarea",
  name: "textarea",
  label: "Textarea",
};

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" name="{{ name }}" typeField="textarea" required="{{ required }}" disabled="{{ disabled }}" errorValue="{{ errorValue }}" helperValue="{{ helperValue }}">
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Textarea id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}" value="{{ value }}"/>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  })
};

export const Demo = {
  tags:     ['autodocs', '!dev'],
  viewMode: 'docs',
  argTypes: argTypes,
  args:     {...args, id: "textarea_demo", name: "textarea_demo"},
};

export const Default = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     args,
};

export const WithHelper = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "textarea_helper", name: "textarea_helper", helperValue: "300 characters at most"},
};

export const Disabled = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "textarea_disabled", name: "textarea_disabled", disabled: true, value: "A text that can not be changed"},
};

export const WithError = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "textarea_error", name: "textarea_error", errorValue: "Error message"},
};
