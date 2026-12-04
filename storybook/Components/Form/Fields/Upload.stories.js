/*
 * This file is part of the Austral Form Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// stories/Upload.stories.js
import { twig } from '@sensiolabs/storybook-symfony-webpack5';
import { baseFieldArgTypes } from './BaseField';

const argTypes = {
  ...baseFieldArgTypes,
};

const args = {
  sectionTheme: "section-theme-primary",
  id: "upload_demo",
  name: "upload_demo",
  labelPosition: "external",
  label: "Upload",
  disabled: false,
  required: false,
  value: "",
  before: "",
  after: "",
  helper: "",
  errorValue: "",
};

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
      </div>`
  })
};

export const Demo = {
  tags:     ['autodocs', '!dev'],
  viewMode: 'docs',
  argTypes: argTypes,
  args:     args,
};

const argsDefault = {
  sectionTheme: "section-theme-primary",
  id: "upload",
  name: "upload",
  labelPosition: "external",
  label: "Upload",
  disabled: false,
  required: false,
  value: "",
  before: "",
  after: "",
  helper: "",
  errorValue: "",
};

export const Default = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     argsDefault
};

const argsWithError = {
  sectionTheme: "section-theme-primary",
  id: "upload_error",
  name: "upload_error",
  labelPosition: "external",
  label: "Upload",
  disabled: false,
  required: false,
  reverse: false,
  value: "",
  helper: "",
  errorValue: "Error message",
};

export const WithError = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     argsWithError
};
