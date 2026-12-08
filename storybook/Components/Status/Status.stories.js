/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Status: a badge in the colors of a status (success, warning, error, info, neutral).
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
