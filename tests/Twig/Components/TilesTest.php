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

namespace Austral\DesignBundle\Tests\Twig\Components;

use Austral\DesignBundle\Twig\Components\Tiles\Tiles;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

/**
 * The tiles of Austral:Tiles: the color by position (1 to 6, then again), the illustration of the picto in that
 * color ("folder" without picto), none for an image or a picto of the design system.
 */
final class TilesTest extends TestCase
{
  public function testTheColorFollowsThePosition(): void
  {
    $tiles = Tiles::normalize(array_fill(0, 8, ['entitled' => 'Tile']));

    self::assertSame([1, 2, 3, 4, 5, 6, 1, 2], array_column($tiles, 'color'));
    self::assertSame(4, Tiles::normalize([['entitled' => 'Tile', 'color' => 4]])[0]['color'], 'A color given wins.');
  }

  public function testTheIllustration(): void
  {
    [$picto, $none, $image, $design] = Tiles::normalize([
      ['entitled' => 'Redirections', 'picto' => 'link'],
      ['entitled' => 'Folder', 'picto' => null],
      ['entitled' => 'Domain', 'image' => '/uploads/logo.png', 'picto' => 'domain'],
      ['entitled' => 'Users', 'picto' => 'austral-picto/user'],
    ]);

    self::assertSame('bundles/australdesign/images/tile-picto/color-1/austral-icon-link.svg', $picto['illustration']);
    self::assertSame('bundles/australdesign/images/tile-picto/color-2/austral-icon-folder.svg', $none['illustration']);
    self::assertNull($image['illustration'], 'The image is shown.');
    self::assertNull($design['illustration'], 'The picto of the design system is shown.');
  }

  public function testTheDefaults(): void
  {
    $tile = Tiles::normalize([['entitled' => 'Tile']])[0];

    self::assertSame('#', $tile['url']);
    self::assertFalse($tile['translate']);
    self::assertNull($tile['keyname']);
    self::assertSame([], $tile['attributes']);
    self::assertSame('austral', new Tiles()->preMount([])['translationDomain']);
  }

  public function testAnEntitledIsRequired(): void
  {
    $this->expectException(MissingOptionsException::class);
    Tiles::normalize([['url' => '/']]);
  }

  public function testAColorOutOfTheSixIsRefused(): void
  {
    $this->expectException(InvalidOptionsException::class);
    Tiles::normalize([['entitled' => 'Tile', 'color' => 7]]);
  }
}
