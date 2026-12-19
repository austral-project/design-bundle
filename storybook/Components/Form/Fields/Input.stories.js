/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Input: Austral:Form:Fields:Input in a row (Austral:Form:Row). The stories Password, Website, Phone, Datepicker,
// Timepicker and Colorpicker have their own markup (button, text before, hidden inputs, data-* of their script).
import { twig } from '@sensiolabs/storybook-symfony-webpack5';
import { baseFieldArgTypes, baseFieldArgs, labelBlock } from './BaseField';

const argTypes = {
  ...baseFieldArgTypes,
  type: {
    name: 'Type',
    description: 'Type of the input',
    options: ['text', 'email', 'number', 'url'],
    control: {type: 'select'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'text'}},
  },
};

const args = {
  ...baseFieldArgs,
  id: "input",
  name: "input",
  label: "Label",
  type: "text",
};

// Attributes of the row shared by the stories
const row = `name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}" errorValue="{{ errorValue }}" helperValue="{{ helperValue }}"
  beforeValue="{{ beforeValue }}" beforeBackground="{{ beforeBackground }}" afterValue="{{ afterValue }}" afterBackground="{{ afterBackground }}"`;

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" typeField="{{ type }}" ${row}>
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Input type="{{ type }}" id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}" value="{{ value }}"/>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  })
};

export const Demo = {
  tags:     ['autodocs', '!dev'],
  viewMode: 'docs',
  argTypes: argTypes,
  args:     {...args, id: "input_demo", name: "input_demo"},
};

export const Default = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     args,
};

export const Price = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "price", name: "price", label: "Price", afterValue: "€", helperValue: "Price including taxes"},
};

export const Password = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "password", name: "password", label: "Password", type: "password"},
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" typeField="password" ${row}>
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Input type="password" id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}" value="{{ value }}"/>
          </twig:block>
          <twig:block name="after">
            <twig:Austral:Button htmlTag="button" type="button" class="password-toggle" hideEntitled="{{ true }}" theme="link" entitled="Show the password" data-password-toggle="#{{ id }}">
              <twig:block name="picto">
                <twig:Austral:Picto class="show" name="austral-picto/eye"/>
                <twig:Austral:Picto class="hide" name="austral-picto/eyenot"/>
              </twig:block>
            </twig:Austral:Button>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  }),
};

export const HTTP = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "website", name: "website", label: "Website", beforeBackground: true},
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" typeField="text" ${row}>
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Input type="text" id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}" value="{{ value }}"/>
          </twig:block>
          <twig:block name="before">
            <twig:Austral:Picto name="austral-picto/globe"/>
            <span class="value">https://</span>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  }),
};

// A picto before the value: option "before" of form-bundle with the component Austral:Picto
// (['component' => 'Austral:Picto', 'parameters' => ['name' => 'austral-picto/search']])
export const PictoBefore = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "search", name: "search", label: "Search"},
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" typeField="text" ${row}>
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Input type="text" id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}" value="{{ value }}"/>
          </twig:block>
          <twig:block name="before">
            <twig:Austral:Picto name="austral-picto/search"/>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  }),
};

// A picto after the value, in a box with a background: options "after" and "after_background" of form-bundle
export const PictoAfterBackground = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "email", name: "email", label: "Email", type: "email", afterBackground: true},
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" typeField="text" ${row}>
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Input type="email" id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}" value="{{ value }}"/>
          </twig:block>
          <twig:block name="after">
            <twig:Austral:Picto name="austral-picto/mail"/>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  }),
};

// A text after the value, in a box with a background: options "after" => "€" and "after_background" of form-bundle
export const TextAfterBackground = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "amount", name: "amount", label: "Amount", type: "number", afterValue: "€", afterBackground: true},
};

// Phone: the markup of PhoneField of form-bundle with the theme of the bundle: the input "tel" (data-phone, the key
// common to the three inputs, and data-phone-default-country), its hidden inputs of the international number and of
// the country. Initial country: the saved country, else the default country, else the language of the page, else "fr".
export const PhoneInput = {
  tags:     ['autodocs'],
  argTypes: {
    ...argTypes,
    defaultCountry: {
      name: 'Default country',
      description: 'data-phone-default-country: country shown when the field has no saved country (iso2)',
      options: ['', 'fr', 'be', 'ch', 'gb', 'de', 'es', 'it'],
      control: {type: 'select'},
      table: {type: {summary: 'string'}, defaultValue: {summary: ''}},
    },
    country: {
      name: 'Saved country',
      description: 'Value of the hidden input [data-phone-country] (iso2): it wins over the default country',
      options: ['', 'fr', 'be', 'ch', 'gb', 'de', 'es', 'it'],
      control: {type: 'select'},
      table: {type: {summary: 'string'}, defaultValue: {summary: ''}},
    },
  },
  args:     {...args, id: "phone", name: "phone", label: "Phone", type: "tel", defaultCountry: "fr", country: ""},
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" typeField="phone" ${row}>
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Input type="tel" id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}" value="{{ value }}" autocomplete="tel" data-phone="{{ id }}" data-phone-default-country="{{ defaultCountry }}"/>
            <input type="hidden" id="{{ id }}Full" name="{{ name }}Full" value="" autocomplete="off" data-phone-full="{{ id }}"/>
            <input type="hidden" id="{{ id }}Country" name="{{ name }}Country" value="{{ country }}" autocomplete="off" data-phone-country="{{ id }}"/>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  }),
};

export const Datepicker = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "datepicker", name: "datepicker", label: "Date"},
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" typeField="datepicker" ${row}>
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Input type="text" id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}" value="{{ value }}" data-datepicker="" data-datepicker-options="{}" inputmode="numeric" maxlength="10"/>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  }),
};

export const Timepicker = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "timepicker", name: "timepicker", label: "Time"},
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" typeField="timepicker" ${row}>
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Input type="text" id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}" value="{{ value }}" data-timepicker="" data-timepicker-options="{}" inputmode="numeric" maxlength="5"/>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  }),
};

/**
 * Arguments of the colorpicker: the options of Pickr, in JSON in data-colorpicker-options.
 */
const colorpickerArgTypes = {
  ...argTypes,
  colorpickerOptions: {control: "text", description: "Options of Pickr in JSON (colorpicker_options of a ColorField)", table: {category: "Colorpicker"}},
};

export const Colorpicker = {
  tags:     ['autodocs'],
  argTypes: colorpickerArgTypes,
  args:     {...args, id: "color", name: "color", label: "Color", value: "#0569F5", colorpickerOptions: "{}"},
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" typeField="color-picker" ${row}>
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Input type="text" id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}" value="{{ value }}" data-colorpicker="" data-colorpicker-options="{{ colorpickerOptions }}"/>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  }),
};

export const ColorpickerComplete = {
  ...Colorpicker,
  args: {
    ...Colorpicker.args,
    id: "color_complete",
    name: "color_complete",
    label: "Color with palette, opacity and input",
    value: "#0569F5CC",
    colorpickerOptions: JSON.stringify({
      swatches:   null,
      components: {palette: true, opacity: true, hue: true, interaction: {hex: true, rgba: true, input: true, clear: true, save: true}},
    }),
  },
};

export const WithError = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "input_error", name: "input_error", errorValue: "Error message"},
};
