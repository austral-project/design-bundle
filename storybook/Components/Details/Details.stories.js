/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Details: a card of lines label / value (a configuration, the detail of an element), its title above it.
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
};

export const Service = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-secondary">
        <div class="section-storybook-demo">
          <twig:Austral:Details title="Messenger" items="{{ [
            {label: 'Command', value: 'messenger:consume'},
            {label: 'Status', status: 'neutral', statusLabel: 'Disabled'},
          ] }}"/>
        </div>
      </div>
    `
  }),
};

export const Folder = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-secondary">
        <div class="section-storybook-demo">
          <twig:Austral:Details items="{{ [
            {label: 'Path of the folder', value: '/home/www-data/website/public/uploads'},
            {label: 'Readable', status: 'success', statusLabel: 'Enabled'},
            {label: 'Writable', status: 'success', statusLabel: 'Enabled'},
            {label: 'Permissions', description: 'The web server must not execute the files of this folder.', status: 'error', statusLabel: '0755'},
          ] }}"/>
        </div>
      </div>
    `
  }),
};

export const Values = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-secondary">
        <div class="section-storybook-demo">
          <twig:Austral:Details title="Page · image" items="{{ [
            {label: 'Maximum size', value: '5M'},
            {label: 'MIME types accepted', value: ['image/png', 'image/jpeg', 'image/webp']},
            {label: 'Rule', status: 'warning', statusLabel: 'Warning', description: 'Without maximum size, any file can be sent.'},
          ] }}"/>
        </div>
      </div>
    `
  }),
};
