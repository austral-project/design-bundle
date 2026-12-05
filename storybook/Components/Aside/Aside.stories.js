/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Aside: a side panel (aside.js), opened by its buttons [data-aside-container].
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
};

export const Left = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <twig:Austral:Button htmlTag="button" type="button" entitled="Panel on the left" data-aside-container="#aside-left"/>
        <div id="aside-left" class="aside-container" data-aside="">
          <twig:Austral:Button htmlTag="button" type="button" entitled="Close" theme="ghost" hideEntitled="{{ true }}" class="aside-close" data-aside-close="">
            <twig:block name="picto"><twig:Austral:Picto name="austral-picto/cross"/></twig:block>
          </twig:Austral:Button>
          <twig:Austral:Title htmlTag="h2" value="Panel on the left" text="Filters, a menu, details..."/>
        </div>
      </div>
    `
  }),
};

export const Right = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <twig:Austral:Button htmlTag="button" type="button" entitled="Panel on the right" data-aside-container="#aside-right"/>
        <div id="aside-right" class="aside-container right" data-aside="">
          <twig:Austral:Button htmlTag="button" type="button" entitled="Close" theme="ghost" hideEntitled="{{ true }}" class="aside-close" data-aside-close="">
            <twig:block name="picto"><twig:Austral:Picto name="austral-picto/cross"/></twig:block>
          </twig:Austral:Button>
          <twig:Austral:Title htmlTag="h2" value="Panel on the right" text="Filters, a menu, details..."/>
        </div>
      </div>
    `
  }),
};
