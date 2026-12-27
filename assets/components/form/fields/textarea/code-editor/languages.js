/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/**
 * Languages of the code editor, by the name given in data-code-editor: the mode of CodeMirror 5 and its loader, so that a
 * page only loads the modes of the languages it shows (the modes used by another one come with it). A name out of the
 * list is a text without colors.
 */
export default {
  bash: {
    mode: "text/x-sh",
    load: () => import(/* webpackChunkName: "codemirror-shell" */ "codemirror/mode/shell/shell")
  },
  css: {
    mode: "text/css",
    load: () => import(/* webpackChunkName: "codemirror-css" */ "codemirror/mode/css/css")
  },
  diff: {
    mode: "text/x-diff",
    load: () => import(/* webpackChunkName: "codemirror-diff" */ "codemirror/mode/diff/diff")
  },
  dockerfile: {
    mode: "text/x-dockerfile",
    load: () => import(/* webpackChunkName: "codemirror-dockerfile" */ "codemirror/mode/dockerfile/dockerfile")
  },
  dotenv: {
    mode: "text/x-properties",
    load: () => import(/* webpackChunkName: "codemirror-properties" */ "codemirror/mode/properties/properties")
  },
  html: {
    mode: "text/html",
    load: () => import(/* webpackChunkName: "codemirror-htmlmixed" */ "codemirror/mode/htmlmixed/htmlmixed")
  },
  ini: {
    mode: "text/x-ini",
    load: () => import(/* webpackChunkName: "codemirror-properties" */ "codemirror/mode/properties/properties")
  },
  js: {
    mode: "text/javascript",
    load: () => import(/* webpackChunkName: "codemirror-javascript" */ "codemirror/mode/javascript/javascript")
  },
  json: {
    mode: "application/json",
    load: () => import(/* webpackChunkName: "codemirror-javascript" */ "codemirror/mode/javascript/javascript")
  },
  markdown: {
    mode: "text/x-markdown",
    load: () => import(/* webpackChunkName: "codemirror-markdown" */ "codemirror/mode/markdown/markdown")
  },
  nginx: {
    mode: "text/x-nginx-conf",
    load: () => import(/* webpackChunkName: "codemirror-nginx" */ "codemirror/mode/nginx/nginx")
  },
  // An extract of PHP has colors without its opening tag
  php: {
    mode: { name: "php", startOpen: true },
    load: () => import(/* webpackChunkName: "codemirror-php" */ "codemirror/mode/php/php")
  },
  scss: {
    mode: "text/x-scss",
    load: () => import(/* webpackChunkName: "codemirror-css" */ "codemirror/mode/css/css")
  },
  sql: {
    mode: "text/x-sql",
    load: () => import(/* webpackChunkName: "codemirror-sql" */ "codemirror/mode/sql/sql")
  },
  twig: {
    mode: { name: "twig", base: "text/html" },
    load: () => Promise.all([
      import(/* webpackChunkName: "codemirror-htmlmixed" */ "codemirror/mode/htmlmixed/htmlmixed"),
      import(/* webpackChunkName: "codemirror-twig" */ "codemirror/mode/twig/twig")
    ])
  },
  xml: {
    mode: "application/xml",
    load: () => import(/* webpackChunkName: "codemirror-xml" */ "codemirror/mode/xml/xml")
  },
  yaml: {
    mode: "text/x-yaml",
    load: () => import(/* webpackChunkName: "codemirror-yaml" */ "codemirror/mode/yaml/yaml")
  }
};
