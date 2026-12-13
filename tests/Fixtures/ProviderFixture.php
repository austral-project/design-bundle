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

namespace Austral\DesignBundle\Tests\Fixtures;

use Austral\DesignBundle\Picto\PictoProviderInterface;

/**
 * A provider of pictos of the tests: the pictos of the library "brands", an SVG with the name of the picto as id.
 */
final class ProviderFixture implements PictoProviderInterface
{
  /**
   * {@inheritDoc}
   */
  public function find(string $name): ?string
  {
    return str_starts_with($name, 'brands/') ? '<svg id="'.str_replace('/', '-', $name).'"/>' : null;
  }
}
