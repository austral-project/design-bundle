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

### Templates

The templates of 3.1 are removed: `@AustralDesign/Components/*`, `@AustralDesign/Guidelines/*` and `@AustralDesign/SVG/*`. Use the Twig components:

| 3.1 | 4.0 |
|-----|-----|
| `@AustralDesign/Components/Button/*` | `<twig:Austral:Button>`, `<twig:Austral:Buttons>` |
| `@AustralDesign/Components/Title/*` | `<twig:Austral:Title>` |
| `@AustralDesign/Components/Popin/*` | `<twig:Austral:Modal>` |
| `@AustralDesign/Components/Form/*` | form theme `@AustralDesign/form/austral-layout.html.twig` |

The templates of the administration (avatar, tile, counter, notification, helper, language selector, loader, logo) are part of austral/admin-bundle 4.0.

### Form theme

The forms of austral/form-bundle 4 are rendered by the form theme of the bundle:

```yaml
# config/packages/twig.yaml
twig:
  form_themes: ['@AustralDesign/form/austral-layout.html.twig']
```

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

The administration is still sized in `rem`, but the root follows the font size chosen by the user and the browser zoom: 1rem = 10px with the default font size (16px) up to 1440px of width, then up to 12px on wide screens. Sizes given in `px` in your styles do not follow these settings: prefer `rem`.

### Dark theme

The administration is dark with `body.dark`; with `body.auto` it follows the system (`prefers-color-scheme`). On the front, `body.dark-mode` enables the dark colors when the system prefers them.

### Wysiwyg

The editor reads the options of the Wysiwyg field of form-bundle (`data-wysiwyg-options`: `toolbar`, `minHeight`, `icons`). The link editor of 3.1 (internal pages, email, phone) and the variables plugin are not available yet: `austral-links` uses the link dialog of SunEditor.
