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

use Austral\DesignBundle\Twig\Components\Tag\Tag;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

/**
 * The props of Austral:Tag: neutral, size md by default; the sizes and the colors of the design system only.
 */
final class TagTest extends TestCase
{
  public function testTheDefaults(): void
  {
    $data = new Tag()->preMount(['value' => 'Title']);

    self::assertSame('Title', $data['value']);
    self::assertSame('md', $data['size']);
    self::assertSame('neutral', $data['color']);
  }

  public function testTheSizesOfTheDesignSystemAreAccepted(): void
  {
    foreach (['sm', 'md', 'lg'] as $size)
    {
      self::assertSame($size, new Tag()->preMount(['size' => $size])['size']);
    }
  }

  public function testAnUnknownSizeIsRefused(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new Tag()->preMount(['size' => 'xl']);
  }

  public function testAnUnknownColorIsRefused(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new Tag()->preMount(['color' => 'danger']);
  }
}
