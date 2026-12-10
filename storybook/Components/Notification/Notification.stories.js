/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Notifications: the flash messages of the page, a stack fixed on the screen (module Notification). The markup of
// @AustralDesign/components/notification/notifications.html.twig (include() is not allowed in a story).
// In the page of the story: in the flow (position static), visible and staying on screen (data-notification-timeout="0").
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
};

export const FlashMessages = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <div class="notifications" style="position: static; width: 36rem; max-width: 100%;" data-notifications data-notifications-close="Close">
          <div class="notification notification-success is-visible" role="status" data-notification="success" data-notification-timeout="0">
            <p class="notification-text">The element is saved.</p>
            <button type="button" class="notification-close" data-notification-close aria-label="Close">
              <twig:Austral:Picto name="austral-picto/cross" size="sm"/>
            </button>
          </div>
          <div class="notification notification-info is-visible" role="status" data-notification="info" data-notification-timeout="0">
            <p class="notification-text">A new version is available.</p>
            <button type="button" class="notification-close" data-notification-close aria-label="Close">
              <twig:Austral:Picto name="austral-picto/cross" size="sm"/>
            </button>
          </div>
          <div class="notification notification-warning is-visible" role="status" data-notification="warning" data-notification-timeout="0">
            <p class="notification-text">The image is larger than 2 MB.</p>
            <button type="button" class="notification-close" data-notification-close aria-label="Close">
              <twig:Austral:Picto name="austral-picto/cross" size="sm"/>
            </button>
          </div>
          <div class="notification notification-error is-visible" role="alert" data-notification="error" data-notification-timeout="0">
            <p class="notification-text">The form has errors.</p>
            <button type="button" class="notification-close" data-notification-close aria-label="Close">
              <twig:Austral:Picto name="austral-picto/cross" size="sm"/>
            </button>
          </div>
        </div>
      </div>
    `
  }),
};
