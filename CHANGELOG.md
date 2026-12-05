# Changelog

All notable changes to this bundle are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html). All Austral bundles share the same major and minor version.

## [Unreleased]

### Added

- Twig components (symfony/ux-twig-component): `Austral:Button`, `Austral:Buttons`, `Austral:Link`, `Austral:Modal`, `Austral:Pagination`, `Austral:Picto`, `Austral:Picture`, `Austral:Spacer`, `Austral:Text`, `Austral:Title`, `Austral:Form` and its fields
- Form theme `@AustralDesign/form/austral-layout.html.twig`, rendering the view of austral/form-bundle 4 (fieldsets, groups, modals, upload, collections, wysiwyg)
- npm package `@austral/design` (`package.json` of the bundle): JavaScript core (`Config`, `Loader`, `DomEventManager`, hooks, modules, components) and styles
- `encore.mjs`: configures a Webpack Encore build of the sources in a project (`configureAustralDesign()`, called by `configureAustralAdmin()` of admin-bundle for the administration); a file of `assets/theme` overrides the theme. The bundle ships no build: the project builds the design system
- Wysiwyg editor (SunEditor) for the textareas with `data-wysiwyg`, configured by `data-wysiwyg-options` of form-bundle; SunEditor, CodeMirror and Cropper.js are loaded on demand (`LibLoader::suneditor()`, `LibLoader::cropper()`)
- Wysiwyg: option `tagStyles` of `data-wysiwyg-options` (`wysiwyg_options.tagStyles` of the Wysiwyg field of form-bundle), given to SunEditor 3: the CSS properties allowed per tag (`'p' => 'padding-left'`). A tag key adds its properties to those of its category (`@line`, `@text`); a key already in the defaults of SunEditor replaces them
- Components of the administration taken from 3.1, in `components/` and on `abstractComponent` without gsap: `aside`, `collapse`, `search`, `sticky`, `tab`, `toast`, `toggle` (accessible: `aria-expanded`, `aria-controls`, roles of the tabs, keyboard); field behaviours `counter`, `refresh-value`, `view-by-choice`; the theme `auto`, the keyboard shortcuts (`data-keyboard-shortcut`) and the flash messages in the modules `Page`, `Keyboard` and `AlertSwal`
- `Austral:Pagination`: props `urls` (the URL of each page, page 1 first), `previousUrl` and `nextUrl`, used instead of the route `path`; `pagination.js` goes to the URL of the chosen page (`data-pagination-urls`)
- Component `confirm`: a form with `data-confirm` (texts of the buttons in `data-confirm-yes` / `data-confirm-no`) is sent only after the confirmation of the modal `#modal-confirm` (`templates/components/modal/confirm.html.twig`), without inline script
- Twig component `Austral:Headband`: the top bar of a page (title escaped, subtitle, picto or image, blocks `actions` and `bottom`), sticky by default; styles `assets/components/headband` (variables `--headband-*`). The component `sticky` keeps the bar at its height: only its part `[data-sticky-keep]` stays visible (`--sticky-offset`), the class `sticky` is set when the bar reaches its top (no more threshold of 60 pixels)
- List theme `@AustralDesign/list/austral-list.html.twig` and component `Austral:List` (props `list`, `theme`): the whole markup of the lists, list-bundle only builds the view (the bundle does not depend on list-bundle; view of austral/list-bundle 4: toolbar, table and list layouts, actions as `Austral:Button` in `Austral:Buttons`, groups of actions in a toast, switch drawn as the toggle of the forms (`--form-toggle-*`, mixin `toggle-button` of `_choice.scss`), choices, `Austral:Pagination`, empty state) and filter theme `@AustralDesign/filter/austral-filter.html.twig` (view of austral/filter-bundle 4: `Austral:Title`, `Austral:Button`, chips of the active values), with their styles `assets/components/list` and `assets/components/filter` (variables `--list-*`, `--filter-*`)
- Storybook of the components and guides (`storybook/`)
- `encore.mjs`: option `illustrations` of `configureAustralDesign()` (with `exports: true`), the illustrations of the project shown in the Storybook after the logo of Austral, grouped by category in Guidelines/Illustrations: `[{ url: "/images/hero.png", category: "Pictures", background: "dark" }]`

### Changed

- **BREAKING** Structure recommended by Symfony: the resources are at the root of the package (`assets/`, `config/`, `public/`, `templates/`, `translations/`) instead of `src/Resources/`; `AustralDesignBundle::getPath()` returns the root of the package. The public URLs (`/bundles/australdesign/…`) do not change
- **BREAKING** The templates are in lowercase and kebab-case, one folder per component, without the level `Twig/` (`@AustralDesign/Twig/Components/Button/button.html.twig` → `@AustralDesign/components/button/button.html.twig`), and the form theme is `@AustralDesign/form/austral-layout.html.twig`
- The services are defined explicitly (no autowiring); the components are private services declared only by their tag `twig.component` (no `#[AsTwigComponent]` attribute)
- The pictos are the SVG files of `assets/svg`, named by their path (`austral-picto/check`, `loader/spinner`), rendered by `Austral:Picto` (the icon font `Austral-picto` is removed); configuration `austral_design.picto` (`paths` of the project, searched before the pictos of the bundle, which stay available; `default`)
- The components of the administration (actions, aside, collapse, context menu, counter, cropper, delete, multi-user, refresh value, search, sticky header, tab, toast, toggle, view by choice) are ported on the JavaScript core
- The dark theme of the administration is `body.dark` (`body.auto` follows the system)
- The root font size of the administration follows the font size chosen by the user and the browser zoom (WCAG 1.4.4): 1rem = 10px with the default font size, growing up to 12px on wide screens
- The build uses Webpack Encore 7 and requires Node.js 22.18 or higher
- **BREAKING** The wysiwyg editor uses SunEditor 3: `suneditor` `^3.4.3` instead of `^2.47.0` (`peerDependencies`). `LibLoader.suneditor()` returns `{ SunEditor, plugins, langs, CodeMirror }` (`lang` → `langs`) and loads the styles `suneditor/css/editor` and `suneditor/css/contents` instead of `suneditor/dist/css/suneditor.min.css`. CodeMirror 5 does not change
- Wysiwyg: options of SunEditor 3 (`externalLibs.codeMirror`, `elementWhitelist`, `attributeWhitelist`, `events`); only the plugins of the buttons of the toolbar are loaded; the search panel of SunEditor 3 is disabled (`finder_panel: false`: it injects a `<style>` without nonce, refused by the strict CSP of the administration); the textarea receives the cleaned HTML of the editor, as `getContents()` in 2.x. The toolbar, the cleaning of the pasted content and the options of the Wysiwyg field of form-bundle do not change
- Wysiwyg: the editor has the styles of SunEditor 3 (variables `--se-*`) until the style of the wysiwyg is rewritten
- **BREAKING** Wysiwyg: `style` is no longer in the attribute whitelist (`attributeWhitelist["*"]`: `lang|title|data-[a-z0-9-]+`): any CSS went through (full-screen overlay, loading of external URLs). The inline styles go through the style filter of SunEditor 3 (`tagStyles`): `text-align`, `margin`, `margin-left`, `margin-right` and `line-height` are kept on the lines (`p`, `div`, `li`…); with the default toolbar, `color`, `background-color`, `font-size` and `font-family` are removed (SunEditor 3 keeps them only when its plugins `fontColor`, `backgroundColor`, `fontSize`, `font` are loaded). A content of 3.1 with these styles loses them the next time it is edited in the administration

### Fixed

- Pictos of the components built in JavaScript (buttons of the datepicker and of the timepicker, address autocomplete): the `IconRegistry` was empty (`window.AUSTRAL_PICTOS_URL` was set nowhere) and the pictos were called without their folder (`cross` instead of `austral-picto/cross`). The pictos used in JavaScript are now in `assets/dom/pictos.js` (generated by `npm run icons`) and registered when the registry is created; `window.AUSTRAL_PICTOS_URL` is no longer read; `IconRegistry.register(name, source)` stores `{keyname, source}` like the other pictos
- Keyboard shortcuts read `data-keyboard-shortcut`, the attribute written by list-bundle (3.1 read `data-keybord-shortcut`)
- Wysiwyg: the attribute whitelist `data-.+` let through a `href` or `src` in `javascript:` written after a `data-*` attribute (`<a data-x="1" href="javascript:...">`); it is replaced by `data-[a-z0-9-]+`

### Removed

- The templates of 3.1 (`Components/*`, `Guidelines/*`, `SVG/*`) and the popin, replaced by the Twig components
- The scripts of the guideline of the content blocks (`guideline`, `guideline-components`: CodeMirror view of the code, preview of the website in an iframe), no longer used
- The global `window.Austral` of 3.1: import from `@austral/design`
- The build configuration for WebpackEncoreBundle (`webpack_encore.builds`)

## [3.1.0] - 2022-02-10

- Adding Collapse components
- Adding Tab components
- Changed link selection for component blocks and wysiwyg
- Fix multi bug in the templates, scss and javascript

## [3.0.0] - 2021-02-10

- Created new repository and new branch in to Github
- Changed the project License to the MIT
- Writing and publish documentation
- Add to Packagist Service for installation with composer

## 2.x and 1.x

These versions were not open source and have no public documentation.

[Unreleased]: https://github.com/austral-project/design-bundle/compare/v3.1.3...4.x
[3.1.0]: https://github.com/austral-project/design-bundle/compare/v3.0.0...v3.1.0
[3.0.0]: https://github.com/austral-project/design-bundle/releases/tag/v3.0.0
