/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// MultiUser: the other users on the same page (multi-user.js).
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
};

export const Default = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="storybook-demo-end">
          <div class="notification-multi-user-container" data-multi-user="">
            <div class="reduce-container">
              <span class="button-extend-container" data-nb-items="2"><twig:Austral:Picto name="austral-picto/user"/></span>
            </div>
            <div class="popup-container">
              <div class="content-button-close">
                <twig:Austral:Button htmlTag="button" type="button" entitled="Close" theme="ghost" size="sm" hideEntitled="{{ true }}">
                  <twig:block name="picto"><twig:Austral:Picto name="austral-picto/cross"/></twig:block>
                </twig:Austral:Button>
              </div>
              <twig:Austral:Title htmlTag="span" size="xs" value="Also on this page"/>
              <div class="list-items">
                <twig:Austral:Avatar name="Anna Smith" initial="AS" size="xs"/>
                <twig:Austral:Avatar name="Paul Martin" initial="PM" size="xs" theme="dark"/>
              </div>
            </div>
          </div>
        </div>
      </div>
    `
  }),
};
