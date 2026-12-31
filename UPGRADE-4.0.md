# Upgrade from 3.1 to 4.0

## Requirements

- PHP 8.4 minimum
- Symfony 7.4
- symfony/ux-twig-component 2
- Node.js 22.18 minimum, only to build the design system in the project

## Update the dependencies

```diff
- "austral/design-bundle": "^3.1"
+ "austral/design-bundle": "^4.0"
```

All `austral/*` packages must be upgraded to `^4.0` at the same time. Register TwigComponentBundle if Flex does not:

```php
return [
    // ...
    Symfony\UX\TwigComponent\TwigComponentBundle::class => ['all' => true],
    Austral\DesignBundle\AustralDesignBundle::class => ['all' => true],
];
```

## Breaking changes

### Notifications instead of SweetAlert2

The module `AlertSwal` and SweetAlert2 are removed (inline styles blocked by the CSP, outside the design system).
Remove `sweetalert2` from the `package.json` of the project if nothing else uses it.

| 3.1 | 4.0 |
|-----|-----|
| `<div data-message-text="…" data-message-status="success">` | `{{ include('@AustralDesign/components/notification/notifications.html.twig', {flashes: app.flashes}) }}` |
| `utils.alert.showToast({title, icon})`, event `alertSwal::showToast` | `notify({text, status})` of `@austral/design/utils/notification`, event `notification::show` |
| `utils.alert.showPopup()`, event `alertSwal::showPopup` | no replacement: confirmation modal (`data-confirm`) |
| `Config.disableModule("AlertSwal")`, hook `alertSwal.initialise` | `Config.disableModule("Notification")`, hook `notification.initialise` |
| `LibLoader.sweetalert()` | removed |

```bash
grep -rn "AlertSwal\|alertSwal\|sweetalert\|utils/alert\|data-message-text" assets templates
```

### Styles and scripts

The bundle ships no compiled build anymore, and WebpackEncoreBundle with its build configuration is no longer
needed. The project builds the design system:

- **administration**: with admin-bundle, from the `webpack.config.mjs` of the project (`configureAustralAdmin()`,
  installed by the recipe of admin-bundle), included with `austral_admin_styles()` and `austral_admin_scripts()`;
- **front**: with `configureAustralDesign()` of `encore.mjs` (see the README, "Building the design system").

```diff
  # config/packages/webpack_encore.yaml
  webpack_encore:
    builds:
-     austral-design: '%kernel.project_dir%/public/bundles/australdesign/build'
```

```diff
- {{ encore_entry_link_tags('austral', null, 'austral-design') }}
+ {{ austral_admin_styles() }}

- {{ encore_entry_script_tags('austral', null, 'austral-design') }}
+ {{ austral_admin_scripts() }}
```

| 3.1 entry | 4.0 entry |
|-----------|-----------|
| `austral` | `austral-admin` (administration, admin-bundle); the entries of the front are those of the project |

### JavaScript

The global `window.Austral` (`Austral.Config`, `Austral.Config.page`) is removed. Build your scripts with the design system (see the README, "Building the design system") and import what you need:

```diff
- Austral.Config.getComponent('toast', key)
+ import { Config } from '@austral/design';
+ Config.getComponent('toast', key)
```

| 3.1 | 4.0 |
|-----|-----|
| `MiscEvent.addListener()`, `MiscEvent.dispatch()` | `DomEventManager.addListener()`, `DomEventManager.dispatch()` |
| `Austral.Config` / `ConfigMaster` | `Config` |
| `Austral.Config.page` | `Config.getModule('Page')` (`import { Config } from '@austral/design'`) |
| event `component::load.finish` | `component::initialize.finish` |
| event `page:init` | `page::init` (dispatched by the core; `page::init.first` on load) |
| attribute `data-keybord-shortcut` | `data-keyboard-shortcut` |

#### Cropping of the pictures

The cropping of a picture is in the modal of its upload field (`Austral:Form:Fields:Upload` with croppers), no longer
in the popin of 3.1. `cropper/cropper.js` is created by `upload.js` (`new Cropper(upload, element)` on
`[data-upload-cropper]`): a script that created it with the popin (`new Cropper(popin, upload)`) must be removed. The
buttons of rotation and of mirror are removed: entity-file-bundle never applied them to the cropping. A cropper without
ratio is free by default, or takes a proportion (Original, 1:1, 2:3, 3:4, 16:9).

#### Nested modals

A modal opens over the open ones without closing them; the modal on top is the last one opened (`Modal.stack` of
`modal.js`), no longer the last one in the order of the page. Closing a modal closes the modals open in its content.
The z-index of `.modal-area` is `calc(1000000 + var(--modal-stack-level, 0))`: a project that sets the z-index of a
modal keeps `var(--modal-stack-level, 0)` in it. To close a modal when another one opens, say it on purpose: the
attribute `data-modal-close="<modalId>"` on the opening button, or the event `modal::<modalId>::close`.

### Module `Mercure` moved to notify-bundle

The JavaScript module `Mercure` (`assets/modules/Mercure.js`) is removed from design-bundle: `@austral/design` no longer exports it (`modules.Mercure`, `@austral/design/modules/Mercure`). It is rewritten in austral/notify-bundle 4.0 (`assets/modules/mercure/`), whose `encore.mjs` adds it to the administration built by admin-bundle; its name stays `Mercure` (`Config.disableModule("Mercure")`). See the [UPGRADE-4.0 of notify-bundle](https://github.com/austral-project/notify-bundle/blob/4.x/UPGRADE-4.0.md) for its updates and its parameters.

- `event-source-polyfill` is no longer a `peerDependency` of `@austral/design`: the module of notify-bundle uses the native `EventSource` with the cookie of the subscriber. Remove it from the `package.json` of the project if nothing else uses it.
- `Response.js` no longer copies `body[data-mercure]` of a page loaded by a request into the current page: the module of notify-bundle does it (hook `response.refresh`).

```diff
- import { modules } from '@austral/design';
- modules.Mercure
+ // composer require austral/notify-bundle: the module is added to the administration by its encore.mjs
```

> **Warning:** an import of `Mercure` from `@austral/design` fails at the build. A script of the project that read `body[data-mercure]` after a reload by a request without notify-bundle 4.0 reads the value of the first page, without error.

### Templates

The templates of 3.1 are removed: `@AustralDesign/Components/*`, `@AustralDesign/Guidelines/*` and `@AustralDesign/SVG/*`. Use the Twig components:

| 3.1 | 4.0 |
|-----|-----|
| `@AustralDesign/Components/Button/*` | `<twig:Austral:Button>`, `<twig:Austral:Buttons>` |
| `@AustralDesign/Components/Title/*` | `<twig:Austral:Title>` |
| `@AustralDesign/Components/Popin/*` | `<twig:Austral:Modal>` |
| `@AustralDesign/Components/Form/*` | form theme `@AustralDesign/form/austral-layout.html.twig` |

The templates of the administration (avatar, tile, counter, notification, helper, language selector, loader, logo) are part of austral/admin-bundle 4.0.

### Links: `isInternal` and `target` of `Austral:Button` and of the list theme

A link of `Austral:Button` is internal by default (`isInternal`): it is loaded by the ReloadTrigger module
(`data-reload-trigger`). In an earlier 4.x-dev, `isInternal=false` added `target="_blank"`, and in the list theme any
`target` of an action made its link external. Now:

| Link | Earlier 4.x-dev | 4.0 |
|---|---|---|
| `isInternal=false` (action: `is_internal: false`), no target | new tab (`target="_blank"`) | normal link, same tab |
| `target="_blank"` | list theme: external link; `Austral:Button`: internal unless `isInternal=false` | new tab, never internal (`isInternal` forced to false), `rel="noopener"` unless a `rel` is given |
| internal (default), `target="_self"`, `_parent` or `_top` | list theme: external link; `Austral:Button`: internal | internal: loaded by the ReloadTrigger module |

```diff
- <twig:Austral:Button href="{{ url }}" isInternal="{{ false }}" entitled="Website"/>
+ <twig:Austral:Button href="{{ url }}" target="_blank" entitled="Website"/>
```

```diff
  new Action('website', [
      'url' => $websiteUrl,
-     'is_internal' => false,
+     'target' => '_blank',
  ]);
```

In the list theme, a link with `target` `_blank` also has "label (new window)" as `aria-label` and `title`
(translation `actions.new_window` of the domain `austral`, parameter `%label%`): translate it in the other languages
of the administration.

> **Warning:** no error is raised. A link with `isInternal=false` and no target that opened a new tab now opens in the
> same tab: give it `target="_blank"` to keep the new tab. A link to another site with the target `_self`, `_parent` or
> `_top` and without `isInternal=false` is now loaded by the ReloadTrigger module (a request of the script instead of a
> navigation): give it `isInternal=false` or `target="_blank"`.

### Choices of the list theme: `Austral:SelectStatus`

The block `austral_list_cell_choices` of the list theme renders a column of choices (`ChoicesColumn` of list-bundle)
with the component `Austral:SelectStatus`: the current value in the colors of its status, and a menu of the choices
when the column is granted with a URL (the script `select-status`, in `assets/components`: rebuild the assets). In an
earlier 4.x-dev, it was a list of `Austral:Button` links (`ul.austral-list-choices > li.austral-list-choice`), and the
text of the current value without right.

- The color of a choice is its `status` (`success`, `warning`, `error`, `info`, `neutral`), a key of the choice in
  list-bundle; `confirm: true` opens the confirmation modal before the change (the modal of
  `@AustralDesign/components/modal/confirm.html.twig` must be in the layout, else the confirmation of the browser).
- The key `style` of a choice is no longer rendered (an inline style is refused by a strict CSP): use `status`, or
  `class` (added to the item of the choice) and your styles.
- A theme that changed the block for its own markup or selectors (`.austral-list-choices`, `.austral-list-choice`)
  adapts them to the markup of the component (`[data-select-status]`, `[role="menuitemradio"]`).
- The choices are sent in POST with the CSRF token of the lists: see
  [Switches and choices of the list theme in POST](#switches-and-choices-of-the-list-theme-in-post). A theme that uses
  its own CSRF token gives it to the block (`select_status_method` is `post` by default):

```twig
{%- block austral_list_cell_choices -%}
  {%- with {select_status_token: csrf_token('my_intention')} -%}
    {{- parent() -}}
  {%- endwith -%}
{%- endblock austral_list_cell_choices -%}
```

### Switches and choices of the list theme in POST

In the theme `@AustralDesign/list`, a switch (`SwitchColumn` of list-bundle) and a choice (`ChoicesColumn`) that change
a value are forms sent in POST, no longer links or navigations in GET: a page loaded in advance, a robot or a link of
another site can no longer change data. The URLs given to the columns do not change; their controllers accept POST and
check the CSRF token of the id `austral_list` (`ListExtension::CSRF_TOKEN_ID`), sent in the field `_token`:

```diff
+ use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

- #[Route('/articles/{id}/enabled/{value}', name: 'app_article_enabled', methods: ['GET'])]
+ #[Route('/articles/{id}/enabled/{value}', name: 'app_article_enabled', methods: ['POST'])]
+ #[IsCsrfTokenValid('austral_list')]
  public function enabled(Article $article, bool $value): Response
  {
    $article->setEnabled($value);
    $this->entityManager->flush();

-   return $this->redirectToRoute('app_article_list');
+   return $this->redirectToRoute('app_article_list', [], Response::HTTP_SEE_OTHER);
  }
```

- `#[IsCsrfTokenValid]` is read by symfony/security-bundle: without this bundle, it is ignored. The controller then
  checks the token itself, `$this->isCsrfTokenValid('austral_list', $request->getPayload()->getString('_token'))`.
- The token needs the CSRF protection of Symfony (`framework.csrf_protection`, enabled by default with the session).
  When it is disabled, the forms have no field `_token` and nothing protects the route. The bundle now requires
  `symfony/security-csrf`: in a project that did not have it, Symfony enables this protection by default, for its forms
  too. The session is started only when a cell of the page can be changed.
- Rebuild the assets: the component `list-switch` sends the form of the switch.
- A theme with another CSRF token gives it to the blocks: `list_switch_token` (`austral_list_cell_switch`) and
  `select_status_token` (`austral_list_cell_choices`), in a `with` around `parent()`.
- `Austral:SelectStatus` used alone does not change (`method` is `get` by default).
- A list with switches or choices is not rendered inside another form: a form in a form is ignored by the browser.

> **Warning:** a route that only accepts GET answers 405 to the switch or the choice. A route without `methods` works
> without any error but does not check the token, and still changes the data in GET: add `methods: ['POST']` and the
> check of the token.

### `data-reload-trigger` of `Austral:Button`

An internal `Austral:Button` (the default) gets `data-reload-trigger` only when it is a link (`htmlTag` `a`) with an
`href`. In an earlier 4.x-dev, a `button` or a `span` got it too. A button that must be sent by the ReloadTrigger
module gives the attribute itself:

```diff
- <twig:Austral:Button htmlTag="button" type="button" entitled="Refresh" data-reload-trigger-options="{{ {pathUrl: url}|json_encode }}"/>
+ <twig:Austral:Button htmlTag="button" type="button" entitled="Refresh" data-reload-trigger="" data-reload-trigger-options="{{ {pathUrl: url}|json_encode }}"/>
```

### Pages loaded in AJAX: attributes of the body

The links and the forms are loaded in AJAX only when the `<body>` has `data-reload-trigger-enabled`; without it, they are
those of the browser. A front that wants the AJAX writes the attribute (the administration has it):

```twig
<body data-uri="{{ app.request.uri }}" data-reload-trigger-enabled="{{ {refresh: {default: ['#content']}, refreshElementsClass: []}|json_encode }}">
```

`refresh.default` is a list, `["body"]` by default.

When the server cannot be reached or answers 5xx, the page stays and a notification is shown: a project that did it with
the hooks `request.error` and `request.response` removes them, or returns `false` in both of them.

### Escaped label and decorative pictos

- `Austral:Form:Label` and the `label` of the `choices` of `Austral:Form:Fields:ChoiceList` / `Switcher` are escaped. A
  label with HTML is written in the block of its component (e.g. `label_external` of `Austral:Form:Row`), without
  `Austral:Form:Label`.
- `Austral:Picto` is hidden from the screen readers. An icon-only `Austral:Button` needs its `entitled` (or an
  `aria-label`), a picto that has a meaning by itself needs `role="img"` and `aria-label`.
- `Austral:Form`: the default label of the button is `form.button.entitled` of the domain `austral`; a translation of this
  key in the domain `messages` of the project moves to `austral`, or is given with `buttonEntitled="form.button.entitled"`.

> **Warning:** no error is raised: a label with HTML shows its tags, a button without `entitled` has no name.

### Links of `Austral:Button`: no `role="button"`

A link with an `href` rendered by `Austral:Button` no longer has `role="button"` nor `type="button"`: the screen readers
announce a link. A `<button>` keeps its `type` and loses its redundant `role`; a `span` or a link without `href` keeps
`role="button"`, without `type`, unless it is the current one (`isCurrent`, `aria-current`). A `role` given to the
component is kept.

| Selector of the project | 4.0 |
|-------------------------|-----|
| `[role="button"]`, `a[role="button"]` | `.button` (every `Austral:Button`), `a.button[href]` (its links) |
| `[type="button"]` | `button[type="button"]`, `a.button[href]` (its links) |

Search them in the styles, the scripts and the tests of the project (`getByRole("button")` becomes
`getByRole("link")` for a link). The space bar no longer opens a link with an `href` (it scrolls the page, as in the
browser): Enter does.

> **Warning:** no error is raised: a selector that matches nothing does nothing.

### Buttons of the components and theme variables

The buttons drawn by the components are `Austral:Button`s with their own styles: the button of `collapse`
(`.collapse-button`), of a collapsible fieldset (`.fieldset-collapse-button`), the close button of a notification,
the information button of the upload field, the choices of the tabs, the suggestions of the address autocomplete and
the choices of the list theme. Their theme variables are removed; a project theme that declares them styles the
button with the variables of `Austral:Button` instead (or a rule on the class of the button):

| Removed variable | 4.0 |
|------------------|-----|
| `$collapse-<variant>-button-size`, `-button-background-color`, `-button-color` | the markup of a collapse writes its button as an icon-only `Austral:Button` (theme `link`, color `primary`, class `collapse-button`, see the story Components/Collapse) |
| `$fieldset-<variant>-button-size`, `-button-background-color`, `-button-color` | an icon-only `Austral:Button` (theme `link`, color `primary`) |
| `$tabs-<variant>-choice-padding`, `-choice-color`, `-choice-hover-color`, `-choice-active-color` | an `Austral:Button` (theme `link`), the selected one with the class `current`; `choice-active-border-color` and `choice-active-border-size` stay (the underline) |

A script that adds a notification or a suggestion of the address autocomplete clones the button of
`<template data-notification-template>` (template of the notifications) or of `<template data-address-autocomplete-template>`
(rendered by `Austral:Form:Fields:Input` with `data-address-autocomplete`): a project that overrides these templates
keeps the `<template>`.

The switch of the list theme (block `austral_list_cell_switch`) is an `Austral:Form:Fields:Toggle` in a
`form.austral-list-toggle`, sent in POST to the URL of the other value when its checkbox `data-list-switch` changes
(component `list-switch`); without URL, in a `div.austral-list-toggle.is-disabled`. See
[Switches and choices of the list theme in POST](#switches-and-choices-of-the-list-theme-in-post):

```diff
- <a href="{{ url }}" class="austral-list-switch is-checked" role="switch" aria-checked="true">…</a>
+ <form method="post" action="{{ url }}" data-reload-trigger="" class="austral-list-toggle">
+   <input type="hidden" name="_token" value="{{ austral_list_csrf_token() }}">
+   <input type="checkbox" role="switch" data-list-switch="" …>
+   <label for="…">…</label>
+ </form>
```

A list theme of the project that styles `.austral-list-switch` or overrides the block keeps this markup.

> **Warning:** no error is raised: a removed variable is ignored by the build, a button rendered by a script without
> the `<template>` falls back to a minimal button.

### Form theme

The forms of austral/form-bundle 4 are rendered by the form theme of the bundle:

```yaml
# config/packages/twig.yaml
twig:
  form_themes: ['@AustralDesign/form/austral-layout.html.twig']
```

The root `<form>` has `data-reload-trigger` by default (sent by the ReloadTrigger module): a form sent with a classic
submit sets `'data-reload-trigger' => false` (`FormMapper::setAttr()`, or the `attr` of `form_start`).

The modal of an upload field (node `modal` of form-bundle whose `fieldname` is a file field, e.g. `popup-editor-<field>`
added by entity-file-bundle) is not rendered on its own anymore: its fields (name of the file, alternative text...) are
in the default modal of `Austral:Form:Fields:Upload` (`#<input id>-upload-modal`), under the informations of the file,
in `ul.file-upload-modal-fields`. Scripts or styles that targeted `#…-modal-popup-editor-<field>` target the modal of the
upload instead. Outside of the form theme, give rows to the block `fields` of the component:

```twig
<twig:Austral:Form:Fields:Upload field="{{ field }}" fieldname="image" id="form_image" name="form[image]">
  <twig:block name="fields">{{ form_row(form.imageAlt, {tag: 'li'}) }}</twig:block>
</twig:Austral:Form:Fields:Upload>
```

A `PhoneField` of form-bundle is a row `phone`: its input `tel` (`data-phone`), then its hidden inputs of the
international number (`data-phone-full`) and of the country (`data-phone-country`), with the same key, in its row. A
markup written by hand for `phone.js` keeps working: the three inputs with the same key.

A `NumberField` of form-bundle is rendered with its counter by default: a button − and a button + around the input
(row `number`), read by `input.js`. The buttons given with the slots `before` / `after` of the field are rendered next
to them: remove them, or give `'counter' => false` to the field.

`input.js` no longer bounds a numeric input to 0 by default: an input that relied on it gets `data-number-min="0"`
(option `'min' => 0` of a `NumberField`). The step of the buttons is `data-number-step` (1 by default), decimals
allowed; a value typed out of the bounds is brought back to its bound when the input loses the focus, not at each key.

`phone.js` no longer finds the country of the user by IP (`https://ipapi.co/json`): the initial country is the saved
country, else `data-phone-default-country` on the input (option `default_country` of `PhoneField`), else the country
of `<html lang>`, else `fr`. Give a default country to the fields whose users are mostly abroad.

The tiles of 3.1 (`@AustralDesign/Components/Tile/*`, classes `.tile`, `.tile-color-<n>`, `.link`) are the component
`Austral:Tiles` (classes `.tiles-area`, `.tile`, `.tile--color-<n>`, `.tile-link`, `.tile-title`).

The menu is the component `Austral:Navigation`. An item has two states instead of `active`: `current` (the item of the
page: `.is-current` on the item, `.current` and `aria-current="page"` on the link) and `open` (its sub menu is open:
`.is-open` on the item, `.open` on the sub menu). The parents of the current item are `open`, not `current`; the
class `.is-active` no longer exists.

### Services

In 3.1 the bundle declared no service. The services of 4.0 (Twig components, extensions, trackers) are defined explicitly (no autowiring, no autoconfiguration); their ids are the class names, private. The bundle has no public alias: use the components in the templates (`<twig:Austral:...>`) and do not fetch the services from the container.

### Structure of the bundle and names of the templates

The resources follow the structure recommended by Symfony, at the root of the package:

| 3.1 / first 4.0 commits | 4.0 |
|-------------------------|-----|
| `Resources/views`, `src/Resources/views` | `templates/` |
| `Resources/config`, `src/Resources/config` | `config/` |
| `Resources/translations`, `src/Resources/translations` | `translations/` |
| `Resources/assets`, `src/Resources/assets` | `assets/` |
| `Resources/public`, `src/Resources/public` | `public/` |

The public URLs do not change: `assets:install` copies `public/` into `public/bundles/australdesign/`.

The templates are in lowercase and kebab-case, one folder per component, without the level `Twig/`. A project that
overrides a template in `templates/bundles/AustralDesignBundle/` renames its file:

| Before | 4.0 |
|--------|-----|
| `Form/austral_layout.html.twig` | `form/austral-layout.html.twig` |
| `Twig/Components/Button/button.html.twig` | `components/button/button.html.twig` |
| `Twig/Components/Button/buttons.html.twig` | `components/button/buttons.html.twig` |
| `Twig/Components/Form/form.html.twig` | `components/form/form.html.twig` |
| `Twig/Components/Form/label.html.twig` | `components/form/label.html.twig` |
| `Twig/Components/Form/row.html.twig` | `components/form/row.html.twig` |
| `Twig/Components/Form/Fields/<field>.html.twig` | `components/form/fields/<field>.html.twig` (`choice-list`, `input`, `select`, `switcher`, `textarea`, `toggle`, `upload`) |
| `Twig/Components/Link/link.html.twig` | `components/link/link.html.twig` |
| `Twig/Components/Modal/modal.html.twig` | `components/modal/modal.html.twig` |
| `Twig/Components/Pagination/pagination.html.twig` | `components/pagination/pagination.html.twig` |
| `Twig/Components/Picto/picto.html.twig` | `components/picto/picto.html.twig` |
| `Twig/Components/Picture/picture.html.twig` | `components/picture/picture.html.twig` |
| `Twig/Components/Spacer/spacer.html.twig` | `components/spacer/spacer.html.twig` |
| `Twig/Components/Text/text.html.twig` | `components/text/text.html.twig` |
| `Twig/Components/Title/title.html.twig` | `components/title/title.html.twig` |

```bash
# in the project, for the overridden templates
cd templates/bundles/AustralDesignBundle
mkdir -p form components/button
git mv Form/austral_layout.html.twig form/austral-layout.html.twig
git mv Twig/Components/Button/button.html.twig components/button/button.html.twig
```

### Pictos

The icon font `Austral-picto` is removed. Every picto of the font exists as an SVG file of
`assets/svg/austral-picto`, named by its path:

```diff
- <span class="austral-picto-check"></span>
+ <twig:Austral:Picto name="austral-picto/check" />
```

The folders of pictos of the project are a configuration of the bundle, no longer the parameter
`austral_design.picto` (a parameter of the project replaced the folder of the bundle): the folders of the project
are searched first, the pictos of the bundle stay available.

```diff
- # config/services.yaml
- parameters:
-   austral_design.picto:
-     path: ['%kernel.project_dir%/assets/pictos', '%kernel.project_dir%/vendor/austral/design-bundle/...']
-     formats: ['svg']
-     default: 'circle-help'
+ # config/packages/austral_design.yaml
+ austral_design:
+   picto:
+     paths: ['%kernel.project_dir%/assets/pictos']   # name="<folder of assets/pictos>/<name>"
+     default: austral-picto/circle-help
```

Only SVG files are read (`formats` is removed from the configuration).

The classes `.font-austral-*` of the administration only keep their size.

### Root font size of the administration

The administration is still sized in `rem`, but the root follows the font size chosen by the user and the browser zoom: 1rem = 9px to 13px according to the width of the window, with the default font size of 16px (see [Root font size by breakpoint](#root-font-size-by-breakpoint)). Sizes given in `px` in your styles do not follow these settings: prefer `rem`.

### Dark theme

The administration is dark with `body.dark`; with `body.auto` it follows the system (`prefers-color-scheme`). On the front, `body.dark-mode` enables the dark colors when the system prefers them.

### Wysiwyg

The editor reads the options of the Wysiwyg field of form-bundle (`data-wysiwyg-options`: `toolbar`, `minHeight`, `icons`). The link editor of 3.1 (internal pages, email, phone) and the variables plugin are not available yet: `austral-links` uses the link dialog of SunEditor.

### SunEditor 3

The wysiwyg editor uses SunEditor 3 (`^3.4.3`) instead of SunEditor 2. The package stays optional in the
`peerDependencies` of `@austral/design`. A project that declares `suneditor` in its own `package.json` upgrades it:

```bash
npm install suneditor@^3.4.3
```

`LibLoader.suneditor()` returns `langs` instead of `lang`:

```diff
  import { LibLoader } from '@austral/design';

- const { SunEditor, plugins, lang, CodeMirror } = await LibLoader.suneditor();
+ const { SunEditor, plugins, langs, CodeMirror } = await LibLoader.suneditor();
```

It loads the styles `suneditor/css/editor` and `suneditor/css/contents` instead of
`suneditor/dist/css/suneditor.min.css`. CodeMirror 5 does not change.

Code that creates its own editor follows the options of SunEditor 3. The changes used by the editor of the bundle:

| SunEditor 2 | SunEditor 3 |
|-------------|-------------|
| `codeMirror: CodeMirror` | `externalLibs: { codeMirror: { src: CodeMirror } }` |
| `addTagsWhitelist` | `elementWhitelist` |
| `attributesWhitelist: { all: … }` | `attributeWhitelist: { "*": … }` |
| `editor.onChange`, `onFocus`, `onBlur`, `onPaste` | `events: { onChange, onFocus, onBlur, onPaste }` |
| `editor.getContents()` | `$.html.get()` (in the events) |
| button `horizontalRule` | button `hr` |
| icons `list_number`, `list_bullets`, `horizontal_rule` | `list_numbered`, `list_bulleted`, `horizontal_line` |

The editor of the bundle loads only the plugins of the buttons of its toolbar and disables the search panel
(`finder_panel: false`): it injects a `<style>` without nonce, refused by the strict CSP of the administration.
The toolbar, the cleaning of the pasted content and the options of the Wysiwyg field of form-bundle do not change.

The editor has the styles of SunEditor 3 (variables `--se-*`) until the style of the wysiwyg is rewritten. Check the
styles of a project that overrides the classes of SunEditor 2: `.se-dialog*` no longer exists (`.se-modal` replaces
it) and the bottom bar is `.se-status-bar`.

See the documentation of SunEditor 3: https://github.com/JiHong88/suneditor

#### Inline styles

The attribute `style` is no longer in the attribute whitelist of the editor (`attributeWhitelist["*"]`:
`lang|title|data-[a-z0-9-]+`): any CSS went through, such as a full-screen overlay or the loading of external URLs.
The inline styles go through the style filter of SunEditor 3 (option `tagStyles`), which allows a list of CSS
properties per tag:

- kept: `text-align`, `margin`, `margin-left`, `margin-right` and `line-height` on the lines (`p`, `div`, `li`…), and
  the other properties allowed per tag by the defaults of SunEditor 3;
- removed with the default toolbar: `color`, `background-color`, `font-size` and `font-family`. SunEditor 3 keeps
  them only when its plugins `fontColor`, `backgroundColor`, `fontSize` and `font` are loaded, and the editor of the
  bundle loads only the plugins of the buttons of its toolbar.

A content saved with 3.1 that has these styles loses them the next time it is edited in the administration.

The option `tagStyles` of the Wysiwyg field of form-bundle (`wysiwyg_options.tagStyles`, given in
`data-wysiwyg-options`) allows other properties. A key is a tag (several tags joined with `|`) or a category
(`@line`, `@text`); a value lists CSS properties joined with `|`. A tag key adds its properties to those of its
category; a key already in the defaults of SunEditor 3 replaces them:

```php
WysiwygField::create('content', [
  'wysiwyg_options' => [
    'tagStyles' => ['p' => 'padding-left'],
  ],
]);
```

`color`, `background-color`, `font-size` and `font-family` have an effect only when the button that loads the
matching plugin is in the toolbar; no button of the toolbar of the bundle loads them for now.

## Root font size by breakpoint

`--font-size-root` (`assets/styles/config/_root.scss`) no longer follows the width of the window
(`calc(10 * var(--width-vw) / var(--size-referal))`), which cancelled the zoom of the browser: it changes by breakpoint,
in % of the font size of the user.

| Width of the window | Variable | Default | 1rem |
| --- | --- | --- | --- |
| up to lg (1024px) | `--font-size-root-tablet` | `62.5%` | 10px |
| lg to 1439px | `--font-size-root-1024` | `56.25%` | 9px |
| 1440px to 1679px | `--font-size-root-1440` | `62.5%` | 10px |
| 1680px to 1919px | `--font-size-root-1680` | `68.75%` | 11px |
| 1920px to 2559px | `--font-size-root-1920` | `68.75%` | 11px |
| from 2560px | `--font-size-root-2560` | `81.25%` | 13px |

A project changes a step with its variable (in `:root`). Sizes in `rem` grow by steps between two breakpoints instead
of continuously; `--size-referal`, `--zoom-referal` and `--storybook-marge` no longer change the root font size.

