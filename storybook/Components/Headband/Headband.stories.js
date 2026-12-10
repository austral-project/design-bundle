/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Headband: the top bar of a page (Austral:Headband): title, subtitle, picto or image, actions and a line under
// it. Sticky by default: see Components/Sticky.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
};

export const Complete = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo">
          <twig:Austral:Headband title="Pages" subTitle="Content of the website" picto="austral-picto/folder" sticky="{{ false }}">
            <twig:block name="actions">
              <twig:Austral:Button href="#" entitled="Export" theme="outline" size="md"/>
              <twig:Austral:Button href="#" entitled="Create" size="md">
                <twig:block name="picto"><twig:Austral:Picto name="austral-picto/plus"/></twig:block>
              </twig:Austral:Button>
            </twig:block>
          </twig:Austral:Headband>
        </div>
      </div>
    `
  }),
};

export const TitleOnly = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo">
          <twig:Austral:Headband title="Dashboard" sticky="{{ false }}"/>
        </div>
      </div>
    `
  }),
};

export const WithBack = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo">
          <twig:Austral:Headband title="John Doe" subTitle="Users" backUrl="#" sticky="{{ false }}"/>
        </div>
      </div>
    `
  }),
};

export const WithBottom = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo">
          <twig:Austral:Headband title="Edit the page Home" sticky="{{ false }}">
            <twig:block name="actions">
              <twig:Austral:Button htmlTag="button" type="button" entitled="Save" size="md" pictoLoad="{{ false }}"/>
            </twig:block>
            <twig:block name="bottom">
              <twig:Austral:Text size="sm" value="A line under the bar: the languages of the content, a filter..."/>
            </twig:block>
          </twig:Austral:Headband>
        </div>
      </div>
    `
  }),
};
