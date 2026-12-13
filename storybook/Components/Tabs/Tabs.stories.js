/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Tabs: tab.js, [data-tabs] with its choices [data-tab-choice] and its panels [data-tab].
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
};

export const Default = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div data-tabs="">
          <div class="tabs-choices">
            <twig:Austral:Button htmlTag="button" type="button" theme="link" entitled="General" data-tab-choice="general"/>
            <twig:Austral:Button htmlTag="button" type="button" theme="link" entitled="SEO" data-tab-choice="seo"/>
            <twig:Austral:Button htmlTag="button" type="button" theme="link" entitled="Social networks" data-tab-choice="social"/>
          </div>
          <div data-tab="general" class="open"><twig:Austral:Text value="The general information of the page."/></div>
          <div data-tab="seo"><twig:Austral:Text value="The title and the description for the search engines."/></div>
          <div data-tab="social"><twig:Austral:Text value="The picture and the texts shared on the social networks."/></div>
        </div>
      </div>
    `
  }),
};
