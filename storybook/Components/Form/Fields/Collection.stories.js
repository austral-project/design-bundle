/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Collection: Austral:Form:Fields:Collection in a row typeField="collection", its entries
// Austral:Form:Fields:CollectionEntry. The template of a new entry (its key __name__) is the block prototype of the
// collection (no {% set %}: not allowed in a story), given to collection.js: the buttons "add" add it. The arguments of the story have their own names: in a block of a
// component, a variable named as one of its props (sortable, name...) reads it.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

/**
 * An entry of the collection: a text field "Title".
 *
 * @param {string} key - Key of the entry (__name__ for the template).
 * @param {string} title - Value of the field.
 * @return {string}
 */
const entry = (key, title) => `
  <twig:Austral:Form:Fields:CollectionEntry entryId="${key}" sortable="{{ entriesSortable }}" deletable="{{ entriesDeletable }}"${key === "__name__" ? ' class="init-form"' : ''}>
    <twig:block name="content">
      <twig:Austral:Form:Row tag="div" name="title" typeField="text">
        <twig:block name="label_external"><twig:Austral:Form:Label tag="label" entitled="Title" for="story_items_${key}_title"/></twig:block>
        <twig:block name="field"><twig:Austral:Form:Fields:Input type="text" id="story_items_${key}_title" name="story[items][${key}][title]" value="${title}"/></twig:block>
      </twig:Austral:Form:Row>
    </twig:block>
  </twig:Austral:Form:Fields:CollectionEntry>`;

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" name="items" typeField="collection">
          <twig:block name="label_external"><twig:Austral:Form:Label tag="label" entitled="{{ label }}"/></twig:block>
          <twig:block name="field">
            <twig:Austral:Form:Fields:Collection id="story_items" name="items" sortable="{{ entriesSortable }}" addLabel="{{ addEntryLabel ?: null }}" hasEntries="{{ true }}" embedded="{{ embedded }}">
              <twig:block name="entries">${entry("0", "Homepage")}${entry("1", "News")}</twig:block>
              ${args.withAdd ? `<twig:block name="prototype">${entry("__name__", "")}</twig:block>` : ""}
            </twig:Austral:Form:Fields:Collection>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  })
};

const argTypes = {
  sectionTheme: {
    name: 'Section color theme',
    description: 'Theme of the section around the field',
    options: ['section-theme-primary', 'section-theme-secondary'],
    control: {type: 'select'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'section-theme-primary'}},
  },
  label: {
    name: 'Label',
    description: 'Label of the field (Austral:Form:Row)',
    control: {type: 'text'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'null'}},
  },
  withAdd: {
    name: 'Add',
    description: 'A template of entry is given (templates): the buttons "add" above and below the entries',
    control: {type: 'boolean'},
    table: {type: {summary: 'boolean'}, defaultValue: {summary: false}},
  },
  addEntryLabel: {
    name: 'Add label',
    description: 'Label of the buttons "add" (addLabel; empty: form.collection.add of the domain austral)',
    control: {type: 'text'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'null'}},
  },
  entriesSortable: {
    name: 'Sortable',
    description: 'The entries are sorted by drag and drop (sortable of the collection and of its entries)',
    control: {type: 'boolean'},
    table: {type: {summary: 'boolean'}, defaultValue: {summary: false}},
  },
  entriesDeletable: {
    name: 'Deletable',
    description: 'Each entry has a button that deletes it (deletable of the entries)',
    control: {type: 'boolean'},
    table: {type: {summary: 'boolean'}, defaultValue: {summary: false}},
  },
  embedded: {
    name: 'Embedded',
    description: 'A fixed collection: its entries are part of the parent form, without the box of the collection (embedded)',
    control: {type: 'boolean'},
    table: {type: {summary: 'boolean'}, defaultValue: {summary: false}},
  },
};

const args = {
  sectionTheme: "section-theme-primary",
  label: "Pages",
  withAdd: true,
  addEntryLabel: "Add a page",
  entriesSortable: true,
  entriesDeletable: true,
  embedded: false,
};

export const Default = {
  tags:     ['autodocs', '!dev'],
  argTypes: argTypes,
  args:     args,
};

export const WithoutAdd = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, withAdd: false, entriesSortable: false, entriesDeletable: false},
};

export const Embedded = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, withAdd: false, entriesSortable: false, entriesDeletable: false, embedded: true},
};
