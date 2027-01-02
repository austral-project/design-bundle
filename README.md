# Austral Design

[![Version](https://img.shields.io/packagist/v/austral/design-bundle?label=version)](https://packagist.org/packages/austral/design-bundle)
[![CI](https://github.com/austral-project/design-bundle/actions/workflows/ci.yml/badge.svg?branch=4.x)](https://github.com/austral-project/design-bundle/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/packagist/dependency-v/austral/design-bundle/php?version=4.x-dev)](https://packagist.org/packages/austral/design-bundle)
[![Symfony](https://img.shields.io/badge/symfony-7.4-black)](https://symfony.com/releases/7.4)
[![License](https://img.shields.io/github/license/austral-project/design-bundle)](LICENSE)

Design system of Austral: Twig components, form theme, styles and JavaScript of the front and of the administration.

> This bundle is part of [Austral](https://github.com/austral-project), a modular back office and CMS for Symfony.

## Requirements

- PHP 8.4 or higher
- Symfony 7.4
- symfony/ux-twig-component 2

The bundle ships no compiled build: the project builds the design system with Node.js 22.18 or higher (see
[Building the design system](#building-the-design-system)).

## Installation

```bash
composer require austral/design-bundle
php bin/console assets:install
```

If you do not use Symfony Flex, register the bundle in `config/bundles.php`:

```php
return [
    // ...
    Symfony\UX\TwigComponent\TwigComponentBundle::class => ['all' => true],
    Austral\DesignBundle\AustralDesignBundle::class => ['all' => true],
];
```

## Configuration

```yaml
# config/packages/austral_design.yaml
austral_design:
  picto:
    paths: ['%kernel.project_dir%/assets/svg']   # name="my-folder/my-picto" → assets/svg/my-folder/my-picto.svg
    default: austral-picto/circle-help            # picto rendered without name, or for an unknown name (default value)
    sources: ['/my-pictos.json']                  # JSON of other libraries for the field of a picto (default: none)
  email:                                          # layouts of the emails (see Emails)
    default_layout: framed
    brand: { name: 'My site', logo: images/email-logo.png }   # without provider; Austral by default
    layouts:
      newsletter: { template: 'email/layout/newsletter.html.twig', label: 'Newsletter', image: images/newsletter.svg }
      letter:     { enabled: false }              # a layout of the bundle not offered
```

- `picto.paths`: folders of SVG pictos of the project, searched before `assets/svg` of the bundle.
- `picto.default`: the picto rendered without name, or for a name that no folder and no provider has.
- `picto.sources`: URLs of JSON files of pictos (format of `assets/svg/svg.json`) loaded by the selector of the field
  of a picto; other bundles add theirs (graphic-items-bundle adds its libraries). Parameter
  `austral_design.picto_sources`.

A service that gives pictos that are not files implements `Austral\DesignBundle\Picto\PictoProviderInterface`
(`find(string $name): ?string`, the SVG markup, sanitized by the provider) and has the tag
`austral.design.picto_provider`.

## Usage

### Styles and scripts

The bundle is a library: it ships the sources of the design system (`assets/`), not a build.

- **Administration**: admin-bundle builds the design system with the styles and scripts of the admin, in the entry
  `austral-admin`, from the `webpack.config.mjs` of the project (installed by the recipe of admin-bundle), and
  includes it with `austral_admin_styles()` / `austral_admin_scripts()`.
- **Front**: the project builds its own entries with `encore.mjs` (see
  [Building the design system](#building-the-design-system)) and includes them as usual.

The scripts need no inline code: the texts come from the attributes written by Twig. For example, a form of the administration asks for a confirmation before it is sent:

```twig
<form method="post" action="{{ url }}" data-confirm="{{ 'confirm.delete'|trans }}" data-confirm-yes="{{ 'confirm.yes'|trans }}" data-confirm-no="{{ 'confirm.no'|trans }}" data-confirm-color="tertiary">
```

`data-confirm-text` is a text shown after the question (hidden without it). `data-confirm-color` (`primary`, `secondary`, `tertiary`: the danger color) and `data-confirm-theme` (`solid`,
`outline`, `soft`, `ghost`, `link`) give the color and the style of the confirm button of the modal for this element
only; without them, it keeps those of the template.

An element with `data-reload-trigger` loads its URL (`href`, or `pathUrl` of `data-reload-trigger-options`) without
reloading the page, like the rows of the admin list. A click on an interactive element inside it (link, button,
field, `label`, element with the role `button`, `switch`, `checkbox`, `link` or `menuitem`) is left to that element;
add `data-reload-trigger-ignore` to exclude another element:

```twig
<tr data-reload-trigger data-reload-trigger-options="{{ {pathUrl: url}|json_encode }}">
  <td>{{ name }}</td>
  <td><span class="handle" data-reload-trigger-ignore>…</span></td>
</tr>
```

The pages are loaded in AJAX when the `<body>` has the attribute `data-reload-trigger-enabled`; without it, the links and
the forms are those of the browser:

```twig
<body
  data-uri="{{ app.request.uri }}"
  data-reload-trigger-enabled="{{ {refresh: {default: ['#content']}, refreshElementsClass: []}|json_encode }}"
>
```

- `data-uri`: the URL of the page, shown in the browser after a page loaded in AJAX (without it, the URL of the answer);
- `data-reload-trigger-enabled`: the options in JSON. `refresh.default` lists the CSS selectors of the elements replaced
  by those of the new page (`["body"]` by default), `refreshElementsClass` those whose classes only are replaced
  (`["#header-area"]` by default). An empty attribute or `{}` gives the default values.

The anchor of a link (`/page#title`) stays in the address and its element is shown, at its `scroll-margin`. The back button
comes back to the position where the page was left. A link to an anchor of the page shown is left to the browser. Ctrl, Cmd or
Shift + click opens the link in another tab or window.

When the server cannot be reached or answers with an error 5xx, the page and the values typed stay, and a notification
tells it to the user (`notification.network_error`, `notification.server_error`, domain `austral`, given by the template
`@AustralDesign/components/notification/notifications.html.twig`).

### Twig components

```twig
<twig:Austral:Button entitled="Save" theme="solid" color="primary" />
<twig:Austral:Picto name="check" />
<twig:Austral:Modal modalId="confirm">...</twig:Austral:Modal>
```

Components: `Austral:Aside`, `Austral:Avatar`, `Austral:Breadcrumb`, `Austral:Button`, `Austral:Buttons`, `Austral:Card`,
`Austral:Details`, `Austral:Filter`, `Austral:Headband`, `Austral:List`, `Austral:Modal`, `Austral:Navigation`,
`Austral:Pagination`, `Austral:Picto`, `Austral:Picture`, `Austral:SelectStatus`, `Austral:Spacer`, `Austral:Status`,
`Austral:Tag`, `Austral:Text`, `Austral:Tiles`, `Austral:Title`, `Austral:Form` and its parts (`Austral:Form:Row`,
`Austral:Form:Label`, `Austral:Form:Fieldset`, `Austral:Form:Fields:*`: `ChoiceList`, `Collection`,
`CollectionEntry`, `Input`, `Picto`, `Select`, `Switcher`, `Textarea`, `Toggle`, `Upload`). `Austral:Form:Fields:Picker`
and `Austral:Form:Fields:PictoSelector` are internal parts of the field of a picto. `Austral:Form:Fields:EntityModal` is
the modal of the selects of an entity, rendered by the form theme.

```twig
{# Tiles linking to a page, as in 3.1: the color of their position, the illustration of their picto #}
<twig:Austral:Tiles tiles="{{ [{entitled: 'Redirections', url: '/seo/redirections', picto: 'link'}] }}"/>
{# A badge of status: success, warning, error, info, neutral #}
<twig:Austral:Status status="success" value="Enabled"/>
{# A card of lines label / value, read only (a configuration, the detail of an element) #}
<twig:Austral:Details title="Messenger" items="{{ [{label: 'Command', value: 'messenger:consume'}, {label: 'Status', status: 'success', statusLabel: 'Enabled'}] }}"/>
{# Tiles that are choices handled by a script: buttons, small, outlined #}
<twig:Austral:Tiles htmlTag="button" size="sm" theme="outline" tiles="{{ [{entitled: 'Text', picto: 'austral-picto/text', attributes: {'data-type': 'text'}}] }}"/>
{# A tag: sizes sm, md, lg; colors neutral, primary, secondary #}
<twig:Austral:Tag value="Text" size="sm" color="primary"/>
{# A collapsible card: the toggle is an icon-only Austral:Button #}
<twig:Austral:Card id="seo" title="SEO" collapsible="{{ true }}" open="{{ false }}">
  <twig:block name="content">…</twig:block>
</twig:Austral:Card>
{# A side panel of the JavaScript component aside (left or right), with its close button #}
<twig:Austral:Aside id="aside-add" title="Add" position="right">
  <twig:block name="content">…</twig:block>
</twig:Austral:Aside>
```

The buttons drawn by the components (collapse, collapsible fieldset and card, aside, notifications, tabs, upload,
address suggestions, choices of the lists) are `Austral:Button`s. An internal `Austral:Button` gets
`data-reload-trigger` only when it is a link with an `href`; give the attribute to a `button` that must be sent by
the ReloadTrigger module.

An `Austral:Button` with an `href` is a real link, without `role="button"`; without `href` (`span`, `a`), it has this
role, unless it is the current one.

The props of each component are documented in the Storybook (`Components/*`).

A button without visible text (`hideEntitled`) keeps its `entitled` for the screen readers: always give it. The pictos are
decorative (`aria-hidden="true"`); a picto that has a meaning by itself gets its name:

```twig
<twig:Austral:Picto name="austral-picto/lock" role="img" aria-label="Protected"/>
```

`Austral:Title` and `Austral:Text` write the HTML they are given: escape a text typed by a user (`|e`). The label of
`Austral:Form:Label` is escaped.

A link of `Austral:Button` is internal by default (`isInternal`): it is loaded by the ReloadTrigger module.
`isInternal=false` makes a normal link, in the same tab without `target`; `target="_blank"` opens a new tab and is
never internal, with `rel="noopener"` unless a `rel` is given. Only `_blank` makes a link external: a link to another
site with another target (`_self`, `_top`...) needs `isInternal=false`.

```twig
<twig:Austral:Button href="https://example.com" target="_blank" entitled="Website"/>
```

The templates of the components follow the folders of `src/Twig/Components/`, in lowercase and kebab-case, one folder
per component: `Austral:Button` is `@AustralDesign/components/button/button.html.twig`, `Austral:Buttons` is
`@AustralDesign/components/button/buttons.html.twig`, `Austral:Form:Fields:ChoiceList` is
`@AustralDesign/components/form/fields/choice-list.html.twig`. To override one, copy it into
`templates/bundles/AustralDesignBundle/` of the project, with the same path (`components/button/button.html.twig`).

The pictos are SVG files, named by their path without extension in a folder of pictos:
`<twig:Austral:Picto name="austral-picto/check" />` renders `assets/svg/austral-picto/check.svg` of the bundle,
`name="loader/spinner"` its loader. The project adds its own folders, searched **before** the pictos of the bundle:
a file of the project replaces the picto of the bundle with the same name (`austral-picto/check.svg`), and the
pictos of the bundle are always available (see [Configuration](#configuration)).

Only SVG files are read: the component writes the file into the page. A picto that is not a file of these folders is
asked to the providers of pictos (services tagged `austral.design.picto_provider`, implementing
`Austral\DesignBundle\Picto\PictoProviderInterface`), then the default picto is rendered.

The field of a picto, `<twig:Austral:Form:Fields:Picto id="form_picto" name="form[picto]" value="{{ keyname }}"/>`,
chooses a picto in a selector shared by the fields of the page: the library `austral-picto` of the bundle, the JSON
files of `picto.sources` (format of `assets/svg/svg.json`) and the pictos registered in JavaScript (`IconRegistry`,
event `icon-registry::register`). [graphic-items-bundle](https://github.com/austral-project/graphic-items-bundle/tree/4.x)
adds its libraries (Simple Icons, libraries of the project, custom pictos) by itself. See the story
Components/Form/Fields/Picto.

The default values of the components (sizes, themes, colors) are the parameter `austral_design.component_default_value`.

### Form theme

The form theme renders the forms of [austral/form-bundle](https://github.com/austral-project/form-bundle) (fieldsets, groups, modals, upload, collections, wysiwyg) with the components:

```yaml
# config/packages/twig.yaml
twig:
  form_themes: ['@AustralDesign/form/austral-layout.html.twig']
```

The `<form>` is sent by the ReloadTrigger module by default (`data-reload-trigger`): an attribute `data-reload-trigger`
given to the form wins, `false` removes it (`FormMapper::setAttr()` of form-bundle, or the `attr` of `form_start`), its
options are `data-reload-trigger-options`. The `row_attr` of a field are the attributes of its row (`.field-row`), their
class added to the size of the row; the class given to a group of fields (`Group::setAttr()`) joins the classes of
the group. The type of a row (class `field-row-<type>`) can be given by the form type with the view variable
`austral_type_field` (e.g. `picker` for a field rendered by `Austral:Form:Fields:Picto`). A hidden field with a
presentation slot `before` or `after` is rendered as a row, with its slots. A file field is deletable when the form has the hidden input `<name>DeleteFile` of
austral/entity-file-bundle: its modal has a button that sets it to 1, the file is deleted at the save.

#### Select of an entity created or edited in a modal

An `EntityField` of form-bundle (not expanded) with `create_url` / `edit_url` in `form.vars.austral.widget` gets, in
the block `after` of its row, a button "create" (picto `austral-picto/plus`) and, for a single select, a button "edit"
(picto `austral-picto/edit`, hidden without value); each value of a multiple select has its own button "edit", in the
stop of the buttons "remove" of the values (the arrows move between them). Without URL, nothing is rendered. The URLs
are filled by [austral/admin-bundle](https://github.com/austral-project/admin-bundle) for the entities of its modules;
`edit_url` holds `__id__`, replaced by the value edited (encoded). The modal is `Austral:Form:Fields:EntityModal`, a
`<template>` rendered once by request in the block `outside` of the row.

The script `entity-modal.js` clones the modal for each level (a select of the form of a modal opens a modal over it)
and loads the URL in it. The server answers in JSON, as the other modals of the design system:

| Request | Answer |
| --- | --- |
| GET | `{status: "success", templateHtml}`: the content of the modal (title, a form `data-form-ajax` sent by `form-ajax.js`, buttons `[data-modal-close]`) |
| POST invalid | 422, `{status: "success", templateHtml}`: the form with its errors, in the same modal |
| POST saved | `{status: "success", modalClose: true, events: [{name: "entity-field::saved", values: {id, label, create}}]}` |

`entity-field::saved` is for the select of the modal on top only: created (`create` true), the option is added and
chosen; edited, the label of the option and of its value change. The label is text. Only the URLs of the same origin
are loaded. See the story Components/Form/Fields/Select.

### List and filter themes

The list theme renders the view of a list, built by [austral/list-bundle](https://github.com/austral-project/list-bundle)
(contract in its README): list-bundle builds the data, the markup is here, and this bundle does not depend on
list-bundle. The filter theme renders, in the same way, the view of a group of
[austral/filter-bundle](https://github.com/austral-project/filter-bundle): filter-bundle has no template.

```twig
{{ include('@AustralDesign/list/austral-list.html.twig', {list: view}) }}
<twig:Austral:List list="{{ view }}"/>
{{ include('@AustralDesign/filter/austral-filter.html.twig', {filter: views.default}) }}
<twig:Austral:Filter filter="{{ views.default }}"/>
```

The fields of the filters are the FormView `form` of the view, rendered by the form theme of the design system;
without FormView (a demo), they are the block `fields` of `Austral:Filter`. The translation keys of the filter theme
(`filter.title`, `filter.submit`, `filter.clear`, `filter.remove`) are read in the `translation_domain` of the view.

The list theme renders the list only: the actions of the list (create, export...) are rendered by the page, where it
wants them, with `{{ block('austral_list_actions', theme) }}` (variables `actions`, `place: 'toolbar'`, `list`,
`domain`). The actions of a row are in a toast (block `austral_list_row_actions`). `is_internal` and `target` of an
action follow the rule of `Austral:Button` (only `_blank` makes a link external); a link opening a new tab has
"label (new window)" as `aria-label` and `title` (`actions.new_window`, domain `austral`), and the button of a group
of actions (its picto only) has its label as `aria-label`.

A theme of the application extends them and overrides some blocks. The button of an action is the block
`austral_list_action_button` (variables `action`, `label`, `place`: `toolbar` or `menu`, `tag`, `type`, `href`,
`attr`): a theme wraps it in a form (class `austral-list-form`) for a POST action without writing the button again.
The theme reuses the components: the actions are `Austral:Buttons`, the pagination is `Austral:Pagination` (props
`urls`, `previousUrl`, `nextUrl`: the URLs of the view), the switch is drawn as the toggle of the forms (variables
`--form-toggle-*`, also set by the colors of a `SwitchColumn`).

The list changes nothing in GET: the switches and the choices are forms sent in POST to their URL, with the CSRF token
`austral_list_csrf_token()` in the field `_token` (no field when the CSRF protection of Symfony is not enabled). The
controller only accepts POST and checks the token (attribute read by symfony/security-bundle):

```php
#[Route('/articles/{id}/enabled/{value}', name: 'app_article_enabled', methods: ['POST'])]
#[IsCsrfTokenValid('austral_list')]
public function enabled(Article $article, bool $value): Response
```

A theme gives another token to the blocks `austral_list_cell_switch` (variable `list_switch_token`) and
`austral_list_cell_choices` (`select_status_token`, and `select_status_method`: `post` by default).

### Emails

`Austral\DesignBundle\Email\EmailLayouts` puts the content of an email in a layout: `framed` (default), `centered`, `letter`, and
those of the application (`austral_design.email.layouts`). The emails of admin-bundle and of email-bundle use them.

```php
$html = $emailLayouts->render('framed', '<p>Hello</p>', 'Subject', $emailBrands->current(), 'en');
$text = $emailHtml->toText('<p>Hello</p>');     // the text version, with the address of the links
```

A layout is a Twig template with `content`, `subject`, `brand` (`name`, `logo`, `logoAlt`, `url`) and `locale`:

```twig
{# templates/email/layout/newsletter.html.twig #}
{% extends '@AustralDesign/email/base.html.twig' %}
{% block layout %}
  {{ block('logo') }}
  {{ content|austral_email_styles({p: 'margin:0 0 20px;', button: 'color:#0000ee;', 'button-cell': ''}) }}
  {{ block('footer') }}
{% endblock %}
```

`austral_email_styles` writes the styles on the elements, as the mail clients ignore the style sheets: those of
`EmailHtml::STYLES`, replaced by the ones given. In the content, an attribute gives the elements of an email:

| Element | |
|---|---|
| `<a href="..." data-button="">` | A button, in a table when it is alone in its paragraph (Outlook) |
| `<p data-code="">` | A code to type |
| `<p data-notice="">`, `data-notice="warning"` | A notice |
| `<p data-muted="">` | A secondary text |

The name and the logo come from the first `EmailBrandProviderInterface` (tag `austral_design.email_brand_provider`, automatic;
domain-bundle gives those of the current domain), else from `austral_design.email.brand`. The logo is an absolute URL: outside
of a request (command, worker), set `framework.router.default_uri`. Use a PNG, JPEG or GIF: most mail clients do not show a SVG.

## Building the design system

The design system is built by the project, never in the bundle: there is no compiled file to update in the
repository after a change of the sources.

**For the administration**, nothing to add here: the `webpack.config.mjs` of the project calls
`configureAustralAdmin()` of admin-bundle, which calls `configureAustralDesign()` and installs the libraries of the
components (SunEditor, Cropper.js, choices.js…). Add the entries of the project to the same configuration.

**On the front**, call `configureAustralDesign()` of `encore.mjs`:

```js
// webpack.config.mjs of the project
import path from "node:path";
import Encore from "@symfony/webpack-encore";
import configureAustralDesign from "./vendor/austral/design-bundle/encore.mjs";

configureAustralDesign(Encore, { debugContext: false })
  .setOutputPath("public/build/")
  .setPublicPath("/build")
  .addEntry("app", "./assets/app.js")
  .enableSingleRuntimeChunk();

const config = await Encore.getWebpackConfig();
// the packages imported by the bundle are installed in the node_modules of the project
config.resolve.modules = [path.resolve("node_modules"), "node_modules"];

export default config;
```

```js
// assets/app.js
import "@austral/design/styles/app.scss";
import { Loader } from "@austral/design";

window.addEventListener("DOMContentLoaded", () => Loader.initialize());
```

The libraries used by the components are the `peerDependencies` of `@austral/design` (`package.json` of the bundle). The
build needs all of them, whatever the components used: the project installs them, with Encore, webpack, Babel, `sass`
and `sass-loader`. The big ones are in chunks loaded by the pages that need them. Only `js-beautify` is optional.

```bash
npm install --save-dev @simonwep/pickr@1.8.2 autosize@^4.0.2 choices.js@~10.1.0 clipboard@^2.0.11 \
  codemirror@^5.65.0 cropperjs@^1.6.0 gsap@^3.14.2 intl-tel-input@^25.3.2 sortablejs@^1.15.7 \
  suneditor@^3.4.3 uuid@^13.0.0
```

A file of `assets/theme` in the project replaces the file of the same path in `assets/styles/theme` of the bundle
(colors of the light and dark modes); change the folder with the option `themePath`.

After a change of the pictos used by the wysiwyg editor, regenerate its icons in the bundle:

```bash
npm run icons     # assets/components/form/fields/textarea/wysiwyg/icons.js
```

## Structure

The bundle follows the structure recommended by Symfony, at the root of the package:

| Folder | Content |
|--------|---------|
| `assets/` | Sources of the design system (JavaScript, SCSS, SVG pictos), package `@austral/design` |
| `config/` | Services (Twig components) |
| `public/` | Images, copied into `public/bundles/australdesign/` by `assets:install` |
| `src/` | PHP classes (bundle, Twig components) |
| `templates/` | Templates of the components (one folder per component) and form theme, namespace `@AustralDesign`, in lowercase and kebab-case |
| `translations/` | Translations, domain `austral` |

## Documentation

The guides and the components are documented in the Storybook of the bundle (`storybook/`). The full documentation is available at https://austral.dev.

## Versions

| Bundle | Symfony | PHP | Branch |
|--------|---------|-----|---------|
| 4.x    | 7.4     | ≥ 8.4 | `4.x` |
| 3.1    | 5.4 / 6.4 | ≥ 8.0 | `3.1` (maintenance) |

See the [CHANGELOG](CHANGELOG.md) and, to upgrade from 3.1, [UPGRADE-4.0](UPGRADE-4.0.md).

## Contributing

Contributions are welcome: see the [contributing guide](https://github.com/austral-project/.github/blob/master/CONTRIBUTING.md). To report a security issue, follow the [security policy](https://github.com/austral-project/.github/blob/master/SECURITY.md).

## License

MIT, see [LICENSE](LICENSE).

## Credits

Created by [Matthieu Beurel](https://www.mbeurel.com). Sponsored by [Yipikai Studio](https://yipikai.studio).

Design by [Guillaume Grimaud](https://www.creativepark.fr).

Austral V4 is designed and maintained by Matthieu Beurel. Parts of the code, tests and documentation were written with the assistance of Claude (Anthropic); every change is reviewed by the maintainer.
