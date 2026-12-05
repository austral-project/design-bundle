/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Buttons: a group of buttons (Austral:Buttons), its alignment (theme) and its direction. The buttons are given by
// children (the options of Austral:Button), or in the block buttons.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

const argTypes = {
  theme: {
    name: 'Alignment',
    description: 'Alignment of the buttons',
    options: ['left', 'center', 'right', 'full'],
    control: {type: 'select'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'left'}},
  },
  direction: {
    name: 'Direction',
    description: 'row: side by side; columns: one under the other',
    options: ['row', 'columns'],
    control: {type: 'select'},
    table: {type: {summary: 'string'}, defaultValue: {summary: 'row'}},
  },
  buttons: {
    name: 'Buttons',
    description: 'Options of each Austral:Button (htmlTag, entitled, theme, color, size...)',
    control: {type: 'object'},
  },
};

const args = {
  theme: "left",
  direction: "row",
  buttons: [
    {htmlTag: "button", entitled: "Save", theme: "solid", color: "primary", size: "md"},
    {htmlTag: "button", entitled: "Cancel", theme: "outline", color: "primary", size: "md"},
  ],
};

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: () => ({
    template: twig`
      <div class="section-container section-storybook-demo">
        <twig:Austral:Buttons theme="{{ theme }}" direction="{{ direction }}" children="{{ buttons }}"/>
      </div>`
  })
};

export const Default = {
  tags:     ['autodocs', '!dev'],
  argTypes: argTypes,
  args:     args,
};

export const Center = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, theme: "center"},
};

export const Columns = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, direction: "columns"},
};
