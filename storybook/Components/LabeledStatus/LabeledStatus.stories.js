/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Labeled status: a frame in two parts, a label (a link with href) and the status of what it names (block content).
// The links are disabled in Storybook.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
};

export const Default = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo" style="display: flex; gap: 1rem; flex-wrap: wrap;">
          <twig:Austral:LabeledStatus label="www" role="group" aria-label="www.austral.test">
            <twig:Austral:Status status="success" value="Online"/>
          </twig:Austral:LabeledStatus>
          <twig:Austral:LabeledStatus label="docs" role="group" aria-label="www.austral-docs.test">
            <twig:Austral:Status status="error" value="Offline"/>
          </twig:Austral:LabeledStatus>
        </div>
      </div>
    `
  }),
};

// The languages of an element in a list, two by line: the code opens the form in the language, the status of the
// element in this language is changed by its arrow (Austral:SelectStatus); a language without translation is a button
// that creates it
export const Languages = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo" style="display: grid; grid-template-columns: repeat(2, 18rem); gap: .4rem; min-height: 22rem;">
          <twig:Austral:LabeledStatus label="FR" href="#" hrefLabel="French: Published, edit the translation" role="group" aria-label="French">
            <twig:Austral:SelectStatus id="story-labeled-status-fr" choices="{{ [
              {label: 'Published', value: 'published', status: 'success', url: '/demo/status/published', current: true},
              {label: 'Draft', value: 'draft', status: 'warning', url: '/demo/status/draft'},
            ] }}"/>
          </twig:Austral:LabeledStatus>
          <twig:Austral:LabeledStatus label="EN" role="group" aria-label="English">
            <twig:Austral:Status htmlTag="button" value="Create" aria-label="English: no translation, create it">
              <twig:block name="picto"><twig:Austral:Picto name="austral-picto/plus" size="sm"/></twig:block>
            </twig:Austral:Status>
          </twig:Austral:LabeledStatus>
          <twig:Austral:LabeledStatus label="DE" href="#" hrefLabel="German: Draft, edit the translation" role="group" aria-label="German">
            <twig:Austral:SelectStatus id="story-labeled-status-de" choices="{{ [
              {label: 'Published', value: 'published', status: 'success', url: '/demo/status/published'},
              {label: 'Draft', value: 'draft', status: 'warning', url: '/demo/status/draft', current: true},
            ] }}"/>
          </twig:Austral:LabeledStatus>
          <twig:Austral:LabeledStatus label="ES" role="group" aria-label="Spanish">
            <twig:Austral:Status href="#" value="Not translated" aria-label="Spanish: no translation"/>
          </twig:Austral:LabeledStatus>
        </div>
      </div>
    `
  }),
};
