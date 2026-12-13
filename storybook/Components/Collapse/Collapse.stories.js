/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Collapse: a block folded by its title (collapse.js), [data-collapse] and its triggers.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
};

export const Default = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="collapse-demo" data-collapse="faq-1">
          <div class="collapse-top">
            <twig:Austral:Title htmlTag="h3" value="How do I change my password?" data-collapse-trigger="faq-1"/>
            <twig:Austral:Button htmlTag="button" type="button" theme="link" color="primary" hideEntitled="{{ true }}" class="collapse-button" entitled="How do I change my password?" aria-label="How do I change my password?" data-collapse-trigger="faq-1" aria-controls="faq-1-content" aria-expanded="false">
              <twig:block name="picto"><twig:Austral:Picto name="austral-picto/simply-down"/></twig:block>
            </twig:Austral:Button>
          </div>
          <div id="faq-1-content" class="collapse-content">
            <div><twig:Austral:Text value="Open your account, then the tab Security."/></div>
          </div>
        </div>
      </div>
    `
  }),
};
