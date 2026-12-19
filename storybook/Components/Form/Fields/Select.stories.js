/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Select: Austral:Form:Fields:Select (a select enhanced by Choices.js, select.js) in a row typeField="choice".
// choices: {value, entitled, disabled}, or {entitled, children: [choices]} for a group of options.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';
import { baseFieldArgTypes, baseFieldArgs, hidden, labelBlock } from './BaseField';

const choices = [
  {value: "value-1", entitled: "Value 1", disabled: false},
  {value: "value-2", entitled: "Value 2", disabled: false},
  {value: "value-3", entitled: "Value 3 (disabled)", disabled: true},
  {value: "value-4", entitled: "Value 4", disabled: false},
];

const groups = [
  {entitled: "Europe", children: [
    {value: "fr", entitled: "France"},
    {value: "it", entitled: "Italy"},
  ]},
  {entitled: "America", children: [
    {value: "ca", entitled: "Canada"},
    {value: "us", entitled: "United States"},
  ]},
];

const argTypes = {
  ...baseFieldArgTypes,
  multiple: {
    name: 'Multiple',
    description: 'Several values can be selected',
    control: {type: 'boolean'},
    table: {type: {summary: 'boolean'}, defaultValue: {summary: false}},
  },
  ...hidden("choices", "entityDatas", "beforeValue", "beforeBackground", "afterValue", "afterBackground"),
};

const args = {
  ...baseFieldArgs,
  id: "select",
  name: "select",
  label: "Select",
  multiple: false,
  choices: choices,
};

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" name="{{ name }}" typeField="choice" required="{{ required }}" disabled="{{ disabled }}" errorValue="{{ errorValue }}" helperValue="{{ helperValue }}">
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Select id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}" value="{{ value }}" multiple="{{ multiple }}" choices="{{ choices }}"/>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  })
};

export const Demo = {
  tags:     ['autodocs', '!dev'],
  viewMode: 'docs',
  argTypes: argTypes,
  args:     {...args, id: "select_demo", name: "select_demo"},
};

export const Default = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     args,
};

export const Multiple = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "select_multiple", name: "select_multiple[]", multiple: true},
};

export const WithGroups = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "select_groups", name: "select_groups", label: "Country", choices: groups},
};

export const WithDisabled = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "select_disabled", name: "select_disabled", disabled: true, value: "value-2"},
};

export const WithError = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "select_error", name: "select_error", errorValue: "Error message"},
};

// Select of an entity created or edited in a modal (EntityField of form-bundle with allow.create / allow.edit): the
// URLs on the select (data-entity-create, data-entity-edit), the buttons of the form theme in the block "after" of the
// row and the shared modal (Austral:Form:Fields:EntityModal) in its block "outside". Without server here: the URLs are
// examples, the modal does not open.
const entityDatas = {
  'data-entity-create': '/admin/category/create?view=modal',
  'data-entity-edit': '/admin/category/__id__/edit?view=modal',
};

const entityRender = (args) => ({
  template: twig`
    <div class="area-container area-storybook-demo {{ sectionTheme }}">
      <twig:Austral:Form:Row tag="div" name="{{ name }}" typeField="choice" required="{{ required }}" disabled="{{ disabled }}" errorValue="{{ errorValue }}" helperValue="{{ helperValue }}">
        ${labelBlock(args)}
        <twig:block name="field">
          <twig:Austral:Form:Fields:Select id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}" value="{{ value }}" multiple="{{ multiple }}" choices="{{ choices }}" datas="{{ entityDatas }}"/>
        </twig:block>
        <twig:block name="after">
          {% if not multiple %}
            <twig:Austral:Button htmlTag="button" type="button" hideEntitled="{{ true }}" size="sm" theme="link" class="field-select-entity" entitled="Edit the item chosen" aria-label="Edit the item chosen" disabled="{{ disabled }}" aria-controls="{{ id }}" data-entity-modal="edit">
              <twig:block name="picto"><twig:Austral:Picto name="austral-picto/edit"/></twig:block>
            </twig:Austral:Button>
          {% endif %}
          <twig:Austral:Button htmlTag="button" type="button" hideEntitled="{{ true }}" size="sm" theme="link" class="field-select-entity" entitled="Create an item" aria-label="Create an item" disabled="{{ disabled }}" aria-controls="{{ id }}" data-entity-modal="create">
            <twig:block name="picto"><twig:Austral:Picto name="austral-picto/plus"/></twig:block>
          </twig:Austral:Button>
        </twig:block>
        <twig:block name="outside">
          <twig:Austral:Form:Fields:EntityModal/>
        </twig:block>
      </twig:Austral:Form:Row>
    </div>`
});

export const WithEntityModal = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "select_entity", name: "select_entity", label: "Category", value: "value-1", entityDatas: entityDatas},
  render:   entityRender,
};

export const WithEntityModalMultiple = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "select_entity_multiple", name: "select_entity_multiple[]", label: "Categories", value: "value-1", multiple: true, entityDatas: entityDatas},
  render:   entityRender,
};
