/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Toggle: opens and closes an element (toggle.js), by its buttons [data-toggle-container].
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
};

export const Default = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <twig:Austral:Button htmlTag="button" type="button" entitled="Show the filters" theme="outline" data-toggle-container="#toggle-filters"/>
        <div id="toggle-filters" data-toggle="">
          <twig:Austral:Text value="The filters of the list, a sub menu, a detail..."/>
        </div>
      </div>
    `
  }),
};
