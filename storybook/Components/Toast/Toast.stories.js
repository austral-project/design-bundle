/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Toast: a bubble next to an element (toast.js), opened by its buttons [data-toast-container].
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
};

export const Bottom = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="storybook-demo-center">
          <div class="storybook-demo-relative">
            <twig:Austral:Button htmlTag="button" type="button" entitled="Bottom" theme="outline" data-toast-container="#toast-bottom"/>
            <div id="toast-bottom" class="toast-container" data-toast="" data-toast-position="bottom-center">
              <twig:Austral:Text size="sm" value="A bubble next to its button: a help, a menu of actions."/>
            </div>
          </div>
        </div>
      </div>
    `
  }),
};

export const Top = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="storybook-demo-center">
          <div class="storybook-demo-relative">
            <twig:Austral:Button htmlTag="button" type="button" entitled="Top" theme="outline" data-toast-container="#toast-top"/>
            <div id="toast-top" class="toast-container" data-toast="" data-toast-position="top-center">
              <twig:Austral:Text size="sm" value="A bubble next to its button: a help, a menu of actions."/>
            </div>
          </div>
        </div>
      </div>
    `
  }),
};

export const Right = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="storybook-demo-center">
          <div class="storybook-demo-relative">
            <twig:Austral:Button htmlTag="button" type="button" entitled="Right" theme="outline" data-toast-container="#toast-right"/>
            <div id="toast-right" class="toast-container" data-toast="" data-toast-position="right-center">
              <twig:Austral:Text size="sm" value="A bubble next to its button: a help, a menu of actions."/>
            </div>
          </div>
        </div>
      </div>
    `
  }),
};

export const Left = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="storybook-demo-center">
          <div class="storybook-demo-relative">
            <twig:Austral:Button htmlTag="button" type="button" entitled="Left" theme="outline" data-toast-container="#toast-left"/>
            <div id="toast-left" class="toast-container" data-toast="" data-toast-position="left-center">
              <twig:Austral:Text size="sm" value="A bubble next to its button: a help, a menu of actions."/>
            </div>
          </div>
        </div>
      </div>
    `
  }),
};
