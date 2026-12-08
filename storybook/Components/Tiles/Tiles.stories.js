/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Tiles: squares linking to a page (children of a module, variants, modules of a dashboard), as in 3.1.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
};

export const Illustrations = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo">
          <twig:Austral:Tiles tiles="{{ [
            {entitled: 'Redirections', url: '#', picto: 'link'},
            {entitled: 'SEO optimisation', url: '#', picto: 'target'},
            {entitled: 'Urls in conflict', url: '#', picto: 'warning'},
            {entitled: 'Users', url: '#', picto: 'user'},
            {entitled: 'Emails', url: '#', picto: 'email'},
            {entitled: 'Statistics', url: '#', picto: 'stats'},
            {entitled: 'No picto', url: '#'},
          ] }}"/>
        </div>
      </div>
    `
  }),
};

export const ImageAndPicto = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo">
          <twig:Austral:Tiles tiles="{{ [
            {entitled: 'A picto of the design system', url: '#', picto: 'austral-picto/user'},
            {entitled: 'A given color', url: '#', picto: 'domain', color: 5},
          ] }}"/>
        </div>
      </div>
    `
  }),
};
