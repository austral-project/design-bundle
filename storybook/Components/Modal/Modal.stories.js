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

// A step the user must finish: no cross, the overlay and Escape do not close it, only a button [data-modal-close] of its
// content does.
export const NotDismissible = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <twig:Austral:Button htmlTag="button" type="button" entitled="Modal not dismissible" data-modal-open="modal-not-dismissible"/>
        <twig:Austral:Modal modalId="modal-not-dismissible" theme="center" dismissible="{{ false }}" aria-label="Modal not dismissible">
          <twig:block name="content">
            <twig:Austral:Title htmlTag="h2" value="Modal not dismissible" text="A click outside and Escape do not close it."/>
            <twig:Austral:Buttons theme="right">
              <twig:block name="buttons">
                <twig:Austral:Button htmlTag="button" type="button" entitled="Finish" data-modal-close="" data-modal-autofocus=""/>
              </twig:block>
            </twig:Austral:Buttons>
          </twig:block>
        </twig:Austral:Modal>
      </div>
    `
  }),
};

// Nested modals: the second modal is written in the first one, the third in the second. Each one opens over the others
// without closing them; its cross, its overlay and Escape close it only, and the focus goes back to its button.
export const Nested = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <twig:Austral:Button htmlTag="button" type="button" entitled="Open the first modal" data-modal-open="modal-nested-1"/>
        <twig:Austral:Modal modalId="modal-nested-1" theme="full" aria-label="First modal">
          <twig:block name="content">
            <twig:Austral:Title htmlTag="h2" value="First modal" text="Open a second modal over this one: this one stays open."/>
            <twig:Austral:Buttons theme="right">
              <twig:block name="buttons">
                <twig:Austral:Button htmlTag="button" type="button" entitled="Close" theme="ghost" data-modal-close=""/>
                <twig:Austral:Button htmlTag="button" type="button" entitled="Open the second modal" data-modal-open="modal-nested-2"/>
              </twig:block>
            </twig:Austral:Buttons>
            <twig:Austral:Modal modalId="modal-nested-2" theme="right" aria-label="Second modal">
              <twig:block name="content">
                <twig:Austral:Title htmlTag="h2" value="Second modal" text="Written in the first one. Escape closes this one only."/>
                <twig:Austral:Buttons theme="right">
                  <twig:block name="buttons">
                    <twig:Austral:Button htmlTag="button" type="button" entitled="Close" theme="ghost" data-modal-close=""/>
                    <twig:Austral:Button htmlTag="button" type="button" entitled="Open the third modal" data-modal-open="modal-nested-3"/>
                  </twig:block>
                </twig:Austral:Buttons>
                <twig:Austral:Modal modalId="modal-nested-3" theme="center" aria-label="Third modal">
                  <twig:block name="content">
                    <twig:Austral:Title htmlTag="h2" value="Third modal" text="Close it: the second one is still open."/>
                    <twig:Austral:Buttons theme="right">
                      <twig:block name="buttons">
                        <twig:Austral:Button htmlTag="button" type="button" entitled="Close" theme="ghost" data-modal-close="" data-modal-autofocus=""/>
                      </twig:block>
                    </twig:Austral:Buttons>
                  </twig:block>
                </twig:Austral:Modal>
              </twig:block>
            </twig:Austral:Modal>
          </twig:block>
        </twig:Austral:Modal>
      </div>
    `
  }),
};
