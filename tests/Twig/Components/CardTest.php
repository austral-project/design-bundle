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

use Austral\DesignBundle\Twig\Components\Card\Card;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

/**
 * The props of Austral:Card: not collapsible and open by default; a collapsible card always has an id (its toggle button
 * controls its body).
 */
final class CardTest extends TestCase
{
  public function testTheDefaults(): void
  {
    $data = new Card()->preMount([]);

    self::assertNull($data['id']);
    self::assertNull($data['title']);
    self::assertSame('h3', $data['titleTag']);
    self::assertFalse($data['collapsible']);
    self::assertTrue($data['open']);
    self::assertNull($data['toggleLabel'], 'The translation of actions.toggle.');
  }

  public function testACollapsibleCardHasAnId(): void
  {
    $card = new Card();
    $card->collapsible = true;
    $card->postMount([]);

    self::assertMatchesRegularExpression('/^card-[0-9a-f]{12}$/', (string) $card->id);

    $given = new Card();
    $given->collapsible = true;
    $given->id = 'block-1';
    $given->postMount([]);
    self::assertSame('block-1', $given->id, 'An id given is kept.');

    $static = new Card();
    $static->postMount([]);
    self::assertNull($static->id, 'No id needed when it is not collapsible.');
  }

  public function testAnUnknownTitleTagIsRefused(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new Card()->preMount(['titleTag' => 'div']);
  }
}
