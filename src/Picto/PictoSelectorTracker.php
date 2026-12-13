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

namespace Austral\DesignBundle\Picto;

use Symfony\Contracts\Service\ResetInterface;

/**
 * Austral Picto Selector Tracker.
 *
 * The selector of the pictos (Austral:Form:Fields:PictoSelector) is shared by every field Austral:Form:Fields:Picto
 * of a page: the first field rendered in a request renders it, the others do not. Reset between two requests
 * (kernel.reset).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class PictoSelectorTracker implements ResetInterface
{
  /**
   * @var bool the selector is rendered in the current request
   */
  private bool $rendered = false;

  /**
   * claim
   * True for the first call of the request (the caller renders the selector), false after.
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
