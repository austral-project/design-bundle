/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Tag: a neutral tag (a type, a category, a keyword), with an optional picto.
// Tiles: squares linking to a page (children of a module, variants, modules of a dashboard), as in 3.1, or buttons.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    template: twig`
      <div class="section-container section-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Tiles htmlTag="{{ htmlTag }}" size="{{ size }}" theme="{{ theme }}" pictoBackground="{{ pictoBackground }}" tiles="{{ ${JSON.stringify(args.tiles ?? [], null, 1).replace(/"/g, "'")} }}"/>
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
  htmlTag: {
    name: 'Html Tag',
    description: 'a: links; button: buttons (choices handled by a script, attributes data-*, draggable)',
    options: ['a', 'button'],
    control: {type: 'radio', required: true},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'a'}}
  },
  size: {
    name: 'Size',
    description: 'Size of the tiles: width, spacing, pictos, images and title (xs: a picto only, the title visually hidden and in the attribute title)',
    options: ['xs', 'sm', 'md', 'lg'],
    control: {type: 'radio', required: true},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'md'}}
  },
  theme: {
    name: 'Theme',
    description: 'soft: the color of their position; outline: neutral, a border and a radius, a neutral picto',
    options: ['soft', 'outline'],
    control: {type: 'radio', required: true},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'soft'}}
  },
  pictoBackground: {
    name: 'Picto background',
    description: 'A picto of the design system on its coloured square (true) or alone, in the color of the titles (false)',
    control: {type: 'boolean'},
    table: {type: {summary: 'boolean'}, defaultValue: {summary: 'true'}}
  },
  tiles: {
    name: 'Tiles',
    description: 'The tiles: entitled, url, picto, image, color (1 to 6), keyname, attributes',
    control: {type: 'object'},
    table: {type: {summary: 'array'}, defaultValue: {summary: '[]'}}
  },
};

const args = {
  sectionTheme: "section-theme-primary",
  htmlTag: "a",
  size: "md",
  theme: "soft",
  pictoBackground: true,
  tiles: [
    {entitled: "Redirections", url: "#", picto: "link"},
    {entitled: "SEO optimisation", url: "#", picto: "target"},
    {entitled: "Users", url: "#", picto: "user"},
    {entitled: "A picto of the design system", url: "#", picto: "austral-picto/user"},
    {entitled: "A given color", url: "#", picto: "domain", color: 5},
  ],
};

export const Default = {
  tags:     ['autodocs', '!dev'],
  argTypes: argTypes,
  args:     args,
};

// The three sizes in the two themes, with illustrations and a picto of the design system
export const SizesAndThemes = {
  argTypes: {sectionTheme: argTypes.sectionTheme},
  args:     {sectionTheme: "section-theme-primary"},
  render: () => ({
    template: twig`
      <div class="section-container {{ sectionTheme }}">
        ${["soft", "outline"].flatMap((theme) => ["sm", "md", "lg"].map((size) => `
        <div class="section-storybook-demo">
          <twig:Austral:Title htmlTag="h3" size="sm" value="${theme} ${size}"/>
          <twig:Austral:Tiles size="${size}" theme="${theme}" tiles="{{ [
            {entitled: 'Redirections', url: '#', picto: 'link'},
            {entitled: 'A picto of the design system', url: '#', picto: 'austral-picto/user'},
            {entitled: 'Statistics', url: '#', picto: 'stats'},
          ] }}"/>
        </div>`)).join("")}
      </div>
    `
  }),
};

export const Illustrations = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo">
          <twig:Austral:Tiles tiles="{{ [
            {entitled: 'Redirections', url: '#', picto: 'link'},
            {entitled: 'SEO optimisation', url: '#', picto: 'target'},
            {entitled: 'Urls in conflict', url: '#', picto: 'warning'},
            {entitled: 'Users', url: '#', picto: 'user'},
            {entitled: 'Emails', url: '#', picto: 'email'},
            {entitled: 'Statistics', url: '#', picto: 'stats'},
            {entitled: 'No picto', url: '#'},
          ] }}"/>
        </div>
      </div>
    `
  }),
};

export const ImageAndPicto = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo">
          <twig:Austral:Tiles tiles="{{ [
            {entitled: 'A picto of the design system', url: '#', picto: 'austral-picto/user'},
            {entitled: 'A given color', url: '#', picto: 'domain', color: 5},
          ] }}"/>
        </div>
      </div>
    `
  }),
};

// Size xs: tiles of a picto only (e.g. a library of pictos), as many by row as the width allows
export const PictoOnly = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo">
          <twig:Austral:Tiles htmlTag="button" size="xs" pictoBackground="{{ false }}" theme="outline" tiles="{{ [
            ${["user", "cog", "home", "edit", "trash", "search", "star", "link", "image", "text", "layout", "lock", "mail", "folder", "calendar", "download", "upload", "copy", "plus", "cross"].map((name) => `{entitled: '${name}', picto: 'austral-picto/${name}', attributes: {'data-value': 'austral-picto/${name}'} }`).join(",\n            ")}
          ] }}"/>
        </div>
      </div>
    `
  }),
};

export const Buttons = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo">
          <twig:Austral:Tiles htmlTag="button" tiles="{{ [
            {entitled: 'Title', picto: 'austral-picto/text', attributes: {'data-type': 'title'} },
            {entitled: 'Image', picto: 'austral-picto/image', attributes: {'data-type': 'image', draggable: 'true'} },
            {entitled: 'Group', picto: 'austral-picto/layout', attributes: {'data-type': 'group'} },
          ] }}"/>
        </div>
      </div>
    `
  }),
};

export const Values = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo">
          <twig:Austral:Tiles tiles="{{ [
            {entitled: 'Urls accessibles', url: '#', picto: 'link', value: 15, color: 4},
            {entitled: 'Url privée', picto: 'link', value: 0, color: 5},
          ] }}"/>
        </div>
      </div>
    `
  }),
};

export const Texts = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="section-storybook-demo">
          <twig:Austral:Tiles size="lg" theme="outline" tiles="{{ [
            {entitled: 'Users', url: '#', picto: 'austral-picto/user', text: 'The accounts, their groups and their rights.'},
            {entitled: 'Search', url: '#', picto: 'austral-picto/search', text: 'Finds a page from a word of its title or of its text, in every language of the site.'},
            {entitled: 'Trash', url: '#', picto: 'austral-picto/trash'},
          ] }}"/>
        </div>
      </div>
    `
  }),
};
