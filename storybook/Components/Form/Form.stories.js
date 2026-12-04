/*
 * This file is part of the Austral Form Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// stories/Form.stories.js
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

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
};

const args = {
  sectionTheme: "section-theme-primary",
};

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    template: twig`
      `
  })
};

export const Demo = {
  tags:     ['autodocs', '!dev'],
  viewMode: 'docs',
  argTypes: argTypes,
  args:     args,
};
