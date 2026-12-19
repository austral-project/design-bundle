<?php

/*
 * This file is part of the Austral Design Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Austral\DesignBundle\EntityModal;

use Symfony\Contracts\Service\ResetInterface;

/**
 * Austral Entity Modal Tracker.
 *
 * The modal of the selects of an entity (Austral:Form:Fields:EntityModal, a <template>) is shared by every select of a
 * page that creates or edits its entity in a modal: the first one rendered in a request renders it, the others do not.
 * Reset between two requests (kernel.reset).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class EntityModalTracker implements ResetInterface
{
  /**
   * @var bool the modal is rendered in the current request
   */
  private bool $rendered = false;

  /**
   * claim
   * True for the first call of the request (the caller renders the modal), false after.
   *
   * @return bool
   */
  public function claim(): bool
  {
    if ($this->rendered)
    {
      return false;
    }
    $this->rendered = true;

    return true;
  }

  /**
   * {@inheritDoc}
   */
  public function reset(): void
  {
    $this->rendered = false;
  }
}
