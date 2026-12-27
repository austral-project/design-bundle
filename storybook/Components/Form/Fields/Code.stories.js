/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Code: a textarea with the code editor (data-code-editor: the language), in a row typeField="code".
import { twig } from '@sensiolabs/storybook-symfony-webpack5';
import { baseFieldArgTypes, baseFieldArgs, hidden, labelBlock } from './BaseField';

const php = "  /**\n   * @return string\n   */\n  public function getName(): string\n  {\n    return $this->name ?? 'none'; // 12 characters\n  }";

const argTypes = {
  ...baseFieldArgTypes,
  language: {
    control: 'select',
    options: ['text', 'bash', 'css', 'diff', 'dockerfile', 'dotenv', 'html', 'ini', 'js', 'json', 'markdown', 'nginx', 'php', 'scss', 'sql', 'twig', 'xml', 'yaml'],
    description: 'Language of the code (<code>data-code-editor</code>)',
    table: { category: 'Attributes' },
  },
  ...hidden("beforeValue", "beforeBackground", "afterValue", "afterBackground"),
};

const args = {
  ...baseFieldArgs,
  id: "code",
  name: "code",
  label: "Code",
  language: "php",
  value: php,
};

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" name="{{ name }}" typeField="code" required="{{ required }}" disabled="{{ disabled }}" errorValue="{{ errorValue }}" helperValue="{{ helperValue }}">
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Textarea id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}" value="{{ value }}" data-code-editor="{{ language }}"/>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  })
};

export const Demo = {
  tags:     ['autodocs', '!dev'],
  viewMode: 'docs',
  argTypes: argTypes,
  args:     {...args, id: "code_demo", name: "code_demo"},
};

export const Default = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     args,
};

export const WithHelper = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "code_helper", name: "code_helper", helperValue: "Escape, then Tab, to leave the editor with the keyboard"},
};

export const Disabled = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "code_disabled", name: "code_disabled", disabled: true, value: php},
};

export const WithError = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "code_error", name: "code_error", errorValue: "Error message"},
};

// The colors follow the field "language" of the same form (data-code-editor-language-field).
export const WithLanguageField = {
  tags:     ['autodocs'],
  argTypes: {...argTypes, ...hidden("language")},
  args:     {...args, id: "code_language_field", name: "code_language_field"},
  render: (args) => ({
    template: twig`
      <form class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" name="language" typeField="select">
          <twig:block name="label"><twig:Austral:Form:Label tag="label" entitled="Language" for="code_language"/></twig:block>
          <twig:block name="field">
            <twig:Austral:Form:Fields:Select id="code_language" name="language" choices="{{ [{value: 'php', entitled: 'PHP'}, {value: 'js', entitled: 'JavaScript'}, {value: 'text', entitled: 'Text'}] }}" value="php"/>
          </twig:block>
        </twig:Austral:Form:Row>
        <twig:Austral:Form:Row tag="div" name="{{ name }}" typeField="code" required="{{ required }}" disabled="{{ disabled }}" errorValue="{{ errorValue }}" helperValue="{{ helperValue }}">
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Textarea id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}" value="{{ value }}" data-code-editor="php" data-code-editor-language-field="language"/>
          </twig:block>
        </twig:Austral:Form:Row>
      </form>`
  }),
};
