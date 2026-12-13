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

use Austral\DesignBundle\Twig\Components\Aside\Aside;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

/**
 * The props of Austral:Aside: its id required, on the left and closable by default.
 */
final class AsideTest extends TestCase
{
  public function testTheDefaults(): void
  {
    $data = new Aside()->preMount(['id' => 'filters']);

    self::assertSame('filters', $data['id']);
    self::assertNull($data['title']);
    self::assertSame('h2', $data['titleTag']);
    self::assertSame('left', $data['position']);
    self::assertTrue($data['closable']);
    self::assertNull($data['closeLabel'], 'The translation of actions.close.');
  }

  public function testTheOtherAttributesAreKept(): void
  {
    $data = new Aside()->preMount(['id' => 'settings', 'position' => 'right', 'class' => 'size-md', 'data-panel' => 'add']);

    self::assertSame('right', $data['position']);
    self::assertSame('size-md', $data['class']);
    self::assertSame('add', $data['data-panel']);
  }

  public function testAnIdIsRequired(): void
  {
    $this->expectException(MissingOptionsException::class);
    new Aside()->preMount([]);
  }

  public function testAnEmptyIdIsRefused(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new Aside()->preMount(['id' => ' ']);
  }

  public function testAnUnknownPositionIsRefused(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new Aside()->preMount(['id' => 'filters', 'position' => 'top']);
  }
}
