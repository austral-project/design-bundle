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
use Austral\DesignBundle\Twig\Components\Picture\Picture;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Twig\Environment;

/**
 * Austral Picture Test.
 *
 * The aspect ratio of Austral:Picture is the viewBox of an empty SVG, never an attribute style: a strict Content Security
 * Policy refuses it.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(Picture::class)]
final class PictureTest extends KernelTestCase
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
   * @return iterable<string, array{string, string|null}>
   */
  public static function ratios(): iterable
  {
    yield 'fraction' => ['16 / 9', '0 0 16 9'];
    yield 'fraction without spaces' => ['3/4', '0 0 3 4'];
    yield 'number' => ['1.5', '0 0 1.5 1'];
    yield 'empty' => ['', null];
    yield 'zero' => ['16 / 0', null];
    yield 'word' => ['auto', null];
    yield 'end of the attribute' => ['1" onload="alert(1)', null];
    yield 'end of the declaration' => ['1; background: url(https://evil.test/x)', null];
  }

  /**
   * testTheAspectRatio
   *
   * @param string      $ratio
   * @param string|null $viewBox
   *
   * @return void
   */
  #[DataProvider('ratios')]
  public function testTheAspectRatio(string $ratio, ?string $viewBox): void
  {
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate('<twig:Austral:Picture original="/jane.jpg" alt="Jane" aspectRatio="{{ ratio }}"/>')->render(['ratio' => $ratio]);

    self::assertStringContainsString('src="/jane.jpg"', $html);
    self::assertSame(null === $viewBox ? 0 : 1, substr_count($html, '<svg'));
    if (null !== $viewBox)
    {
      self::assertStringContainsString("viewBox=\"{$viewBox}\"", $html);
    }
    self::assertStringNotContainsString('style=', $html);
    self::assertStringNotContainsString('onload', $html);
    self::assertStringNotContainsString('evil.test', $html);
  }
}
