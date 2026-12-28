/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Status: a badge in the colors of a status (success, warning, error, info, neutral); a link or a button, with a picto.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
};

export const Statuses = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo" style="display: flex; gap: 1rem; flex-wrap: wrap;">
          <twig:Austral:Status status="success" value="Enabled"/>
          <twig:Austral:Status status="warning" value="Warning"/>
          <twig:Austral:Status status="error" value="0755"/>
          <twig:Austral:Status status="info" value="Information"/>
          <twig:Austral:Status value="Disabled"/>
        </div>
      </div>
    `
  }),
};

export const LinksAndButtons = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo" style="display: flex; gap: 1rem; flex-wrap: wrap;">
          <twig:Austral:Status href="#" status="success" value="EN" aria-label="English: edit (Published)"/>
          <twig:Austral:Status href="#" status="warning" value="FR" aria-label="French: edit (Draft)"/>
          <twig:Austral:Status htmlTag="button" value="DE" aria-label="German: no translation, create it">
            <twig:block name="picto"><twig:Austral:Picto name="austral-picto/plus" size="sm"/></twig:block>
          </twig:Austral:Status>
        </div>
      </div>
    `
  }),
};
