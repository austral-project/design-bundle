/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Wysiwyg: a textarea with the editor SunEditor (data-wysiwyg), in a row typeField="wysiwyg".
import { twig } from '@sensiolabs/storybook-symfony-webpack5';
import { baseFieldArgTypes, baseFieldArgs, hidden, labelBlock } from './BaseField';

const argTypes = {
  ...baseFieldArgTypes,
  ...hidden("beforeValue", "beforeBackground", "afterValue", "afterBackground"),
};

const args = {
  ...baseFieldArgs,
  id: "wysiwyg",
  name: "wysiwyg",
  label: "Wysiwyg",
};

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" name="{{ name }}" typeField="wysiwyg" required="{{ required }}" disabled="{{ disabled }}" errorValue="{{ errorValue }}" helperValue="{{ helperValue }}">
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Textarea id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}" value="{{ value }}" data-wysiwyg="true"/>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  })
};

export const Demo = {
  tags:     ['autodocs', '!dev'],
  viewMode: 'docs',
  argTypes: argTypes,
  args:     {...args, id: "wysiwyg_demo", name: "wysiwyg_demo"},
};

export const Default = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     args,
};

export const WithHelper = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "wysiwyg_helper", name: "wysiwyg_helper", helperValue: "300 characters at most"},
};

export const Disabled = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "wysiwyg_disabled", name: "wysiwyg_disabled", disabled: true, value: "A text that can not be changed"},
};

export const WithError = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "wysiwyg_error", name: "wysiwyg_error", errorValue: "Error message"},
};

// Button "Insert a variable" (option variables of the Wysiwyg field of austral/form-bundle): inserts %key% at the cursor.
const variables = [
  { key: "site.name", label: "Name of the site", group: "Site" },
  { key: "contact.email", label: "Email of contact", group: "Contact" },
  { key: "contact.phone", label: "Phone of contact", group: "Contact" },
  { key: "dateNow.year", label: "Current year", group: null },
];

export const WithVariables = {
  tags:     ['autodocs'],
  argTypes: {...argTypes, ...hidden("wysiwygOptions", "wysiwygLabels")},
  args:     {
    ...args,
    id: "wysiwyg_variables",
    name: "wysiwyg_variables",
    helperValue: "The button % inserts a variable",
    wysiwygOptions: JSON.stringify({ variables: variables }),
    wysiwygLabels: JSON.stringify({ variables: "Insert a variable", variablesOther: "Other" }),
  },
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" name="{{ name }}" typeField="wysiwyg" required="{{ required }}" disabled="{{ disabled }}" errorValue="{{ errorValue }}" helperValue="{{ helperValue }}">
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Textarea id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}" value="{{ value }}" data-wysiwyg="true" data-wysiwyg-options="{{ wysiwygOptions }}" data-wysiwyg-labels="{{ wysiwygLabels }}"/>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  }),
};

// Button "Internal link" (option linkSelector of the Wysiwyg field of austral/form-bundle): dispatches
// "wysiwyg::link-selector" on the textarea; the component that offers the links answers with "wysiwyg::link".
export const WithLinkSelector = {
  tags:     ['autodocs'],
  argTypes: {...argTypes, ...hidden("wysiwygOptions", "wysiwygLabels")},
  args:     {
    ...args,
    id: "wysiwyg_link_selector",
    name: "wysiwyg_link_selector",
    helperValue: "The button next to the link asks for a link to choose",
    wysiwygOptions: JSON.stringify({ linkSelector: true }),
    wysiwygLabels: JSON.stringify({ linkSelector: "Internal link" }),
  },
  render: WithVariables.render,
};

// Button "Button" (option buttonLink of the Wysiwyg field of austral/form-bundle): a link becomes a button (data-button).
export const WithButtonLink = {
  tags:     ['autodocs'],
  argTypes: {...argTypes, ...hidden("wysiwygOptions", "wysiwygLabels")},
  args:     {
    ...args,
    id: "wysiwyg_button_link",
    name: "wysiwyg_button_link",
    helperValue: "The button next to the link turns a link into a button",
    value: "<p><a href=\"https://austral.dev\" data-button=\"\">Open the site</a></p>",
    wysiwygOptions: JSON.stringify({ buttonLink: true }),
    wysiwygLabels: JSON.stringify({ buttonLink: "Turn the link into a button", buttonLinkText: "Button" }),
  },
  render: WithVariables.render,
};
