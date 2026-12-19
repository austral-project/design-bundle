/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Form of an event: all the fields of the design system in fieldsets and groups, with the markup of
// templates/form/austral-layout.html.twig (rows li.field-row, groups li.groups-fields, component Austral:Form:Fieldset).
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

// The section theme is the one of each fieldset (secondary, primary for the settings)
const argTypes = {
  // Data of the fields, not controls
  ...Object.fromEntries(["categories", "cover", "programme", "audiences", "payments", "statuses"].map((name) => [name, {table: {disable: true}}])),
};

/**
 * Choices of a choice list or of a switcher: one input by choice, the same name for radios.
 *
 * @param {string} name
 * @param {Object<string, string>} labels - Value => label.
 * @param {boolean} radio
 * @param {string[]} checked - Values checked.
 * @return {Object[]}
 */
const choices = (name, labels, radio = false, checked = []) => Object.entries(labels).map(([value, label]) => ({
  value: value,
  name: radio ? `event[${name}]` : `event[${name}][${value}]`,
  id: `event_${name}_${value}`,
  label: label,
  checked: checked.includes(value),
}));

const args = {
  categories: [
    {value: "concert", entitled: "Concert", disabled: false},
    {value: "exhibition", entitled: "Exhibition", disabled: false},
    {value: "conference", entitled: "Conference", disabled: false},
    {value: "workshop", entitled: "Workshop", disabled: false},
  ],
  // form.vars.austral of the UploadFields
  cover: {
    widget: {
      type_file: "picture",
      max_size: 2097152,
      mime_types: ["image/jpeg", "image/png", "image/webp"],
      extensions: ["jpg", "jpeg", "png", "webp"],
      image_sizes: {min_width: 1200, max_width: null, min_height: 630, max_height: null},
      cropper: [],
      file: null,
    },
  },
  programme: {
    widget: {
      type_file: "file",
      max_size: 10485760,
      mime_types: ["application/pdf"],
      extensions: ["pdf"],
      image_sizes: {min_width: null, max_width: null, min_height: null, max_height: null},
      cropper: [],
      file: null,
    },
  },
  audiences: choices("audiences", {children: "Children", students: "Students", adults: "Adults", seniors: "Seniors"}, false, ["adults"]),
  payments: choices("payment", {online: "Online", onSite: "On site", free: "Free entry"}, true, ["online"]),
  statuses: choices("status", {draft: "Draft", review: "In review", published: "Published"}, true, ["draft"]),
};

/**
 * A row of the form (li.field-row), its field in the block field.
 *
 * @param {Object} row - name, label, type (typeField), size (col--N), required, helper, before, after (blocks),
 *                       beforeBackground, afterValue, labelInside (label of a checkbox, radio or toggle).
 * @param {string} field - Markup of the field.
 * @return {string}
 */
const row = (row, field) => {
  const attributes = [
    `tag="li"`,
    `name="${row.name}"`,
    `typeField="${row.type ?? "text"}"`,
    row.size ? `class="${row.size}"` : "",
    row.required ? `required="{{ true }}"` : "",
    row.helper ? `helperValue="${row.helper}"` : "",
    row.beforeBackground ? `beforeBackground="{{ true }}"` : "",
        row.afterValue ? `afterValue="${row.afterValue}"` : "",
  ].filter(Boolean).join(" ");
  const label = `<twig:Austral:Form:Label tag="label" entitled="${row.label}" for="event_${row.name}"/>`;
  return `
    <twig:Austral:Form:Row ${attributes}>
      ${row.labelInside ? `<twig:block name="label">${label}</twig:block>` : (row.label ? `<twig:block name="label_external">${label}</twig:block>` : "")}
      <twig:block name="field">${field}</twig:block>
      ${row.before ? `<twig:block name="before">${row.before}</twig:block>` : ""}
      ${row.after ? `<twig:block name="after">${row.after}</twig:block>` : ""}
    </twig:Austral:Form:Row>`;
};

/**
 * An input (text, email, password...) of the form.
 *
 * @param {string} name
 * @param {string} type
 * @param {string} attributes - Other attributes of the input.
 * @return {string}
 */
const input = (name, type = "text", attributes = "") => `<twig:Austral:Form:Fields:Input type="${type}" id="event_${name}" name="event[${name}]" ${attributes}/>`;

/**
 * A group of the form (li.groups-fields).
 *
 * @param {string} name
 * @param {string} classes - Direction, size and style.
 * @param {string} children
 * @param {string|null} label
 * @return {string}
 */
const group = (name, classes, children, label = null) => `
  <li id="event-group-${name}" class="groups-fields ${name} ${classes}">
    ${label ? `<twig:Austral:Title htmlTag="h3" theme="title-3" size="md" value="${label}" class="field-group-entitled"/>` : ""}
    <ul class="fields-rows-container">${children}</ul>
  </li>`;

/**
 * A fieldset of the form.
 *
 * @param {string} name
 * @param {string} label
 * @param {string} content
 * @param {string} options - Other attributes of the component (theme, collapse, open).
 * @return {string}
 */
const fieldset = (name, label, content, options = "") => `
  <twig:Austral:Form:Fieldset id="event-fieldset-${name}" name="${name}" label="${label}" ${options}>
    <twig:block name="content">${content}</twig:block>
  </twig:Austral:Form:Fieldset>`;

const buttonIcon = (picto, entitled, data) => `
  <twig:Austral:Button htmlTag="button" type="button" hideEntitled="{{ true }}" size="sm" theme="link" entitled="${entitled}" ${data}>
    <twig:block name="picto"><twig:Austral:Picto name="austral-picto/${picto}"/></twig:block>
  </twig:Austral:Button>`;

// General information: texts, select, color, URL, summary
const general = fieldset("general", "General information",
  group("title", "group-row auto",
    row({name: "title", label: "Title", required: true}, input("title", "text", `required="{{ true }}"`))
    + row({name: "reference", label: "Reference", size: "col--3", helper: "Internal reference, e.g. EV-2027-014"}, input("reference"))
  )
  + row({name: "subtitle", label: "Subtitle"}, input("subtitle"))
  + group("classification", "group-row auto",
    row({name: "category", label: "Category", type: "choice", required: true, size: "col--6"},
      `<twig:Austral:Form:Fields:Select id="event_category" name="event[category]" required="{{ true }}" choices="{{ categories }}"/>`)
    + row({name: "color", label: "Color of the event", type: "color-picker"},
      input("color", "text", `value="#0569F5" data-colorpicker="" data-colorpicker-options="{}"`))
  )
  + row({name: "website", label: "Website", beforeBackground: true, before: `<twig:Austral:Picto name="austral-picto/globe"/><span class="value">https://</span>`}, input("website"))
  + row({name: "summary", label: "Summary", type: "textarea", helper: "Shown in the lists of events, 300 characters at most"},
    `<twig:Austral:Form:Fields:Textarea id="event_summary" name="event[summary]" maxlength="300"/>`)
);

// Content: the text on the left, the media one under the other on the right (groups in a group)
const content = fieldset("content", "Content",
  group("layout", "group-row auto",
    group("text", "group-column col--8",
      row({name: "description", label: "Description", type: "wysiwyg"},
        `<twig:Austral:Form:Fields:Textarea id="event_description" name="event[description]" data-wysiwyg="true"/>`)
    )
    + group("media", "group-column auto",
      row({name: "cover", label: "Cover picture", type: "file"},
        `<twig:Austral:Form:Fields:Upload field="{{ cover }}" fieldname="image" type="file" id="event_cover" name="event[cover]"/>`)
      + row({name: "programme", label: "Programme", type: "file"},
        `<twig:Austral:Form:Fields:Upload field="{{ programme }}" fieldname="file" type="file" id="event_programme" name="event[programme]"/>`)
    )
  )
);

// Date and place: "When" and "Where" side by side, the times in a row inside "When" (three levels of groups)
const place = fieldset("place", "Date and place",
  group("schedule", "group-row auto",
    group("when", "group-column col--6",
      row({name: "date", label: "Date", type: "datepicker", required: true},
        input("date", "text", `required="{{ true }}" data-datepicker="" data-datepicker-options="{}" inputmode="numeric" maxlength="10"`))
      + group("times", "group-row auto",
        row({name: "start", label: "Start", type: "timepicker", size: "col--6"},
          input("start", "text", `data-timepicker="" data-timepicker-options="{}" inputmode="numeric" maxlength="5"`))
        + row({name: "end", label: "End", type: "timepicker"},
          input("end", "text", `data-timepicker="" data-timepicker-options="{}" inputmode="numeric" maxlength="5"`))
      ),
      "When"
    )
    + group("where", "group-column auto",
      row({name: "address", label: "Address"}, input("address"))
      + row({name: "phone", label: "Phone", type: "phone"},
        input("phone", "tel", `autocomplete="tel" data-phone="event_phone" data-phone-default-country="fr"`)
        + `<input type="hidden" id="event_phoneFull" name="event[phoneFull]" value="" autocomplete="off" data-phone-full="event_phone"/>`
        + `<input type="hidden" id="event_phoneCountry" name="event[phoneCountry]" value="" autocomplete="off" data-phone-country="event_phone"/>`)
      + row({name: "email", label: "Email", type: "email"}, input("email", "email")),
      "Where"
    )
  )
);

// Tickets: price, places, audiences, payment
const tickets = fieldset("tickets", "Tickets",
  group("capacity", "group-row auto",
    row({name: "price", label: "Price", size: "col--6", afterValue: "€"}, input("price", "text", `inputmode="decimal"`))
    + row({name: "places", label: "Places", type: "number",
      before: buttonIcon("minus", "Remove a place", `data-number-subtract=""`),
      after: buttonIcon("plus", "Add a place", `data-number-add=""`)},
      input("places", "text", `value="50" data-number-min="1" inputmode="numeric"`))
  )
  + row({name: "audiences", label: "Audiences", type: "choice-list"},
    `<twig:Austral:Form:Fields:ChoiceList choices="{{ audiences }}" id="event_audiences" name="event[audiences]" type="checkbox"/>`)
  + row({name: "payment", label: "Payment", type: "choice-list"},
    `<twig:Austral:Form:Fields:ChoiceList choices="{{ payments }}" id="event_payment" name="event[payment]" type="radio"/>`)
);

// Settings (primary, collapsible): status, publication and visibility side by side (groups in a card-content group),
// access
const settings = fieldset("settings", "Settings",
  row({name: "status", label: "Status", type: "switcher"},
    `<twig:Austral:Form:Fields:Switcher choices="{{ statuses }}" id="event_status" name="event[status]" theme="solid" size="full"/>`)
  + group("options", "group-row auto card-content",
    group("publication", "group-column col--6",
      row({name: "online", label: "Online", type: "checkbox", labelInside: true},
        `<twig:Austral:Form:Fields:Toggle type="checkbox" id="event_online" name="event[online]"/>`)
      + row({name: "highlighted", label: "Highlighted on the home page", type: "checkbox", labelInside: true},
        `<twig:Austral:Form:Fields:Toggle type="checkbox" id="event_highlighted" name="event[highlighted]"/>`),
      "Publication"
    )
    + group("visibility", "group-column auto",
      row({name: "visibility_public", label: "Public", type: "radio", labelInside: true},
        `<twig:Austral:Form:Fields:Input type="radio" id="event_visibility_public" name="event[visibility]" value="public" checked="{{ true }}"/>`)
      + row({name: "visibility_private", label: "Private, with a password", type: "radio", labelInside: true},
        `<twig:Austral:Form:Fields:Input type="radio" id="event_visibility_private" name="event[visibility]" value="private"/>`),
      "Visibility"
    )
  )
  + row({name: "password", label: "Access password", type: "password",
    after: `<twig:Austral:Button htmlTag="button" type="button" class="password-toggle" hideEntitled="{{ true }}" theme="link" data-password-toggle="#event_password">
      <twig:block name="picto"><twig:Austral:Picto class="show" name="austral-picto/eye"/><twig:Austral:Picto class="hide" name="austral-picto/eyenot"/></twig:block>
    </twig:Austral:Button>`}, input("password", "password"))
  + row({name: "newsletter", label: "Announce the event in the newsletter", type: "checkbox", labelInside: true},
    `<twig:Austral:Form:Fields:Input type="checkbox" id="event_newsletter" name="event[newsletter]"/>`),
  `theme="primary" collapse="{{ true }}" open="{{ true }}"`
);

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo">
        <div class="form-content">
          <form name="event" method="post" novalidate>
            <div class="form-reload">
              <div id="event" class="fieldsets-container">
                ${general}
                ${content}
                ${place}
                ${tickets}
                ${settings}
              </div>
            </div>
            <twig:Austral:Button animate="{{ true }}" entitled="Save the event" htmlTag="button" theme="solid" color="primary" size="md" type="submit"/>
          </form>
        </div>
      </div>`
  }),
};

export const Demo = {
  tags:     ['autodocs', '!dev'],
  viewMode: 'docs',
  argTypes: argTypes,
  args:     args,
};

export const Event = {
  tags:     ['autodocs'],
  argTypes: argTypes,
  args:     args,
};
