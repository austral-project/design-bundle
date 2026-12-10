/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Notifications: the flash messages of the page, a stack fixed on the screen (module Notification).
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
};

export const FlashMessages = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        {{ include('@AustralDesign/components/notification/notifications.html.twig', {flashes: {
          success: ['The element is saved.'],
          info: ['A new version is available.'],
          warning: ['The image is larger than 2 MB.'],
          error: ['The form has errors.']
        }}) }}
      </div>
    `
  }),
};
