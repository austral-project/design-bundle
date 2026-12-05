/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Shared by the stories of the fields: controls and default values of the row (Austral:Form:Row), the label, and the
// choices of a choice list or of a switcher.

const text = (name, description) => ({
  name,
  description,
  control: {type: 'text'},
  table: {type: {summary: 'string'}, defaultValue: {summary: 'null'}},
});

const boolean = (name, description) => ({
  name,
  description,
  control: {type: 'boolean'},
  table: {type: {summary: 'boolean'}, defaultValue: {summary: false}},
});

/**
 * Hides controls (data of the story, or controls without effect for a field).
 *
 * @param {...string} names
 * @return {Object}
 */
export const hidden = (...names) => Object.fromEntries(names.map((name) => [name, {table: {disable: true}}]));

export const baseFieldArgTypes = {
  sectionTheme: {
    name: 'Section color theme',
    description: 'Theme of the section around the field',
    options: ['section-theme-primary', 'section-theme-secondary'],
    control: {type: 'select'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'section-theme-primary'}},
  },
  id: text('ID', 'Id of the field'),
  name: text('Name', 'Name of the field'),
  label: text('Label', 'Label of the field'),
  labelPosition: {
    name: 'Label position',
    description: 'external: above the field; default: in the field (animated)',
    options: ['external', 'default'],
    control: {type: 'select'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'external'}},
  },
  value: text('Value', 'Value of the field'),
  disabled: boolean('Disabled', 'The field is disabled'),
  required: boolean('Required', 'The field is required'),
  errorValue: text('Error', 'Message of error under the field'),
  helperValue: text('Helper', 'Help text under the field'),
  beforeValue: text('Before', 'Text before the value, in the box of the field'),
  beforeBackground: boolean('Before background', 'Background on the text before'),
  afterValue: text('After', 'Text after the value, in the box of the field'),
  afterBackground: boolean('After background', 'Background on the text after'),
};

export const baseFieldArgs = {
  sectionTheme: "section-theme-primary",
  labelPosition: "external",
  value: "",
  disabled: false,
  required: false,
  errorValue: "",
  helperValue: "",
  beforeValue: "",
  beforeBackground: false,
  afterValue: "",
  afterBackground: false,
};

/**
 * Block of the label: above the field (external) or in the field (default, animated label).
 *
 * @param {Object} args - label, labelPosition.
 * @return {string}
 */
export const labelBlock = (args) => args.labelPosition === "external"
  ? '<twig:block name="label_external"><twig:Austral:Form:Label tag="label" entitled="{{ label }}" for="{{ id }}"/></twig:block>'
  : '<twig:block name="label"><twig:Austral:Form:Label tag="label" entitled="{{ label }}" for="{{ id }}"/></twig:block>';

/**
 * Choices of a choice list or of a switcher: one input by choice; radios share the name of the field.
 *
 * @param {string} name - Name of the field.
 * @param {string[]} labels - Labels of the choices (value1, value2...).
 * @param {Object} options - radio (shared name), disabled (values), checked (values), datas (by value).
 * @return {Object[]}
 */
export const choices = (name, labels, {radio = false, disabled = [], checked = [], datas = {}} = {}) => labels.map((label, index) => {
  const value = `value${index + 1}`;
  return {
    value,
    name: radio ? `form[${name}]` : `form[${name}][${value}]`,
    id: `form_${name}_${value}`,
    label,
    disabled: disabled.includes(value),
    checked: checked.includes(value),
    datas: datas[value] ?? {},
  };
});
