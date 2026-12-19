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

// The block "fields": the rows edited in the modal of the upload (in the admin, the fields of the modal of the field given
// by the form theme: name of the file and alternative text of entity-file-bundle).
export const WithModalFields = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "upload_fields", name: "upload_fields", field: {widget: {...picture.widget, file: {reel_filename: "lake.jpg", path: {view: null, original: null, download: null, absolute: null}, infos: {extension: "jpg", mime_type: "image/jpeg", size_human: "1.2 MB", image_size: "1920 x 1080"}}}}},
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" name="{{ name }}" typeField="file" required="{{ required }}" disabled="{{ disabled }}">
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Upload field="{{ field }}" fieldname="{{ fieldname }}" type="file" id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}">
              <twig:block name="fields">
                <twig:Austral:Form:Row tag="li" name="imageReelname" typeField="text">
                  <twig:block name="label_external"><twig:Austral:Form:Label tag="label" entitled="File name" for="upload_fields_reelname"/></twig:block>
                  <twig:block name="field"><twig:Austral:Form:Fields:Input type="text" id="upload_fields_reelname" name="imageReelname" value="Lake at dawn.jpg"/></twig:block>
                </twig:Austral:Form:Row>
                <twig:Austral:Form:Row tag="li" name="imageAlt" typeField="text">
                  <twig:block name="label_external"><twig:Austral:Form:Label tag="label" entitled="Alternative text" for="upload_fields_alt"/></twig:block>
                  <twig:block name="field"><twig:Austral:Form:Fields:Input type="text" id="upload_fields_alt" name="imageAlt" value="A lake at dawn"/></twig:block>
                </twig:Austral:Form:Row>
              </twig:block>
            </twig:Austral:Form:Fields:Upload>
          </twig:block>
        </twig:Austral:Form:Row>
      </div>`
  })
};

export const WithError = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "upload_error", name: "upload_error", errorValue: "Error message"},
};
