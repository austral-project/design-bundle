/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Pagination: Austral:Pagination, the pages of a list (previous, next, choice of the page).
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
  currentPage: {
    name: 'Current Page',
    description: 'Current page number',
    control: {type: 'number'},
    table: {
      type: {summary: 'integer'},
      defaultValue: {summary: 1}
    }
  },
  nbPages: {
    name: 'Nb Pages',
    description: 'Number of pages',
    control: {type: 'number'},
    table: {
      type: {summary: 'integer'},
      defaultValue: {summary: 10}
    }
  },
};

const args = {
  sectionTheme: "section-theme-primary",
  currentPage: 1,
  nbPages: 10,
};

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  argTypes,
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Pagination
            totalPages="{{ nbPages }}"
            currentPage="{{ currentPage }}"
            path=""
            position="top"
            pathParameters="{{ {'key': 'value'} }}"
          ></twig:Austral:Pagination>
      </div>
      `
  }),
};

export const Default = {
  args: args
};
