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

use Austral\DesignBundle\Twig\Components\Pagination\Pagination;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\IdentityTranslator;

/**
 * Austral:Pagination with the URLs of the pages given by the caller (e.g. the view of a list) instead of a route.
 */
final class PaginationTest extends TestCase
{
  public function testWithoutUrlsByDefault(): void
  {
    $data = new Pagination(new IdentityTranslator())->preMount(['currentPage' => 2, 'totalPages' => 3]);

    self::assertSame([], $data['urls']);
    self::assertNull($data['previousUrl']);
    self::assertNull($data['nextUrl']);
  }

  public function testTheUrlsArePageOneFirst(): void
  {
    $data = new Pagination(new IdentityTranslator())->preMount([
      'currentPage' => 2,
      'totalPages' => 3,
      'urls' => [1 => '/list?p=1', 2 => '/list?p=2', 3 => '/list?p=3'],
      'previousUrl' => '/list?p=1',
      'nextUrl' => '/list?p=3',
    ]);

    self::assertSame(['/list?p=1', '/list?p=2', '/list?p=3'], $data['urls']);
    self::assertSame('/list?p=1', $data['previousUrl']);
    self::assertSame('/list?p=3', $data['nextUrl']);
  }
}
