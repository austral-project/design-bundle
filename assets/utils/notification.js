/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import DomEventManager from "@austral/design/core/events";

/**
 * notify
 * Shows a notification of the design system (module Notification, loaded by the page). Without the module, nothing
 * is shown.
 *
 * @param {{text: string, status?: "success"|"info"|"warning"|"error", timeout?: number}} options timeout in ms (0: stays)
 *
 * @return {void}
 */
export const notify = (options) => {
  DomEventManager.dispatch("notification::show", options);
};
