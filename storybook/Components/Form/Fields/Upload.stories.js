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

// Croppers (widget "cropper" of an UploadField, from the croppers of entity-file-bundle): the picture is cropped in the
// modal, a tab by cropper. The inputs cropperData and generateCropperByKey of entity-file-bundle are beside the field
// (its name, [image] replaced); cropper.js writes them at each change. Under the preview, a card by cropper: the result
// of the cropping of "desktop" (16:9 in the picture of 1350 x 1800 px, in cropperData), the frame "Crop" for "mobile";
// a click opens the modal on its tab.
const croppers = [
  {key: "desktop", name: "Desktop", ratio: "16/9", picto: "austral-picto/monitor", aspect_ratio: 16 / 9},
  {key: "mobile", name: "Mobile", ratio: null, picto: "austral-picto/smartphone", aspect_ratio: null},
];

export const WithCroppers = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "upload_crop_image", name: "upload_crop[image]", field: {widget: {...picture.widget, cropper: croppers, file: {reel_filename: "austral.jpg", path: {view: "/bundles/australdesign/images/austral.jpg", original: "/bundles/australdesign/images/austral.jpg", download: null, absolute: null}, infos: {extension: "jpg", mime_type: "image/jpeg", size_human: "120 KB", image_size: null}}}}},
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Form:Row tag="div" name="{{ name }}" typeField="file" required="{{ required }}" disabled="{{ disabled }}">
          ${labelBlock(args)}
          <twig:block name="field">
            <twig:Austral:Form:Fields:Upload field="{{ field }}" fieldname="{{ fieldname }}" type="file" id="{{ id }}" name="{{ name }}" required="{{ required }}" disabled="{{ disabled }}"/>
          </twig:block>
        </twig:Austral:Form:Row>
        <input type="hidden" name="upload_crop[cropperData]" value='{"image":{"desktop":{"data":{"x":0,"y":520,"width":1350,"height":759},"imageData":{"naturalWidth":1350,"naturalHeight":1800},"ratio":null}}}' data-cropper-data="" autocomplete="off"/>
        <input type="hidden" name="upload_crop[generateCropperByKey]" value="{}" data-cropper-key-generate="" autocomplete="off"/>
      </div>`
  })
};

export const WithError = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     {...args, id: "upload_error", name: "upload_error", errorValue: "Error message"},
};
