/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Text: Austral:Text, a text (wysiwyg: paragraphs, lists, links) in a size lg, md or sm.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Text
          value="{{ value }}"
          theme="{{ theme }}"
          size="{{ size }}"
          wysiwyg="{{ true }}"
        />
      </div>
    `
  })
};

const argTypes = {
  sectionTheme: {
    name: 'Section color theme',
    description: 'Change the area color',
    options: ['section-theme-primary', 'section-theme-secondary'],
    control: {type: 'select', required: true},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'section-theme-primary'}
    }
  },
  theme: {
    name: 'Theme',
    description: 'Theme value',
    options: ['default'],
    control: {type: 'select', required: true},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'default'}
    }
  },
  size: {
    name: 'Size',
    description: 'Size value',
    options: ['lg', 'md', 'sm'],
    control: {type: 'select', required: true},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'md'}
    }
  },
  value: {
    name: 'Value',
    description: 'Value content',
    control: {type: 'text'},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'null'}
    }
  },
};

const value = "<p>Lorem ipsum dolor sit amet, <a href=''>consectetur</a> adipiscing elit, sed do <strong>eiusmod tempor</strong> incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud <em>exercitation</em> ullamco laboris nisi ut aliquip ex ea commodo consequat.</p>"
  + "<ul><li>Element 1</li><li>Element 2</li><li>Element 3</li></ul>"
  + "<p>Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.</p>"
  + "<ol><li>Element 1</li><li>Element 2</li><li>Element 3</li></ol>";

const args = {
  sectionTheme: "section-theme-primary",
  theme: "default",
  size: "md",
  value: value,
};

export const Demo = {
  tags:     ['autodocs', '!dev'],
  viewMode: 'docs',
  argTypes: argTypes,
  args:     args,
};

export const Default = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     args,
};

export const SizeLg = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, size: "lg"},
};

export const SizeSm = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, size: "sm"},
};
