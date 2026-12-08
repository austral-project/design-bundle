/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Filter: the component Austral:Filter (filter theme @AustralDesign/filter/austral-filter.html.twig) rendering the
// view of a group of filters. The demo view below has the shape built by FilterViewBuilder of austral/filter-bundle
// (contract in its README), written here without its FormView: the fields are given in the block "fields", with the
// form components of the design system.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

const active = (filter, label, value, translateValue = false) => ({
  filter,
  fields: [filter],
  label,
  label_parameters: {},
  value,
  translate_value: translateValue,
  remove_url: '#remove-' + filter,
});

const demoFilter = (values) => ({
  name: 'default',
  id: 'pages-filter-default',
  label: 'Filter the pages',
  translation_domain: 'austral',
  form: null,
  action: '#filter',
  preserved: [{name: 'sort', value: 'title'}],
  active: values ? [active('search', 'Search', 'news'), active('status', 'Status', ['Draft', 'Published'])] : [],
  has_values: values,
  clear_url: '#clear',
});

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
  // The view is not an argument to edit in the controls
  argTypes: {filter: {table: {disable: true}}},
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo">
          <twig:Austral:Filter filter="{{ filter }}">
            <twig:block name="fields">
              <twig:Austral:Form:Row typeField="text" name="filters-default-search">
                <twig:block name="label_external"><twig:Austral:Form:Label tag="label" entitled="Search" for="filters-default-search"/></twig:block>
                <twig:block name="field"><twig:Austral:Form:Fields:Input type="search" id="filters-default-search" name="filters[default][search]"/></twig:block>
              </twig:Austral:Form:Row>
            </twig:block>
          </twig:Austral:Filter>
        </div>
      </div>
    `
  }),
};

export const Default = {
  args: {filter: demoFilter(false)},
};

export const ActiveValues = {
  args: {filter: demoFilter(true)},
};
