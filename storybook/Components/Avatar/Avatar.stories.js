/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Breadcrumb: Austral:Breadcrumb, the path to the current page.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

const argTypes = {
  sectionTheme: {
    name: 'Section color theme',
    description: 'Change the area color',
    options: ['section-theme-primary', 'section-theme-secondary'],
    control: {type: 'select', required: true},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'section-theme-primary'}
    }
  },
  size: {
    name: 'Size',
    description: 'Size of the avatar',
    options: ['lg', 'md', 'sm', 'xs'],
    control: {type: 'radio', required: true},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'md'}
    }
  },
  theme: {
    name: 'Theme',
    description: 'Theme of the avatar',
    options: ['light', 'dark'],
    control: {type: 'radio', required: true},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'light'}
    }
  },
};

const args = {
  sectionTheme: "section-theme-primary",
  name: "John Doe",
  initial: "JD",
  image: "",
  size: "md",
  backgroundColor: "",
  theme: "light",
};

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  argTypes,
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Avatar
          name="{{ name }}"
          theme="{{ theme }}"
          initial="{{ initial }}"
          image="{{ image }}"
          size="{{ size }}"
          backgroundColor="{{ backgroundColor }}"
        ></twig:Austral:Avatar>
      </div>
      `
  }),
};

export const Default = {
  args: args
};

export const WithColor = {
  args:     {...args, backgroundColor: "#0b5394"},
};

export const DefaultWithImage = {
  args:     {...args, image: "/bundles/australdesign/images/avatar.png"},
};
