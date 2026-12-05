/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Sortable: elements sorted by drag and drop (sortable.js, SortableJS).
import { twig } from '@sensiolabs/storybook-symfony-webpack5';

export default {
  viewMode: 'docs',
  tags: ['autodocs'],
};

export const Default = {
  render: () => ({
    template: twig`
      <div class="area-container area-storybook-demo section-theme-primary">
        <ul class="storybook-demo-column" data-sortable="" data-sortable-draggable="li">
          <li class="storybook-demo-item"><span data-position-view="">1</span> Homepage</li>
          <li class="storybook-demo-item"><span data-position-view="">2</span> News</li>
          <li class="storybook-demo-item"><span data-position-view="">3</span> Contact</li>
        </ul>
      </div>
    `
  }),
};
