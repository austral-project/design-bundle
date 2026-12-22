/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Tag: a neutral tag (a type, a category, a keyword), with an optional picto.
// Aside: a side panel (aside.js), opened by its buttons [data-aside-container].
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    template: twig`
      <div class="section-container section-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Button htmlTag="button" type="button" isInternal="{{ false }}" entitled="Open the panel" data-aside-container="#{{ id }}"/>
        <twig:Austral:Aside id="{{ id }}" title="{{ title }}" titleTag="{{ titleTag }}" position="{{ position }}" docked="{{ docked }}" closable="{{ closable }}" class="{{ size }} {{ dark ? 'dark' : '' }}">
          <twig:block name="content">
            <twig:Austral:Text value="{{ content }}"/>
          </twig:block>
          ${args.footer ? `<twig:block name="footer">
            <twig:Austral:Button htmlTag="button" type="button" isInternal="{{ false }}" entitled="Done" data-aside-close=""/>
          </twig:block>` : ''}
        </twig:Austral:Aside>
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
    description: 'Id of the panel (required), opened by `[data-aside-container="#<id>"]`',
    control: {type: 'text'},
    table: {type: {summary: 'string'}}
  },
  title: {
    name: 'Title',
    description: 'The title (escaped), label of the dialog',
    control: {type: 'text'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'null'}}
  },
  titleTag: {
    name: 'Title tag',
    description: 'Tag of the title',
    options: ['h2', 'h3', 'h4', 'h5', 'h6', 'span'],
    control: {type: 'select', required: true},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'h2'}}
  },
  position: {
    name: 'Position',
    description: 'Side of the panel',
    options: ['left', 'right'],
    control: {type: 'radio', required: true},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'left'}}
  },
  docked: {
    name: 'Docked',
    description: 'From 1440px ($breakpoints-aside-docked), a column of the page; the panel below',
    control: {type: 'boolean'},
    table: {type: {summary: 'boolean'}, defaultValue: {summary: 'false'}}
  },
  closable: {
    name: 'Closable',
    description: 'The close button (icon-only Austral:Button)',
    control: {type: 'boolean'},
    table: {type: {summary: 'boolean'}, defaultValue: {summary: 'true'}}
  },
  size: {
    name: 'Size (class)',
    description: 'Width of the panel',
    options: ['', 'size-md', 'size-lg'],
    control: {type: 'select', required: false},
    table: {type: {summary: 'string'}, defaultValue: {summary: "''"}}
  },
  dark: {
    name: 'Dark (class)',
    description: 'Dark colors',
    control: {type: 'boolean'},
  },
  footer: {
    name: 'Footer',
    description: 'A button in the block footer (Storybook only)',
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
  id: "aside-default",
  title: "Add a block",
  titleTag: "h2",
  position: "right",
  closable: true,
  docked: false,
  size: "",
  dark: false,
  footer: true,
  content: "The content of the panel: fields, tiles, a list...",
};

export const Default = {
  tags:     ['autodocs', '!dev'],
  argTypes: argTypes,
  args:     args,
};

export const Left = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <twig:Austral:Button htmlTag="button" type="button" entitled="Panel on the left" data-aside-container="#aside-left"/>
        <div id="aside-left" class="aside-container" data-aside="">
          <twig:Austral:Button htmlTag="button" type="button" entitled="Close" theme="ghost" hideEntitled="{{ true }}" class="aside-close" data-aside-close="">
            <twig:block name="picto"><twig:Austral:Picto name="austral-picto/cross"/></twig:block>
          </twig:Austral:Button>
          <twig:Austral:Title htmlTag="h2" value="Panel on the left" text="Filters, a menu, details..."/>
        </div>
      </div>
    `
  }),
};

export const Right = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <twig:Austral:Button htmlTag="button" type="button" entitled="Panel on the right" data-aside-container="#aside-right"/>
        <div id="aside-right" class="aside-container right" data-aside="">
          <twig:Austral:Button htmlTag="button" type="button" entitled="Close" theme="ghost" hideEntitled="{{ true }}" class="aside-close" data-aside-close="">
            <twig:block name="picto"><twig:Austral:Picto name="austral-picto/cross"/></twig:block>
          </twig:Austral:Button>
          <twig:Austral:Title htmlTag="h2" value="Panel on the right" text="Filters, a menu, details..."/>
        </div>
      </div>
    `
  }),
};

export const Docked = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="flex">
          <div>
            <twig:Austral:Button htmlTag="button" type="button" entitled="Filters (below 1440px)" data-aside-container="#aside-docked"/>
            <twig:Austral:Text value="The content of the page. From 1440px the panel is a column on its right, always visible."/>
          </div>
          <twig:Austral:Aside id="aside-docked" title="Filters" position="right" docked="{{ true }}">
            <twig:block name="content">
              <twig:Austral:Text value="The fields of the filters."/>
            </twig:block>
          </twig:Austral:Aside>
        </div>
      </div>
    `
  }),
};
