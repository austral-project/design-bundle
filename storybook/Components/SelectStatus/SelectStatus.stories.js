/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Select status: the current value in the colors of its status and the menu of the choices to change it
// (select-status.js). A choice with confirm opens the confirmation modal (the markup of
// @AustralDesign/components/modal/confirm.html.twig: include() is not allowed in a story). The links are disabled in
// Storybook.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
};

export const Default = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo" style="min-height: 22rem;">
          <twig:Austral:SelectStatus id="story-select-status" choices="{{ [
            {label: 'Published', value: 'published', status: 'success', url: '/demo/status/published'},
            {label: 'Draft', value: 'draft', status: 'warning', url: '/demo/status/draft', current: true},
            {label: 'In review', value: 'review', status: 'info', url: '/demo/status/review', picto: 'austral-picto/eye'},
            {label: 'Archived', value: 'archived'},
          ] }}"/>
        </div>
      </div>
    `
  }),
};

export const WithConfirmation = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo" style="min-height: 22rem;">
          <twig:Austral:SelectStatus id="story-select-status-confirm" method="post" choices="{{ [
            {label: 'Published', value: 'published', status: 'success', url: '/demo/status/published', current: true},
            {label: 'Draft', value: 'draft', status: 'warning', url: '/demo/status/draft'},
            {label: 'Unpublished', value: 'unpublished', status: 'neutral', url: '/demo/status/unpublished', confirm: true},
          ] }}"/>
        </div>
        <twig:Austral:Modal modalId="modal-confirm" theme="center" classValue="modal-confirm" hasLoader="{{ false }}" aria-labelledby="modal-confirm-title">
          <twig:block name="content">
            <form method="dialog" data-confirm-form="">
              <twig:Austral:Title htmlTag="h2" size="sm" value="Confirm?" id="modal-confirm-title" data-confirm-title=""/>
              <twig:Austral:Text value="" class="modal-confirm-text" data-confirm-text="" hidden/>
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

export const ReadOnly = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo" style="display: flex; gap: 1rem; flex-wrap: wrap;">
          <twig:Austral:SelectStatus id="story-select-status-success" currentValue="published" choices="{{ [
            {label: 'Published', value: 'published', status: 'success'},
          ] }}"/>
          <twig:Austral:SelectStatus id="story-select-status-error" currentValue="error" choices="{{ [
            {label: 'Error', value: 'error', status: 'error'},
          ] }}"/>
          <twig:Austral:SelectStatus id="story-select-status-neutral" editable="{{ false }}" currentValue="disabled" choices="{{ [
            {label: 'Disabled', value: 'disabled', url: '/demo/status/disabled'},
            {label: 'Enabled', value: 'enabled', status: 'success', url: '/demo/status/enabled'},
          ] }}"/>
        </div>
      </div>
    `
  }),
};

// The current value is a link (href) shown with a text of its own (text, e.g. the code of a language), the button holds
// the arrow only: the languages of an element in a list, each one in the colors of its status
export const WithLink = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo" style="display: flex; gap: 1rem; flex-wrap: wrap; min-height: 22rem;">
          <twig:Austral:SelectStatus id="story-select-status-link-en" href="#" text="EN" hrefLabel="English: edit (Published)" choices="{{ [
            {label: 'Published', value: 'published', status: 'success', url: '/demo/status/published', current: true},
            {label: 'Draft', value: 'draft', status: 'warning', url: '/demo/status/draft'},
          ] }}"/>
          <twig:Austral:SelectStatus id="story-select-status-link-fr" href="#" text="FR" hrefLabel="French: edit (Draft)" choices="{{ [
            {label: 'Published', value: 'published', status: 'success', url: '/demo/status/published'},
            {label: 'Draft', value: 'draft', status: 'warning', url: '/demo/status/draft', current: true},
          ] }}"/>
          <twig:Austral:SelectStatus id="story-select-status-link-de" href="#" text="DE" hrefLabel="German: edit"/>
        </div>
      </div>
    `
  }),
};
