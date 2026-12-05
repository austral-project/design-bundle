/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// ContextMenu: the context menu of the page (context-menu.js), opened by a right click in an element
// [data-context-menu] with the selector of its template.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
};

export const RightClick = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="storybook-demo-context-zone" data-context-menu="#storybook-contextmenu-template">
          <twig:Austral:Text size="sm" value="Right click in this zone: the menu opens at the cursor. A click outside closes it."/>
        </div>
        <template id="storybook-contextmenu-template">
          <twig:Austral:Buttons direction="columns" theme="full">
            <twig:block name="buttons">
              <twig:Austral:Button htmlTag="button" type="button" entitled="Edit" theme="ghost" size="sm" align="extended" full="{{ true }}">
                <twig:block name="picto"><twig:Austral:Picto name="austral-picto/edit"/></twig:block>
              </twig:Austral:Button>
              <twig:Austral:Button htmlTag="button" type="button" entitled="Duplicate" theme="ghost" size="sm" align="extended" full="{{ true }}">
                <twig:block name="picto"><twig:Austral:Picto name="austral-picto/copy"/></twig:block>
              </twig:Austral:Button>
              <twig:Austral:Button htmlTag="button" type="button" entitled="Delete" theme="ghost" color="tertiary" size="sm" align="extended" full="{{ true }}">
                <twig:block name="picto"><twig:Austral:Picto name="austral-picto/trash"/></twig:block>
              </twig:Austral:Button>
            </twig:block>
          </twig:Austral:Buttons>
        </template>
      </div>
    `
  }),
};
