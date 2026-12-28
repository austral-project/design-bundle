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

use Austral\DesignBundle\Tests\Fixtures\DesignKernel;
use Austral\DesignBundle\Twig\Components\Tiles\Tiles;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;
use Twig\Environment;

/**
 * The tiles of Austral:Tiles: the color by position (1 to 6, then again), the illustration of the picto in that
 * color ("folder" without picto), none for an image or a picto of the design system; links or buttons; the size xs,
 * a picto only (the title visually hidden and in the attribute title).
 */
final class TilesTest extends KernelTestCase
{
  protected static function getKernelClass(): string
  {
    return DesignKernel::class;
  }

  /**
   * FrameworkBundle registers the ErrorHandler of Symfony when the kernel boots: it is removed after the test, as in
   * NavigationTest.
   */
  protected function tearDown(): void
  {
    parent::tearDown();
    while (true)
    {
      $handler = set_exception_handler(null);
      restore_exception_handler();
      if (!\is_array($handler) || !$handler[0] instanceof ErrorHandler)
      {
        break;
      }
      restore_exception_handler();
    }
  }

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

    self::assertNull($tile['url'], 'A tile of information without url.');
    self::assertFalse($tile['translate']);
    self::assertNull($tile['keyname']);
    self::assertSame([], $tile['attributes']);
    self::assertSame('austral', new Tiles()->preMount([])['translationDomain']);
    self::assertSame('a', new Tiles()->preMount([])['htmlTag'], 'Links by default.');
    self::assertSame('md', new Tiles()->preMount([])['size']);
    self::assertSame('soft', new Tiles()->preMount([])['theme'], 'The color of their position by default.');
    self::assertTrue(new Tiles()->preMount([])['pictoBackground'], 'A picto of the design system on its coloured square by default.');
  }

  public function testThePictoCanBeWithoutBackground(): void
  {
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $tiles = ['tiles' => [['entitled' => 'User', 'picto' => 'austral-picto/user']]];

    $html = $twig->createTemplate('<twig:Austral:Tiles pictoBackground="{{ false }}" tiles="{{ tiles }}"/>')->render($tiles);
    self::assertMatchesRegularExpression('/<ul\s+class="tiles-area size-md theme-soft picto-background-none"/', $html);

    $html = $twig->createTemplate('<twig:Austral:Tiles tiles="{{ tiles }}"/>')->render($tiles);
    self::assertStringNotContainsString('picto-background-none', $html, 'With its background by default.');
  }

  public function testAPictoBackgroundThatIsNotABoolIsRefused(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new Tiles()->preMount(['pictoBackground' => 'no']);
  }

  public function testTheThemesOfTheDesignSystemAreAccepted(): void
  {
    foreach (['soft', 'outline'] as $theme)
    {
      self::assertSame($theme, new Tiles()->preMount(['theme' => $theme])['theme']);
    }
  }

  public function testAnUnknownThemeIsRefused(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new Tiles()->preMount(['theme' => 'solid']);
  }

  public function testTheSizesOfTheDesignSystemAreAccepted(): void
  {
    foreach (['xs', 'sm', 'md', 'lg'] as $size)
    {
      self::assertSame($size, new Tiles()->preMount(['size' => $size])['size']);
    }
  }

  public function testAnUnknownSizeIsRefused(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new Tiles()->preMount(['size' => 'xl']);
  }

  public function testTheTilesCanBeButtons(): void
  {
    $data = new Tiles()->preMount(['htmlTag' => 'button', 'tiles' => [['entitled' => 'Text', 'attributes' => ['data-type' => 'text', 'draggable' => 'true']]]]);

    self::assertSame('button', $data['htmlTag']);
    self::assertSame(['data-type' => 'text', 'draggable' => 'true'], $data['tiles'][0]['attributes'], 'The attributes of the button.');
  }

  public function testAnUnknownHtmlTagIsRefused(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new Tiles()->preMount(['htmlTag' => 'span']);
  }

  public function testTheValueAndTheTilesOfInformation(): void
  {
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $tiles = ['tiles' => [['entitled' => 'Urls', 'picto' => 'link', 'value' => 15], ['entitled' => 'Private <b>', 'picto' => 'link', 'value' => '0']]];

    $html = $twig->createTemplate('<twig:Austral:Tiles tiles="{{ tiles }}"/>')->render($tiles);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);
    $xpath = new \DOMXPath($document);
    self::assertSame(2, $xpath->query('//li/div[contains(@class, "tile-link")][contains(@class, "tile-info")]')->length, 'Without url: neither a link nor a button.');
    self::assertSame(0, $xpath->query('//a | //button')->length);
    self::assertSame('15', $xpath->evaluate('string(//li[1]/div/span[@class="tile-value"])'));
    self::assertSame('tile-title', $xpath->evaluate('string(//li[1]/div/span[@class="tile-value"]/following-sibling::span[1]/@class)'), 'The value above the title.');
    self::assertSame('0', $xpath->evaluate('string(//li[2]/div/span[@class="tile-value"])'), 'A value 0 is shown.');
    self::assertStringNotContainsString('<b>', $html);

    $html = $twig->createTemplate('<twig:Austral:Tiles tiles="{{ tiles }}"/>')->render(['tiles' => [['entitled' => 'Pages', 'url' => '/pages'], ['entitled' => 'Domains', 'value' => 3]]]);
    self::assertStringNotContainsString('<span class="tile-value">', explode('</li>', $html)[0], 'No value: no element.');
    self::assertStringContainsString('href="/pages"', $html);
    self::assertSame(1, substr_count($html, 'tile-info'), 'Links and tiles of information together.');
  }

  public function testAValueThatIsNotANumberOrATextIsRefused(): void
  {
    $this->expectException(InvalidOptionsException::class);
    Tiles::normalize([['entitled' => 'Tile', 'value' => ['15']]]);
  }

  public function testTheTextUnderTheTitle(): void
  {
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $tiles = ['tiles' => [['entitled' => 'Users', 'url' => '/users', 'text' => 'The accounts <b>'], ['entitled' => 'Trash', 'url' => '/trash', 'text' => '']]];

    $html = $twig->createTemplate('<twig:Austral:Tiles tiles="{{ tiles }}"/>')->render($tiles);
    [$first, $second] = explode('</li>', $html);
    self::assertMatchesRegularExpression('~<span class="tile-title">Users</span><span class="tile-text">The accounts &lt;b&gt;</span></a>~', $first);
    self::assertStringContainsString('tile-with-text', $first);
    self::assertStringNotContainsString('text', str_replace('tile-title', '', $second), 'No text: no element, no class.');

    $html = $twig->createTemplate('<twig:Austral:Tiles size="xs" tiles="{{ tiles }}"/>')->render($tiles);
    self::assertStringNotContainsString('tile-text', $html, 'A picto only.');
    self::assertStringNotContainsString('tile-with-text', $html);
  }

  public function testATextThatIsNotATextIsRefused(): void
  {
    $this->expectException(InvalidOptionsException::class);
    Tiles::normalize([['entitled' => 'Tile', 'text' => 15]]);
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

  public function testTheSizeXsIsAPictoOnly(): void
  {
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate('<twig:Austral:Tiles htmlTag="button" size="xs" theme="outline" tiles="{{ tiles }}"/>')->render(['tiles' => [
      ['entitled' => 'Cog <b>', 'image' => '/icons/cog.svg', 'attributes' => ['data-value' => 'cog']],
      ['entitled' => 'User', 'picto' => 'austral-picto/user', 'attributes' => ['title' => 'A given title']],
    ]]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);
    $xpath = new \DOMXPath($document);

    self::assertSame(1, $xpath->query('//ul[contains(@class, "tiles-area")][contains(@class, "size-xs")][contains(@class, "theme-outline")]')->length);
    $first = '//li[1]/button[@data-value="cog"]';
    self::assertSame('Cog <b>', $xpath->evaluate('string('.$first.'/@title)'), 'The title in the attribute title, escaped.');
    self::assertSame('Cog <b>', $xpath->evaluate('string('.$first.'/span[contains(@class, "tile-title")][contains(@class, "visually-hidden")])'), 'The title for the screen readers.');
    self::assertSame('/icons/cog.svg', $xpath->evaluate('string('.$first.'/span[contains(@class, "tile-image")]/img/@src)'));
    self::assertSame('A given title', $xpath->evaluate('string(//li[2]/button/@title)'), 'The title of the attributes is kept.');
    self::assertSame(1, $xpath->query('//li[2]/button/@title')->length, 'One attribute title.');
    self::assertStringNotContainsString('<b>', $html);

    $html = $twig->createTemplate('<twig:Austral:Tiles size="sm" tiles="{{ tiles }}"/>')->render(['tiles' => [['entitled' => 'Users', 'picto' => 'austral-picto/user']]]);
    self::assertStringNotContainsString('visually-hidden', $html, 'The other sizes show their title.');
    self::assertStringNotContainsString('title="', $html);
  }
}
