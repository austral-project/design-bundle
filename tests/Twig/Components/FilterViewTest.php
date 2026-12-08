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

use Austral\DesignBundle\Twig\Components\Filter\FilterView;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

/**
 * The options of Austral:Filter: a view of a group of filters (id, action, active) and the theme of the design system
 * by default.
 */
final class FilterViewTest extends TestCase
{
  private const array FILTER = ['id' => 'pages-filter-default', 'action' => '/pages', 'active' => []];

  public function testTheThemeOfTheDesignSystemByDefault(): void
  {
    $data = new FilterView()->preMount(['filter' => self::FILTER]);

    self::assertSame('@AustralDesign/filter/austral-filter.html.twig', $data['theme']);
  }

  public function testAThemeOfTheApplication(): void
  {
    $data = new FilterView()->preMount(['filter' => self::FILTER, 'theme' => '@App/filter/filter.html.twig']);

    self::assertSame('@App/filter/filter.html.twig', $data['theme']);
  }

  public function testTheFilterIsRequired(): void
  {
    $this->expectException(MissingOptionsException::class);
    new FilterView()->preMount([]);
  }

  public function testTheFilterIsAView(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new FilterView()->preMount(['filter' => ['title' => 'Not a view']]);
  }
}
