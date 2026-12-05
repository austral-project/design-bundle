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

use Austral\DesignBundle\Twig\Components\Headband\Headband;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

/**
 * The options of the headband: a sticky h1 by default, a title of a heading tag only.
 */
final class HeadbandTest extends TestCase
{
  public function testTheDefaults(): void
  {
    $data = new Headband()->preMount(['title' => 'Pages']);

    self::assertSame('h1', $data['htmlTag']);
    self::assertSame('Pages', $data['title']);
    self::assertTrue($data['sticky']);
    self::assertNull($data['subTitle']);
    self::assertNull($data['picto']);
    self::assertNull($data['image']);
  }

  public function testTheOtherAttributesAreKept(): void
  {
    $data = new Headband()->preMount(['title' => 'Pages', 'class' => 'admin-headband']);

    self::assertSame('admin-headband', $data['class']);
  }

  public function testTheTitleIsAHeading(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new Headband()->preMount(['htmlTag' => 'span']);
  }

  public function testStickyIsABoolean(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new Headband()->preMount(['sticky' => 'yes']);
  }
}
