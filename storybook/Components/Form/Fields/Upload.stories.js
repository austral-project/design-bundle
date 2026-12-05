/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Upload: zone of drop and preview (Austral:Form:Fields:Upload, upload.js), in a row typeField="file".
// field: form.vars.austral of an UploadField (form-bundle); its widget gives the accepted files (shown in the tooltip
// and checked by upload.js) and the current file.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';
import { baseFieldArgTypes, baseFieldArgs, hidden, labelBlock } from './BaseField';

const widget = (values) => ({
  widget: {
    type_file: null,
    max_size: null,
    mime_types: [],
    extensions: [],
    image_sizes: {min_width: null, max_width: null, min_height: null, max_height: null},
    cropper: [],
    file: null,
    ...values,
  },
});

const picture = widget({
  type_file: "picture",
  max_size: 2097152,
  mime_types: ["image/jpeg", "image/png", "image/webp"],
  extensions: ["jpg", "jpeg", "png", "webp"],
  image_sizes: {min_width: 800, max_width: null, min_height: 600, max_height: null},
});

const file = widget({
  type_file: "file",
  max_size: 10485760,
  mime_types: ["application/pdf"],
  extensions: ["pdf"],
});

const argTypes = {
  ...baseFieldArgTypes,
  ...hidden("field", "fieldname", "value", "labelPosition", "beforeValue", "beforeBackground", "afterValue", "afterBackground"),
};

const args = {
  ...baseFieldArgs,
  id: "upload",
  name: "upload",
  label: "Picture",
  field: picture,
  fieldname: "image",
};

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" name="{{ name }}" typeField="file" required="{{ required }}" disabled="{{ disabled }}" errorValue="{{ errorValue }}" helperValue="{{ helperValue }}">
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Upload field="{{ field }}" fieldname="{{ fieldname }}" type="file" id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}"/>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  })
};

export const Demo = {
  tags:     ['autodocs', '!dev'],
  viewMode: 'docs',
  argTypes: argTypes,
  args:     {...args, id: "upload_demo", name: "upload_demo"},
};

export const Default = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     args,
};

export const File = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "upload_file", name: "upload_file", label: "Programme (PDF)", field: file, fieldname: "file"},
};

export const WithoutRestriction = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "upload_any", name: "upload_any", label: "Document", field: widget({}), fieldname: "document", helperValue: "Any file: no tooltip of informations"},
};

export const WithError = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "upload_error", name: "upload_error", errorValue: "Error message"},
};
