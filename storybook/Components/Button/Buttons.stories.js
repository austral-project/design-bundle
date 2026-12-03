/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// stories/Buttons.stories.js
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    tags: ['autodocs'],
    template: twig`
      <twig:Austral:Buttons theme="{{ theme }}" direction="{{ direction }}">
        <twig:block name="buttons">
          <twig:Austral:Button
            htmlTag="{{ buttons[0].htmlTag }}"
            entitled="{{ buttons[0].entitled }}"
            title="{{ buttons[0].title }}"
            href="{{ buttons[0].href }}"
            size="{{ buttons[0].size }}"
            align="{{ buttons[0].align }}"
            target="{{ buttons[0].target }}"
            theme="{{ buttons[0].theme }}"
            disabled="{{ buttons[0].disabled }}"
            full="{{ buttons[0].full }}"
            hideEntitled="{{ buttons[0].hideEntitled }}"
            additional="{{ buttons[0].additional }}"
          >
            ${args.buttons[0].picto ? '<twig:block name="picto"><twig:Austral:Picto name="'+args.buttons[0].picto+'" /></twig:block>' : ''}
            ${args.buttons[0].pictoRight ? '<twig:block name="pictoRight"><twig:Austral:Picto name="'+args.buttons[0].pictoRight+'"/></twig:block>' : ''}
          </twig:Austral:Button>
          <twig:Austral:Button
            htmlTag="{{ buttons[1].htmlTag }}"
            entitled="{{ buttons[1].entitled }}"
            title="{{ buttons[1].title }}"
            href="{{ buttons[1].href }}"
            size="{{ buttons[1].size }}"
            align="{{ buttons[1].align }}"
            target="{{ buttons[1].target }}"
            theme="{{ buttons[1].theme }}"
            disabled="{{ buttons[1].disabled }}"
            full="{{ buttons[1].full }}"
            hideEntitled="{{ buttons[1].hideEntitled }}"
            additional="{{ buttons[1].additional }}"
          >
            ${args.buttons[1].picto ? '<twig:block name="picto"><twig:Austral:Picto name="'+args.buttons[1].picto+'" /></twig:block>' : ''}
            ${args.buttons[1].pictoRight ? '<twig:block name="pictoRight"><twig:Austral:Picto name="'+args.buttons[1].pictoRight+'"/></twig:block>' : ''}
          </twig:Austral:Button>
        </twig:block>
      </twig:Austral:Buttons>
    `
  })
};

const argTypes = {
  theme: {
    name: 'Theme buttons',
    description: 'Theme value',
    options: ['left', 'center', 'right', 'full'],
    control: {type: 'select', required: true},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: ''}
    }
  },
  direction: {
    name: 'Direction buttons',
    description: 'Direction value',
    options: ["row", "columns"],
    control: {type: 'select', required: true},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: ''}
    }
  },
};

const args = {
  theme:  "left",
  direction:  "row",
  buttons: [
    {
      htmlTag: "button",
      entitled: "Button CTA",
      additional: "",
      title: "",
      href: null,
      size: "md",
      align: "extended",
      target: "",
      theme: "solid",
      color: "primary",
      disabled: false,
      full: false,
      hideEntitled: false,
      picto: "",
      pictoRight: "",
    },
    {
      htmlTag: "button",
      entitled: "Button CTA 2",
      additional: "",
      title: "",
      href: null,
      size: "md",
      align: "extended",
      target: "",
      theme: "solid",
      color: "primary",
      disabled: false,
      full: false,
      hideEntitled: false,
      picto: "",
      pictoRight: "",
    }
  ]
};

export const Default = {
  tags:     ['autodocs', '!dev'],
  argTypes: argTypes,
  args: args
};
