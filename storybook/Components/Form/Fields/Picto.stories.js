/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Picto: Austral:Form:Fields:Picto in a row typeField="picker". The box opens the selector of the pictos (shared by the
// fields of the page, rendered by the first field), filled with the library austral-picto of the IconRegistry: the
// Storybook has no other library (graphic-items-bundle brings its own). The arguments of the story have their own
// names: in a block of a component, a variable named as one of its props (disabled, id, name, value...) reads it.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';
import { PictoParser } from '../../../_helper/PictoParser';

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" name="picto" typeField="picker" disabled="{{ pictoDisabled }}">
          <twig:block name="label_external"><twig:Austral:Form:Label tag="label" entitled="{{ label }}" for="{{ inputId }}"/></twig:block>
          <twig:block name="field">
            <twig:Austral:Form:Fields:Picto id="{{ inputId }}" name="{{ inputName }}" value="{{ picto }}" disabled="{{ pictoDisabled }}" chooseLabel="{{ chooseLabel ?: null }}" editLabel="{{ editLabel ?: null }}"/>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  })
};

const argTypes = {
  sectionTheme: {
    name: 'Section color theme',
    description: 'Theme of the section around the field',
    options: ['section-theme-primary', 'section-theme-secondary'],
    control: {type: 'select'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'section-theme-primary'}},
  },
  label: {
    name: 'Label',
    description: 'Label of the field (Austral:Form:Row)',
    control: {type: 'text'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'null'}},
  },
  picto: {
    name: 'Value',
    description: 'Name of the picto chosen (`<library>/<name>`), in the hidden input and rendered in the box by Austral:Picto (empty: the illustration and the label "choose")',
    options: PictoParser.getsKey("austral-picto", true),
    control: {type: 'select'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'null'}},
  },
  pictoDisabled: {
    name: 'Disabled',
    description: 'The input and the box are disabled',
    control: {type: 'boolean'},
    table: {type: {summary: 'boolean'}, defaultValue: {summary: false}},
  },
  chooseLabel: {
    name: 'Choose label',
    description: 'Label of the box without picto (empty: form.picto.choose of the domain austral)',
    control: {type: 'text'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'null'}},
  },
  editLabel: {
    name: 'Edit label',
    description: 'Label "edit" of the box with a picto (empty: form.picto.edit of the domain austral)',
    control: {type: 'text'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'null'}},
  },
  inputId: {table: {disable: true}},
  inputName: {table: {disable: true}},
};

const args = {
  sectionTheme: "section-theme-primary",
  label: "Picto",
  picto: "austral-picto/cog",
  pictoDisabled: false,
  chooseLabel: "",
  editLabel: "",
  inputId: "form_picto",
  inputName: "form[picto]",
};

export const Default = {
  tags:     ['autodocs', '!dev'],
  argTypes: argTypes,
  args:     args,
};

export const WithoutValue = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, picto: "", inputId: "form_picto_empty", inputName: "form[picto_empty]"},
};

export const Disabled = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, pictoDisabled: true, inputId: "form_picto_disabled", inputName: "form[picto_disabled]"},
};
