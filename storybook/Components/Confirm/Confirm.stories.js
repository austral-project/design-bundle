/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Confirm: confirmation before a POST (confirm.js), in the confirmation modal (the markup of
// @AustralDesign/components/modal/confirm.html.twig: include() is not allowed in a story). Two uses: a form
// [data-confirm], and a button [data-confirm-url] whose URL is written in the form of the modal. The demo forms have
// method="dialog": they are never sent.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
};

export const Default = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <form method="dialog" data-confirm="Delete this page?" data-confirm-yes="Delete" data-confirm-no="Cancel">
          <twig:Austral:Button htmlTag="button" type="submit" entitled="Delete" color="tertiary" pictoLoad="{{ false }}"/>
        </form>
        <twig:Austral:Modal modalId="modal-confirm" theme="center" classValue="modal-confirm" hasLoader="{{ false }}" aria-labelledby="modal-confirm-title">
          <twig:block name="content">
            <form method="dialog" data-confirm-form="">
              <twig:Austral:Title htmlTag="h2" size="sm" value="Confirm?" id="modal-confirm-title" data-confirm-title=""/>
              <twig:Austral:Buttons theme="right">
                <twig:block name="buttons">
                  <twig:Austral:Button htmlTag="button" type="button" entitled="Cancel" theme="ghost" data-modal-close="" data-confirm-no="" data-modal-autofocus=""/>
                  <twig:Austral:Button htmlTag="button" type="submit" entitled="Confirm" data-confirm-yes=""/>
                </twig:block>
              </twig:Austral:Buttons>
            </form>
          </twig:block>
        </twig:Austral:Modal>
      </div>
    `
  }),
};

export const Button = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <twig:Austral:Button htmlTag="button" type="button" entitled="Delete" color="tertiary" pictoLoad="{{ false }}" data-confirm-url="/demo/delete" data-confirm="Delete this page?" data-confirm-yes="Delete" data-confirm-no="Cancel"/>
        <twig:Austral:Modal modalId="modal-confirm" theme="center" classValue="modal-confirm" hasLoader="{{ false }}" aria-labelledby="modal-confirm-title">
          <twig:block name="content">
            <form method="dialog" data-confirm-form="">
              <twig:Austral:Title htmlTag="h2" size="sm" value="Confirm?" id="modal-confirm-title" data-confirm-title=""/>
              <twig:Austral:Buttons theme="right">
                <twig:block name="buttons">
                  <twig:Austral:Button htmlTag="button" type="button" entitled="Cancel" theme="ghost" data-modal-close="" data-confirm-no="" data-modal-autofocus=""/>
                  <twig:Austral:Button htmlTag="button" type="submit" entitled="Confirm" data-confirm-yes=""/>
                </twig:block>
              </twig:Austral:Buttons>
            </form>
          </twig:block>
        </twig:Austral:Modal>
      </div>
    `
  }),
};
