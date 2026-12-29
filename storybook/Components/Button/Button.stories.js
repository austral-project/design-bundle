/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Button: Austral:Button (a, span or button), its theme, color, size, pictos and texts.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';
import { PictoParser } from '../../_helper/PictoParser';

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  render: (args) => ({
    tags: ['autodocs'],
    template: twig`
      <div class="section-container section-storybook-demo {{ sectionTheme }}">
        <twig:Austral:Button
          htmlTag="{{ htmlTag }}"
          entitled="{{ entitled }}"
          title="{{ title }}"
          href="{{ href }}"
          size="{{ size }}"
          align="{{ align }}"
          target="{{ target }}"
          theme="{{ theme }}"
          color="{{ color }}"
          disabled="{{ disabled }}"
          full="{{ full }}"
          hideEntitled="{{ hideEntitled }}"
          additional="{{ additional }}"
          additionalUppercase="{{ additionalUppercase ?? true }}"
          animate="{{ animate }}"
          pictoLoad="{{ pictoLoad }}"
        >
          ${args.picto ? '<twig:block name="picto"><twig:Austral:Picto name="'+args.picto+'" /></twig:block>' : ''}
          ${args.pictoRight ? '<twig:block name="pictoRight"><twig:Austral:Picto name="'+args.pictoRight+'"/></twig:block>' : ''}
        </twig:Austral:Button>
      </div>
    `
  })
};

const argTypes = {
  sectionTheme: {
    name: 'Section color theme',
    description: 'Change the area color',
    options: ['section-theme-primary', 'section-theme-secondary'],
    control: {type: 'select', required: true},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'section-theme-primary'}
    }
  },
  htmlTag: {
    name: 'Html Tag',
    description: 'Tag of the button',
    options: ['a', 'span', 'button'],
    control: {type: 'select', required: true},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'button'}
    }
  },
  theme: {
    name: 'Theme',
    description: 'Theme of the button',
    options: ["solid", "soft", "outline", "ghost", "link"],
    control: {type: 'radio', required: true},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'solid'}
    }
  },
  color: {
    name: 'Color',
    description: 'Color of the button',
    options: ['primary', 'secondary', "tertiary"],
    control: {type: 'radio', required: true},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'primary'}
    }
  },
  size: {
    name: 'Size',
    description: 'Size of the button',
    options: ['lg', 'md', 'sm', 'xs'],
    control: {type: 'radio', required: true},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'md'}
    }
  },
  align: {
    name: 'Align',
    description: 'centered: content in the middle; extended: entitled and picto at both ends',
    options: ['centered', 'extended'],
    control: {type: 'radio', required: true },
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'centered'}
    }
  },
  entitled: {
    name: 'Entitled',
    description: 'Entitled',
    control: {type: 'text'},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'null'}
    }
  },
  additional: {
    name: 'Additional text',
    description: 'Text after the entitled',
    control: {type: 'text'},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'null'}
    }
  },
  additionalUppercase: {
    name: 'Additional text in uppercase',
    description: 'false: the additional text as it is written (a path, a code)',
    control: {type: 'boolean'},
    table: {
      type: {summary: 'boolean'},
      defaultValue: {summary: 'true'}
    }
  },
  title: {
    name: 'Title',
    description: 'Attribute title',
    control: {type: 'text'},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'null'}
    }
  },
  href: {
    name: 'URL',
    description: 'Link url',
    control: {type: 'text', required: false},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'null'}
    }
  },
  disabled: {
    name: 'Disabled',
    description: 'Disabled button',
    control: {type: 'boolean'},
  },
  full: {
    name: 'Full',
    description: 'Width of its container',
    control: {type: 'boolean'},
  },
  hideEntitled: {
    name: 'Hide entitled',
    description: 'Only the picto (the entitled stays for the screen readers)',
    control: {type: 'boolean'},
  },
  animate: {
    name: 'Animate',
    description: 'Entitled animated on hover (data-button-animate)',
    control: {type: 'boolean'},
  },
  pictoLoad: {
    name: 'Loading',
    description: 'Picto of loading, shown with the class load (button-loading)',
    control: {type: 'boolean'},
  },
  target: {
    name: 'Target',
    description: 'Target attribute',
    options: ['', '_blank'],
    control: {type: 'select', required: false},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'null'}
    }
  },
  picto: {
    name: 'Picto left & center',
    description: 'Picto to the left of the entitled or replace the entitled',
    options: PictoParser.getsKey("all", true),
    control: {type: 'select', required: false},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'null'}
    }
  },
  pictoRight: {
    name: 'Picto right',
    description: 'Picto to the right of the entitled',
    options: PictoParser.getsKey("all", true),
    control: {type: 'select', required: false},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: 'null'}
    }
  },
};

const args = {
  sectionTheme: "section-theme-primary",
  htmlTag: "button",
  entitled: "Button CTA",
  additional: "",
  title: "",
  href: null,
  size: "md",
  align: "centered",
  target: "",
  theme: "solid",
  color: "primary",
  disabled: false,
  full: false,
  hideEntitled: false,
  animate: false,
  pictoLoad: false,
  picto: "",
  pictoRight: "",
};

export const Default = {
  tags:     ['autodocs', '!dev'],
  argTypes: argTypes,
  args:     args,
};

// One story by theme: a line by color, a column by option
const colors = ["primary", "secondary", "tertiary"];
const plus = '<twig:block name="picto"><twig:Austral:Picto name="austral-picto/plus"/></twig:block>';
const arrow = '<twig:block name="pictoRight"><twig:Austral:Picto name="austral-picto/arrow-right"/></twig:block>';

/**
 * A grid of variants (Storybook only): a header line, then a line by variant with its name.
 *
 * @param {string[]} headers - Names of the columns.
 * @param {Array<[string, string[]]>} lines - Name of the line and its cells.
 * @return {string}
 */
const grid = (headers, lines) => `
  <div class="section-storybook-demo storybook-variants {{ sectionTheme }}" style="--storybook-variants-columns: ${headers.length}">
    <span></span>${headers.map((header) => `<span>${header}</span>`).join("")}
    ${lines.map(([name, cells]) => `<span>${name}</span>${cells.join("")}`).join("\n")}
  </div>`;

const button = (attributes, blocks = "") => `<twig:Austral:Button htmlTag="button" ${attributes}>${blocks}</twig:Austral:Button>`;

const theme = (name) => ({
  argTypes: {sectionTheme: argTypes.sectionTheme, size: argTypes.size},
  args:     {sectionTheme: "section-theme-primary", size: "md"},
  render:   () => ({
    template: twig`${grid(
      ["Entitled", "Picto left", "Picto right", "Picto left and right", "Picto only", "Additional", "Loading", "Disabled"],
      colors.map((color) => {
        const base = `theme="${name}" color="${color}" size="{{ size }}"`;
        return [color, [
          button(`${base} entitled="Button"`),
          button(`${base} entitled="Add"`, plus),
          button(`${base} entitled="Next"`, arrow),
          button(`${base} entitled="Add"`, plus + arrow),
          button(`${base} entitled="Add" hideEntitled="{{ true }}"`, plus),
          button(`${base} entitled="Cart" additional="(3)"`),
          button(`${base} entitled="Save" pictoLoad="{{ true }}" class="load"`),
          button(`${base} entitled="Button" disabled="{{ true }}"`),
        ]];
      })
    )}`
  }),
});

export const ThemeSolid = theme("solid");
export const ThemeSoft = theme("soft");
export const ThemeOutline = theme("outline");
export const ThemeGhost = theme("ghost");
export const ThemeLink = theme("link");

// The other options, on the theme solid: sizes, alignment and width, tags, animation, current
const option = (headers, lines) => ({
  argTypes: {sectionTheme: argTypes.sectionTheme},
  args:     {sectionTheme: "section-theme-primary"},
  render:   () => ({template: twig`${grid(headers, lines)}`}),
});

export const Sizes = option(
  ["Entitled", "Picto left", "Picto only"],
  ["lg", "md", "sm", "xs"].map((size) => [size, [
    button(`size="${size}" entitled="Button"`),
    button(`size="${size}" entitled="Add"`, plus),
    button(`size="${size}" entitled="Add" hideEntitled="{{ true }}"`, plus),
  ]]),
);

export const AlignAndFull = option(
  ["Full width"],
  [
    ["centered", [`<div style="width: 32rem">${button('align="centered" full="{{ true }}" entitled="Add"', plus + arrow)}</div>`]],
    ["extended", [`<div style="width: 32rem">${button('align="extended" full="{{ true }}" entitled="Add"', plus + arrow)}</div>`]],
  ],
);

export const Tags = option(
  ["Tag"],
  [
    ["button", [button('entitled="Button"')]],
    ["a", [`<twig:Austral:Button htmlTag="a" href="#" entitled="Link"/>`]],
    ["span", [`<twig:Austral:Button htmlTag="span" entitled="Span"/>`]],
  ],
);

export const States = option(
  ["Solid", "Link"],
  [
    ["animate", [button('entitled="Hover me"'), button('theme="link" entitled="Hover me"')]],
    ["current", [button('entitled="Current" class="current"'), button('theme="link" entitled="Current" class="current"', plus)]],
  ],
);
