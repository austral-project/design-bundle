/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Modal: Austral:Modal, opened by its buttons [data-modal-open].
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
};

export const Center = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <twig:Austral:Button htmlTag="button" type="button" entitled="Modal in the center" data-modal-open="modal-center"/>
        <twig:Austral:Modal modalId="modal-center" theme="center">
          <twig:block name="content">
            <twig:Austral:Title htmlTag="h2" value="Modal in the center" text="The content of the modal: text, a form, a list..."/>
            <twig:Austral:Buttons theme="right">
              <twig:block name="buttons">
                <twig:Austral:Button htmlTag="button" type="button" entitled="Close" theme="ghost" data-modal-close=""/>
                <twig:Austral:Button htmlTag="button" type="button" entitled="Save"/>
              </twig:block>
            </twig:Austral:Buttons>
          </twig:block>
        </twig:Austral:Modal>
      </div>
    `
  }),
};

export const Left = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <twig:Austral:Button htmlTag="button" type="button" entitled="Modal on the left" data-modal-open="modal-left"/>
        <twig:Austral:Modal modalId="modal-left" theme="left">
          <twig:block name="content">
            <twig:Austral:Title htmlTag="h2" value="Modal on the left" text="The content of the modal: text, a form, a list..."/>
            <twig:Austral:Buttons theme="right">
              <twig:block name="buttons">
                <twig:Austral:Button htmlTag="button" type="button" entitled="Close" theme="ghost" data-modal-close=""/>
                <twig:Austral:Button htmlTag="button" type="button" entitled="Save"/>
              </twig:block>
            </twig:Austral:Buttons>
          </twig:block>
        </twig:Austral:Modal>
      </div>
    `
  }),
};

export const Right = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <twig:Austral:Button htmlTag="button" type="button" entitled="Modal on the right" data-modal-open="modal-right"/>
        <twig:Austral:Modal modalId="modal-right" theme="right">
          <twig:block name="content">
            <twig:Austral:Title htmlTag="h2" value="Modal on the right" text="The content of the modal: text, a form, a list..."/>
            <twig:Austral:Buttons theme="right">
              <twig:block name="buttons">
                <twig:Austral:Button htmlTag="button" type="button" entitled="Close" theme="ghost" data-modal-close=""/>
                <twig:Austral:Button htmlTag="button" type="button" entitled="Save"/>
              </twig:block>
            </twig:Austral:Buttons>
          </twig:block>
        </twig:Austral:Modal>
      </div>
    `
  }),
};

export const Full = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <twig:Austral:Button htmlTag="button" type="button" entitled="Modal full screen" data-modal-open="modal-full"/>
        <twig:Austral:Modal modalId="modal-full" theme="full">
          <twig:block name="content">
            <twig:Austral:Title htmlTag="h2" value="Modal full screen" text="The content of the modal: text, a form, a list..."/>
            <twig:Austral:Buttons theme="right">
              <twig:block name="buttons">
                <twig:Austral:Button htmlTag="button" type="button" entitled="Close" theme="ghost" data-modal-close=""/>
                <twig:Austral:Button htmlTag="button" type="button" entitled="Save"/>
              </twig:block>
            </twig:Austral:Buttons>
          </twig:block>
        </twig:Austral:Modal>
      </div>
    `
  }),
};
