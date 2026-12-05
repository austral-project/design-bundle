/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// List: the list theme (@AustralDesign/list/austral-list.html.twig, component Austral:List) rendering the view of a
// list. The demo view, of the shape built by list-bundle, is given by Storybook:List of the Storybook project.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
};

export const Table = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo">
          <twig:Storybook:List layout="table"/>
        </div>
      </div>
    `
  }),
};

export const List = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo">
          <twig:Storybook:List layout="list"/>
        </div>
      </div>
    `
  }),
};

export const Empty = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo">
          <twig:Storybook:List empty="{{ true }}"/>
        </div>
      </div>
    `
  }),
};
