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
use Austral\DesignBundle\Twig\Components\Avatar\Avatar;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Twig\Environment;

/**
 * Austral Avatar Test.
 *
 * The background color of Austral:Avatar is the attribute fill of a circle: a hexadecimal color only, any other value is
 * left out, whatever the template receives. No attribute style: a strict Content Security Policy refuses it.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(Avatar::class)]
final class AvatarTest extends KernelTestCase
{
  /**
   * {@inheritDoc}
   */
  protected static function getKernelClass(): string
  {
    return DesignKernel::class;
  }

  /**
   * tearDown
   * FrameworkBundle registers the ErrorHandler of Symfony when the kernel boots: it is removed after the test, as in
   * ButtonTest.
   *
   * @return void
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

  /**
   * testAHexadecimalColorIsWritten
   *
   * @return void
   */
  public function testAHexadecimalColorIsWritten(): void
  {
    foreach (['#1c9152', '#ABC'] as $color)
    {
      self::assertSame($color, $this->fill($color));
    }
  }

  /**
   * @return iterable<string, array{string}>
   */
  public static function otherValues(): iterable
  {
    yield 'empty' => [''];
    yield 'name of a color' => ['red'];
    yield 'variable of the theme' => ['var(--color-1)'];
    yield 'end of the declaration' => ['red; background-image: url(https://evil.test/x)'];
    yield 'end of the attribute' => ['#abc" onmouseover="alert(1)'];
    yield 'line feed at the end' => ["#abc\n"];
  }

  /**
   * testAnotherValueIsLeftOut
   *
   * @param string $color
   *
   * @return void
   */
  #[DataProvider('otherValues')]
  public function testAnotherValueIsLeftOut(string $color): void
  {
    self::assertSame('', $this->fill($color));
  }

  /**
   * testNoCircleWithoutAColorNorWithAPicture
   *
   * @return void
   */
  public function testNoCircleWithoutAColorNorWithAPicture(): void
  {
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    foreach (['initial="JD"', 'image="/jane.jpg" backgroundColor="#1c9152"'] as $attributes)
    {
      $html = $twig->createTemplate("<twig:Austral:Avatar name=\"Jane Doe\" {$attributes}/>")->render();
      self::assertStringContainsString('class="avatar ', $html);
      self::assertStringNotContainsString('<circle', $html);
      self::assertStringNotContainsString('style=', $html);
    }
  }

  /**
   * testTheCheckedValueOfTheOptions
   *
   * @return void
   */
  public function testTheCheckedValueOfTheOptions(): void
  {
    self::assertSame('#1c9152', new Avatar()->preMount(['backgroundColor' => '#1c9152'])['backgroundColor']);
    self::assertNull(new Avatar()->preMount(['backgroundColor' => 'red;}'])['backgroundColor']);
    self::assertNull(new Avatar()->preMount([])['backgroundColor']);
  }

  /**
   * @return iterable<string, array{string|null, bool}>
   */
  public static function backgroundColors(): iterable
  {
    yield 'without color' => [null, false];
    yield 'white' => ['#fff', false];
    yield 'yellow' => ['#FFFF00', false];
    yield 'light blue' => ['#6fa8dc', false];
    yield 'black' => ['#000', true];
    yield 'blue' => ['#0000FF', true];
    yield 'dark red' => ['#990000', true];
    yield 'not a color' => ['red;}', false];
  }

  /**
   * testTheInitialsAreReadableOnTheColor
   *
   * @param string|null $color
   * @param bool        $dark
   *
   * @return void
   */
  #[DataProvider('backgroundColors')]
  public function testTheInitialsAreReadableOnTheColor(?string $color, bool $dark): void
  {
    $avatar = new Avatar();
    $avatar->backgroundColor = $color;

    self::assertSame($dark, $avatar->isDarkBackground());
  }

  /**
   * fill
   * Renders the avatar with this background color.
   *
   * @param string $color
   *
   * @return string The attribute fill of the circle of the avatar, empty without circle
   */
  private function fill(string $color): string
  {
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate('<twig:Austral:Avatar name="Jane Doe" initial="JD" backgroundColor="{{ color }}"/>')->render(['color' => $color]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);
    $xpath = new \DOMXPath($document);
    self::assertSame(1, $xpath->query('//span[contains(concat(" ", normalize-space(@class), " "), " avatar ")]')->length);
    self::assertStringNotContainsString('<div', $html, 'Valid in a button.');
    self::assertStringNotContainsString('style=', $html);
    self::assertStringNotContainsString('evil.test', $html);
    self::assertStringNotContainsString('onmouseover', $html);

    return $xpath->evaluate('string(//span[contains(concat(" ", normalize-space(@class), " "), " avatar ")]//circle/@fill)');
  }
}
