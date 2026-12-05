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

use Austral\DesignBundle\Twig\Components\List\ListView;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

/**
 * The options of Austral:List: a view of a list (name, layout, rows) and the theme of the design system by default.
 */
final class ListViewTest extends TestCase
{
  public function testTheThemeOfTheDesignSystemByDefault(): void
  {
    $data = new ListView()->preMount(['list' => ['name' => 'pages', 'layout' => 'table', 'rows' => []]]);

    self::assertSame('@AustralDesign/list/austral-list.html.twig', $data['theme']);
  }

  public function testAThemeOfTheApplication(): void
  {
    $data = new ListView()->preMount(['list' => ['name' => 'pages', 'layout' => 'table', 'rows' => []], 'theme' => '@AustralAdmin/list/austral-admin-list.html.twig']);

    self::assertSame('@AustralAdmin/list/austral-admin-list.html.twig', $data['theme']);
  }

  public function testTheListIsRequired(): void
  {
    $this->expectException(MissingOptionsException::class);
    new ListView()->preMount([]);
  }

  public function testTheListIsAView(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new ListView()->preMount(['list' => ['title' => 'Not a view']]);
  }
}
