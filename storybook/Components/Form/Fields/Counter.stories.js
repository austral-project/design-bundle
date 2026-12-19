/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Counter: a numeric input (inputmode="numeric" or "decimal") with a button before ([data-number-subtract]) and after
// ([data-number-add]); input.js adds / removes data-number-step (1 by default) within data-number-min and
// data-number-max (no bound without them).
import { twig } from '@sensiolabs/storybook-symfony-webpack5';
import { baseFieldArgTypes, baseFieldArgs, hidden, labelBlock } from './BaseField';

const argTypes = {
  ...baseFieldArgTypes,
  min: {
    name: 'Min',
    description: 'Minimum value (data-number-min), empty: no minimum',
    control: {type: 'number'},
    table: {type: {summary: 'number|null'}, defaultValue: {summary: 'null'}},
  },
  max: {
    name: 'Max',
    description: 'Maximum value (data-number-max), empty: no maximum',
    control: {type: 'number'},
    table: {type: {summary: 'number|null'}, defaultValue: {summary: 'null'}},
  },
  step: {
    name: 'Step',
    description: 'Value added / removed by the buttons (data-number-step), decimals allowed',
    control: {type: 'number'},
    table: {type: {summary: 'number'}, defaultValue: {summary: 1}},
  },
  inputmode: {
    name: 'Input mode',
    description: 'Keyboard of the input: numeric (integer) or decimal',
    control: {type: 'select'},
    options: ['numeric', 'decimal'],
    table: {type: {summary: 'string'}, defaultValue: {summary: 'numeric'}},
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
  step: 1,
  inputmode: "numeric",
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
            <twig:Austral:Form:Fields:Input type="text" id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}" value="{{ value }}" inputmode="{{ inputmode }}" data-number-min="{{ min }}" data-number-max="{{ max }}" data-number-step="{{ step }}"/>
          </twig:block>
          <twig:block name="before">
            <twig:Austral:Button htmlTag="button" type="button" hideEntitled="{{ true }}" size="sm" theme="link" entitled="Decrease the value" aria-controls="{{ id }}" data-number-subtract="">
              <twig:block name="picto"><twig:Austral:Picto name="austral-picto/minus"/></twig:block>
            </twig:Austral:Button>
          </twig:block>
          <twig:block name="after">
            <twig:Austral:Button htmlTag="button" type="button" hideEntitled="{{ true }}" size="sm" theme="link" entitled="Increase the value" aria-controls="{{ id }}" data-number-add="">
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

export const Decimal = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "counter_decimal", name: "counter_decimal", label: "Rating", value: "2.5", min: 0, max: 5, step: 0.5, inputmode: "decimal", helperValue: "From 0 to 5, by 0.5"},
};

export const WithError = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "counter_error", name: "counter_error", errorValue: "Error message"},
};
