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

namespace Austral\DesignBundle;

use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Austral Design Bundle.
 *
 * Its resources follow the structure recommended by Symfony, at the root of the package: config/, templates/,
 * translations/, assets/ (sources of the design system) and public/ (images, copied by assets:install).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class AustralDesignBundle extends Bundle
{
  /**
   * {@inheritDoc}
   */
  public function getPath(): string
  {
    // Modern structure: config/, templates/, translations/, assets/ and public/ are at the root of the bundle
    return \dirname(__DIR__);
  }
}
