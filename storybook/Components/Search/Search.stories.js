/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Search: filters elements of the page while typing (search.js).
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
};

export const Default = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="storybook-demo-column">
          <twig:Austral:Form:Row typeField="text" name="search-modules">
            <twig:block name="label_external"><twig:Austral:Form:Label tag="label" entitled="Search a module" for="search-modules"/></twig:block>
            <twig:block name="field"><twig:Austral:Form:Fields:Input type="search" id="search-modules" name="search-modules" data-search="modules"/></twig:block>
          </twig:Austral:Form:Row>
          <p data-search-hidden="modules">All the modules:</p>
          <ul class="storybook-demo-column">
            <li data-search-element="modules" data-search-value="Pages">Pages</li>
            <li data-search-element="modules" data-search-value="News Blog">News</li>
            <li data-search-element="modules" data-search-value="Users Security">Users</li>
            <li data-search-element="modules" data-search-value="Medias Pictures Files">Medias</li>
          </ul>
        </div>
      </div>
    `
  }),
};
