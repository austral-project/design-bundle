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
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Twig\Environment;

/**
 * Austral:Modal: the ways to close it, its close button and its overlay; none of them when it is not dismissible.
 */
final class ModalTest extends KernelTestCase
{
  /**
   * {@inheritDoc}
   */
  protected static function getKernelClass(): string
  {
    return DesignKernel::class;
  }

  /**
   * FrameworkBundle registers the ErrorHandler of Symfony when the kernel boots: it is removed after the test, as in
   * ConfirmModalTest.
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
   * testTheCloseButtonAndTheOverlayCloseTheModal
   *
   * @return void
   */
  public function testTheCloseButtonAndTheOverlayCloseTheModal(): void
  {
    $xpath = $this->render('');

    self::assertSame(1, $xpath->query('//button[@data-modal-close]')->length);
    self::assertSame(1, $xpath->query('//div[@data-modal-close]')->length);
    self::assertArrayNotHasKey('dismissible', $this->options($xpath));
  }

  /**
   * testAModalNotDismissibleHasNoWayToCloseIt
   *
   * @return void
   */
  public function testAModalNotDismissibleHasNoWayToCloseIt(): void
  {
    $xpath = $this->render('dismissible="{{ false }}"');

    self::assertSame(0, $xpath->query('//*[@data-modal-close]')->length);
    self::assertFalse($this->options($xpath)['dismissible'], 'Read by modal.js: Escape does not close it.');
  }

  /**
   * render
   *
   * @param string $props
   *
   * @return \DOMXPath
   */
  private function render(string $props): \DOMXPath
  {
    $twig = self::getContainer()->get(Environment::class);
    self::assertInstanceOf(Environment::class, $twig);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?>'.$twig->createTemplate("<twig:Austral:Modal modalId=\"modal-test\" {$props}/>")->render(), \LIBXML_NOERROR);

    return new \DOMXPath($document);
  }

  /**
   * options
   *
   * @param \DOMXPath $xpath
   *
   * @return array<string, mixed>
   */
  private function options(\DOMXPath $xpath): array
  {
    $options = json_decode((string) $xpath->evaluate('string(//*[@id="modal-test"]/@data-modal)'), true, 512, \JSON_THROW_ON_ERROR);
    self::assertIsArray($options);

    return $options;
  }
}
