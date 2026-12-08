/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// List: the component Austral:List (list theme @AustralDesign/list/austral-list.html.twig) rendering the view of a
// list. The demo view below has the shape built by ListViewBuilder of austral/list-bundle (contract in its README),
// written here: the story needs neither list-bundle nor a component of the Storybook project.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

const header = (name, label) => ({name, widget: 'value', label, label_parameters: {}, size: null, align: null, class: null, attr: {}});

const action = (name, label, url, picto, actions = []) => ({
  name,
  widget: actions.length ? 'group' : 'action',
  label,
  label_parameters: {},
  translation_domain: null,
  url,
  tag: url ? 'a' : 'button',
  picto,
  class: null,
  attr: {},
  actions,
});

const row = (list, id, title, status, menu, updated, depth, children = []) => {
  const url = `#page-${id}`;
  const cell = (name, value, widget = 'value', vars = {}) => ({
    name, widget, id: `${list}-${name}-${id}`, value, translate_value: false, class: null, size: null, align: null,
    attr: {}, template: null, template_vars: {}, vars,
  });
  const choice = (value, label, picto) => ({value, label, picto, class: null, style: null, url, current: value === status});

  return {
    key: String(id),
    id: `${list}-row-${id}`,
    item: {id, title},
    depth,
    class: null,
    attr: {},
    url,
    cells: [
      cell('title', title),
      cell('status', status, 'choices', {
        granted: true,
        current_label: status === 'draft' ? 'Draft' : 'Published',
        choices: [choice('draft', 'Draft', null), choice('published', 'Published', 'austral-picto/check')],
      }),
      cell('menu', menu ? 1 : 0, 'switch', {
        checked: menu, on_value: 1, off_value: 0, on_url: url, off_url: url, granted: true, show_label: false,
        on_label: 'In the menu', off_label: 'Not in the menu', title: null, summary: null, pictos: {on: null, off: null},
        style: null, reload: `${list}-menu-${id}`,
      }),
      cell('updated', updated.split('-').reverse().join('/'), 'date', {datetime: updated}),
    ],
    actions: [
      action('more', 'More actions', null, null, [
        action('preview', 'Preview', url, 'austral-picto/eye'),
        action('edit', 'Edit', url, 'austral-picto/edit'),
        action('duplicate', 'Duplicate', url, 'austral-picto/copy'),
        action('delete', 'Delete', url, 'austral-picto/trash')
      ]),
    ],
    children,
  };
};

const pagination = (page, nbPages) => {
  const url = (number) => `#list-page-${number}`;
  const pages = Array.from({length: nbPages}, (value, index) => ({number: index + 1, url: url(index + 1), current: index + 1 === page}));

  return {
    page, per_page: 4, total: nbPages * 4, nb_pages: nbPages,
    first_url: url(1), previous_url: url(page - 1), next_url: url(page + 1), last_url: url(nbPages),
    pages,
  };
};

// The view of a list of demo pages (layout "table" or "list"), empty with empty = true
const demoList = (layout, empty = false) => {
  const name = `storybook-list-${layout}${empty ? '-empty' : ''}`;
  const rows = empty ? [] : [
    row(name, 1, 'Home', 'published', true, '2026-11-28', 0, [
      row(name, 5, 'News', 'published', true, '2026-11-20', 1, [row(name, 7, 'A first news', 'draft', false, '2026-11-19', 2)]),
      row(name, 6, 'Events', 'draft', false, '2026-11-02', 1),
    ]),
    row(name, 2, 'About us', 'published', true, '2026-10-14', 0),
    row(name, 3, 'Contact', 'draft', false, '2026-09-30', 0),
    row(name, 4, 'Legal notice', 'published', false, '2026-06-01', 0),
  ];

  return {
    name,
    layout,
    translation_domain: null,
    attr: {},
    empty_message: 'Nothing to display',
    headers: [header('title', 'Title'), header('status', 'Status'), header('menu', 'In the menu'), header('updated', 'Updated')],
    rows,
    actions: [action('create', 'Add', '#create', 'austral-picto/plus'), action('export', 'Export', '#export', 'austral-picto/download')],
    has_row_actions: true,
    pagination: empty ? null : pagination(2, 11),
  };
};

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
  // The view is not an argument to edit in the controls
  argTypes: {list: {table: {disable: true}}},
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo">
          <twig:Austral:List list="{{ list }}"/>
        </div>
      </div>
    `
  }),
};

export const Table = {
  args: {list: demoList('table')},
};

export const List = {
  args: {list: demoList('list')},
};

export const Empty = {
  args: {list: demoList('table', true)},
};
