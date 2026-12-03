/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// stories/Link.stories.js
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

const argTypes = {
  areaTheme: {
    name: 'Area color theme',
    description: 'Change the area color',
    options: ["", 'area-secondary-theme', 'area-dark-theme'],
    control: {type: 'select', required: true},
    table: {
      type: {summary: 'string'},
      defaultValue: {summary: ''}
    }
  },
  level: {
    name: 'Level',
    description: 'Level of navigation',
    control: {type: 'number'},
    table: {
      type: {summary: 'integer'},
      defaultValue: {summary: 1}
    }
  },
  maxLevel: {
    name: 'Max Level',
    description: 'Max level of navigation',
    control: {type: 'number'},
    table: {
      type: {summary: 'integer'},
      defaultValue: {summary: 2}
    }
  },
};

const args = {
  areaTheme: "default",
  level: 1,
  maxLevel: 2,
};

export default {
  viewMode: 'canvas',
  tags: ['autodocs'],
  argTypes,
  render: (args) => ({
    template: twig`
      <div class="area-container area-storybook-demo {{ areaTheme }}">
        <twig:Austral:Navigation
            level="{{ level }}"
            maxLevel="{{ maxLevel }}"
            items="{{ [
              {
                active: true,
                keyname: 'homepage',
                entitled: 'Homepage',
                url: '#',
                picto: 'austral-picto/home'
              },
              {
                active: false,
                keyname: 'security',
                entitled: 'Security',
                url: '#',
                picto: 'austral-picto/user',
                children: [
                  {
                    active: false,
                    keyname: 'Group',
                    entitled: 'Group',
                    url: '#',
                    picto: 'austral-picto/user'
                  },
                  {
                    active: false,
                    keyname: 'User',
                    entitled: 'User',
                    url: '#',
                    picto: 'austral-picto/user'
                  },
                ]
              }


            ] }}"
          ></twig:Austral:Navigation>
      </div>
      `
  }),
};

export const Default = {
  args: args
};
