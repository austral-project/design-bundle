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
use Austral\DesignBundle\Twig\Components\Aside\Aside;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;
use Twig\Environment;

/**
 * The props of Austral:Aside: its id required, on the left and closable by default; docked, a column of the page
 * without the role dialog (given by aside.js below $breakpoints-aside-docked).
 */
final class AsideTest extends KernelTestCase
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

  public function testTheDefaults(): void
  {
    $data = new Aside()->preMount(['id' => 'filters']);

    self::assertSame('filters', $data['id']);
    self::assertNull($data['title']);
    self::assertSame('h2', $data['titleTag']);
    self::assertSame('left', $data['position']);
    self::assertTrue($data['closable']);
    self::assertFalse($data['docked'], 'A panel above the page.');
    self::assertNull($data['closeLabel'], 'The translation of actions.close.');
  }

  public function testDocked(): void
  {
    $data = new Aside()->preMount(['id' => 'filters', 'position' => 'right', 'docked' => true]);

    self::assertTrue($data['docked'], 'A column of the page from $breakpoints-aside-docked.');
  }

  public function testDockedIsABoolean(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new Aside()->preMount(['id' => 'filters', 'docked' => 'yes']);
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

  public function testThePanelIsADialog(): void
  {
    $panel = self::panel('<twig:Austral:Aside id="filters" title="Filters"><twig:block name="content">Fields</twig:block></twig:Austral:Aside>');

    self::assertSame('aside-container', $panel->getAttribute('class'));
    self::assertSame('dialog', $panel->getAttribute('role'));
    self::assertSame('filters-title', $panel->getAttribute('aria-labelledby'));
  }

  public function testADockedPanelHasNoRole(): void
  {
    $panel = self::panel('<twig:Austral:Aside id="filters" title="Filters" position="right" docked="{{ true }}"><twig:block name="content">Fields</twig:block></twig:Austral:Aside>');

    self::assertSame('aside-container right docked', $panel->getAttribute('class'));
    self::assertFalse($panel->hasAttribute('role'), 'A column of the page: aside.js gives the role dialog below 1440px.');
    self::assertSame('filters-title', $panel->getAttribute('aria-labelledby'), 'Its title labels it.');
    self::assertSame(1, $panel->getElementsByTagName('button')->length, 'The close button, hidden by CSS when docked.');
  }

  private static function panel(string $template): \DOMElement
  {
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$twig->createTemplate($template)->render().'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);
    $panel = new \DOMXPath($document)->query('//section[@data-aside]')->item(0);
    self::assertInstanceOf(\DOMElement::class, $panel);

    return $panel;
  }
}
