/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Tag: a neutral tag (a type, a category, a keyword), with an optional picto.
// Card: a header (title, actions) and a body, collapsible (collapse.js).
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    template: twig`
      <div class="section-container section-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Card id="{{ id }}" title="{{ title }}" titleTag="{{ titleTag }}" collapsible="{{ collapsible }}" open="{{ open }}">
          ${args.actions ? `<twig:block name="actions">
            <twig:Austral:Button htmlTag="button" type="button" theme="ghost" size="sm" hideEntitled="{{ true }}" isInternal="{{ false }}" entitled="Duplicate">
              <twig:block name="picto"><twig:Austral:Picto name="austral-picto/copy"/></twig:block>
            </twig:Austral:Button>
            <twig:Austral:Button htmlTag="button" type="button" theme="ghost" color="tertiary" size="sm" hideEntitled="{{ true }}" isInternal="{{ false }}" entitled="Delete">
              <twig:block name="picto"><twig:Austral:Picto name="austral-picto/trash"/></twig:block>
            </twig:Austral:Button>
          </twig:block>` : ''}
          <twig:block name="content">
            <twig:Austral:Text value="{{ content }}"/>
          </twig:block>
        </twig:Austral:Card>
      </div>
    `
  })
};

const argTypes = {
  sectionTheme: {
    name: 'Section color theme',
    description: 'Change the area color',
    options: ['section-theme-primary', 'section-theme-secondary'],
    control: {type: 'select', required: true},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'section-theme-primary'}}
  },
  id: {
    name: 'Id',
    description: 'Id of the card, its body `<id>-body` (generated for a collapsible card)',
    control: {type: 'text'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'null'}}
  },
  title: {
    name: 'Title',
    description: 'The title (escaped), an Austral:Title',
    control: {type: 'text'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'null'}}
  },
  titleTag: {
    name: 'Title tag',
    description: 'Tag of the title',
    options: ['h2', 'h3', 'h4', 'h5', 'h6', 'span'],
    control: {type: 'select', required: true},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'h3'}}
  },
  collapsible: {
    name: 'Collapsible',
    description: 'The body opens and closes (toggle: an icon-only Austral:Button)',
    control: {type: 'boolean'},
    table: {type: {summary: 'boolean'}, defaultValue: {summary: 'false'}}
  },
  open: {
    name: 'Open',
    description: 'Open by default (collapsible)',
    control: {type: 'boolean'},
    table: {type: {summary: 'boolean'}, defaultValue: {summary: 'true'}}
  },
  actions: {
    name: 'Actions',
    description: 'Buttons in the block actions (Storybook only)',
    control: {type: 'boolean'},
  },
  content: {
    name: 'Content',
    description: 'Text in the block content (Storybook only)',
    control: {type: 'text'},
  },
};

const args = {
  sectionTheme: "section-theme-primary",
  id: "card-default",
  title: "A card",
  titleTag: "h3",
  collapsible: true,
  open: true,
  actions: true,
  content: "Its content: fields, texts, a list...",
};

export const Default = {
  tags:     ['autodocs', '!dev'],
  argTypes: argTypes,
  args:     args,
};

export const HeaderAndNested = {
  argTypes: {sectionTheme: argTypes.sectionTheme},
  args:     {sectionTheme: "section-theme-primary"},
  render:   () => ({
    template: twig`
      <div class="section-container section-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Card id="card-closed" collapsible="{{ true }}" open="{{ false }}">
          <twig:block name="header">
            <twig:Austral:Tag value="Group" size="sm"><twig:block name="picto"><twig:Austral:Picto name="austral-picto/layout"/></twig:block></twig:Austral:Tag>
            <twig:Austral:Text value="A header of its own, closed by default"/>
          </twig:block>
          <twig:block name="content">
            <twig:Austral:Card id="card-nested" title="A card in the card" titleTag="h4" collapsible="{{ true }}">
              <twig:block name="content">
                <twig:Austral:Text value="It keeps its own state."/>
              </twig:block>
            </twig:Austral:Card>
          </twig:block>
        </twig:Austral:Card>
      </div>
    `
  }),
};
