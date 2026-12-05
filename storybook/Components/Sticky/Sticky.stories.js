/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Sticky: the headband [data-sticky-bandeau] gets the class "sticky" when the page is scrolled past it (sticky.js):
// its top (the subtitle) is hidden. The docs of Storybook hide the overflow of
// the stories: the bar does not stay at the top of the window here, it does in a page.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
};

export const Scroll = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="storybook-demo-sticky-page">
          <twig:Austral:Headband title="Pages" subTitle="Scroll this page: the bar gets the class sticky" picto="austral-picto/folder">
            <twig:block name="actions">
              <twig:Austral:Button href="#" entitled="Create" size="md"/>
            </twig:block>
          </twig:Austral:Headband>
        </div>
      </div>
    `
  }),
};
