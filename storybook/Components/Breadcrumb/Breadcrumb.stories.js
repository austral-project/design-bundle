/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Breadcrumb: Austral:Breadcrumb, the path to the current page.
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
  argTypes,
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Breadcrumb
          items="{{ [
            {
              keyname: 'homepage',
              entitled: 'Homepage',
              url: '#',
            },
            {
              keyname: 'security',
              entitled: 'Security',
              url: '#',
            },
            {
              keyname: 'User',
              entitled: 'User',
              url: '#',
            },
          ] }}"
        ></twig:Austral:Breadcrumb>
      </div>
      `
  }),
};

export const Default = {
  args: args
};
