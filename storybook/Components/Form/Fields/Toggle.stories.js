/*
 * This file is part of the Austral Form Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// stories/Textarea.stories.js
import { twig } from '@sensiolabs/storybook-symfony-webpack5';
import { baseFieldArgTypes } from './BaseField';

const argTypes = {
  ...baseFieldArgTypes,
  reverse: {
    name: 'Reverse',
    description: 'Reverse field',
    control: {type: 'boolean'},
  },
};

const args = {
  sectionTheme: "section-theme-primary",
  id: "toggle_demo",
  name: "toggle_demo",
  labelPosition: "default",
  label: "Toggle",
  disabled: false,
  required: false,
  reverse: false,
  value: "",
  before: "",
  after: "",
  errorValue: "",
  helper: "",
};

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" name="{{ name }}" typeField="checkbox" required="{{ required }}" disabled="{{ disabled }}" reverse="{{ reverse }}" errorValue="{{ errorValue }}">
          ${args.labelPosition !== "external" ? '<twig:block name="label"><twig:Austral:Form:Label tag="label" entitled="{{ label }}" for="{{ id }}"/></twig:block>' : ''}
          ${args.labelPosition === "external" ? '<twig:block name="label_external"><twig:Austral:Form:Label tag="label" entitled="{{ label }}" for="{{ id }}"/></twig:block>' : ''}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Toggle
              id="{{ id }}"
              name="{{ name }}"
              type="checkbox"
              required="{{ required }}"
              disabled="{{ disabled }}"
              value="{{ value }}"
            />
          </twig:block>
          ${args.after ? '<twig:block name="after">'+args.after+'</twig:block>' : ''}
          ${args.before ? '<twig:block name="before">'+args.before+'</twig:block>' : ''}
          ${args.helper ? '<twig:block name="helper">'+args.helper+'</twig:block>' : ''}
        </twig:Austral:Form:Row>
      </div>`
  })
};

export const Demo = {
  tags:     ['autodocs', '!dev'],
  viewMode: 'docs',
  argTypes: argTypes,
  args:     args,
};

const argsDefault = {
  sectionTheme: "section-theme-primary",
  id: "toggle",
  name: "toggle",
  labelPosition: "default",
  label: "Toggle",
  disabled: false,
  required: false,
  reverse: false,
  value: "",
  before: "",
  after: "",
  errorValue: "",
  helper: "",
};

export const Default = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     argsDefault
};

const argsWithError = {
  sectionTheme: "section-theme-primary",
  id: "toggle_error",
  name: "toggle_error",
  labelPosition: "default",
  label: "Toggle",
  disabled: false,
  required: false,
  reverse: false,
  value: "",
  helper: "",
  errorValue: "Error message",
  before: "",
  after: "",
};

export const WithError = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     argsWithError
};
