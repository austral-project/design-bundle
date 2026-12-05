/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Counter: a numeric input (inputmode="numeric") with a button before ([data-number-subtract]) and after
// ([data-number-add]); input.js bounds the value with data-number-min (0 by default) and data-number-max.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';
import { baseFieldArgTypes, baseFieldArgs, hidden, labelBlock } from './BaseField';

const argTypes = {
  ...baseFieldArgTypes,
  min: {
    name: 'Min',
    description: 'Minimum value (data-number-min, 0 by default)',
    control: {type: 'number'},
    table: {type: {summary: 'number'}, defaultValue: {summary: 0}},
  },
  max: {
    name: 'Max',
    description: 'Maximum value (data-number-max), empty: no maximum',
    control: {type: 'number'},
    table: {type: {summary: 'number|null'}, defaultValue: {summary: 'null'}},
  },
  ...hidden("beforeValue", "beforeBackground", "afterValue", "afterBackground"),
};

const args = {
  ...baseFieldArgs,
  id: "counter",
  name: "counter",
  label: "Places",
  value: "1",
  min: 1,
  max: 10,
};

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" name="{{ name }}" typeField="number" required="{{ required }}" disabled="{{ disabled }}" errorValue="{{ errorValue }}" helperValue="{{ helperValue }}">
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Input type="text" id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}" value="{{ value }}" inputmode="numeric" data-number-min="{{ min }}" data-number-max="{{ max }}"/>
          </twig:block>
          <twig:block name="before">
            <twig:Austral:Button htmlTag="button" type="button" hideEntitled="{{ true }}" size="sm" theme="link" entitled="Decrease the value" data-number-subtract="">
              <twig:block name="picto"><twig:Austral:Picto name="austral-picto/minus"/></twig:block>
            </twig:Austral:Button>
          </twig:block>
          <twig:block name="after">
            <twig:Austral:Button htmlTag="button" type="button" hideEntitled="{{ true }}" size="sm" theme="link" entitled="Increase the value" data-number-add="">
              <twig:block name="picto"><twig:Austral:Picto name="austral-picto/plus"/></twig:block>
            </twig:Austral:Button>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  })
};

export const Demo = {
  tags:     ['autodocs', '!dev'],
  viewMode: 'docs',
  argTypes: argTypes,
  args:     {...args, id: "counter_demo", name: "counter_demo"},
};

export const Default = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     args,
};

export const WithoutMaximum = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "counter_no_max", name: "counter_no_max", value: "0", min: 0, max: null, helperValue: "From 0, without maximum"},
};

export const WithError = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "counter_error", name: "counter_error", errorValue: "Error message"},
};
