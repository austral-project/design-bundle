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
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Twig\Environment;

/**
 * Austral:Navigation: "current" (the item of the page) and "open" (its sub menu open) are two states; the button of a
 * sub menu has a translated label.
 */
final class NavigationTest extends KernelTestCase
{
  protected static function getKernelClass(): string
  {
    return DesignKernel::class;
  }

  /**
   * FrameworkBundle registers the ErrorHandler of Symfony when the kernel boots: it is removed after the test.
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

  public function testTheParentOfTheCurrentItemIsOpenNotCurrent(): void
  {
    $xpath = $this->render([
      ['keyname' => 'home', 'entitled' => 'Home', 'url' => '/'],
      ['keyname' => 'security', 'entitled' => 'Security', 'url' => '/security', 'open' => true, 'children' => [
        ['keyname' => 'groups', 'entitled' => 'Groups', 'url' => '/security/groups'],
        ['keyname' => 'users', 'entitled' => 'Users', 'url' => '/security/users', 'current' => true],
      ]],
    ]);

    self::assertSame(['/security/users'], $this->hrefs($xpath, '//a[@aria-current="page"]'));
    self::assertSame(['/security/users'], $this->hrefs($xpath, '//a[contains(concat(" ", @class, " "), " current ")]'));
    self::assertSame(1, $xpath->query('//li[contains(concat(" ", @class, " "), " is-current ")]//a[@href="/security/users"]')->length);
    self::assertSame(1, $xpath->query('//li[contains(concat(" ", @class, " "), " is-open ")]')->length);
    self::assertSame(0, $xpath->query('//li[contains(concat(" ", @class, " "), " is-open ")][contains(concat(" ", @class, " "), " is-current ")]')->length, 'The parent is open, not current.');
    self::assertSame(1, $xpath->query('//*[@id="sub-menu-security"][contains(concat(" ", @class, " "), " open ")]')->length);
  }

  public function testACurrentItemDoesNotOpenItsSubMenu(): void
  {
    $xpath = $this->render([
      ['keyname' => 'security', 'entitled' => 'Security', 'url' => '/security', 'current' => true, 'children' => [
        ['keyname' => 'users', 'entitled' => 'Users', 'url' => '/security/users'],
      ]],
    ]);

    self::assertSame(['/security'], $this->hrefs($xpath, '//a[@aria-current="page"]'));
    self::assertSame(0, $xpath->query('//*[@id="sub-menu-security"][contains(concat(" ", @class, " "), " open ")]')->length, 'Open is given apart.');
    self::assertSame(0, $xpath->query('//li[contains(concat(" ", @class, " "), " is-open ")]')->length);
  }

  public function testTheButtonOfASubMenuIsTranslated(): void
  {
    $xpath = $this->render([
      ['keyname' => 'security', 'entitled' => 'Security', 'url' => '/security', 'children' => [
        ['keyname' => 'users', 'entitled' => 'Users', 'url' => '/security/users'],
      ]],
    ], 'fr');

    self::assertSame('Sous-menu « Security »', trim($xpath->evaluate('string(//button[@data-toggle-container="#sub-menu-security"]//*[contains(@class, "entitled")])')));
  }

  /**
   * @param list<array<string, mixed>> $items
   */
  private function render(array $items, string $locale = 'en'): \DOMXPath
  {
    $container = self::getContainer();
    $translator = $container->get('translator');
    self::assertInstanceOf(LocaleAwareInterface::class, $translator);
    $translator->setLocale($locale);
    $twig = $container->get('twig');
    self::assertInstanceOf(Environment::class, $twig);

    $html = $twig->createTemplate("{{ component('Austral:Navigation', {items: items}) }}")->render(['items' => $items]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

    return new \DOMXPath($document);
  }

  /**
   * @return list<string>
   */
  private function hrefs(\DOMXPath $xpath, string $expression): array
  {
    $hrefs = [];
    foreach ($xpath->query($expression) ?: [] as $node)
    {
      if ($node instanceof \DOMElement)
      {
        $hrefs[] = $node->getAttribute('href');
      }
    }

    return $hrefs;
  }
}
