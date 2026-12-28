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
use Austral\DesignBundle\Twig\Components\Breadcrumb\Breadcrumb;
use Austral\DesignBundle\Twig\Components\Picto\Picto;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Twig\Environment;

/**
 * Austral Accessibility Test.
 *
 * The accessible name of the buttons without visible text is their entitled, translated: the pictos are decorative
 * (aria-hidden), so the title of their SVG (cross, trash...) is never read. The breadcrumb has a name
 * too, among the navigations of the page.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(Breadcrumb::class)]
#[CoversClass(Picto::class)]
final class AccessibilityTest extends KernelTestCase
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
   * iconOnlyButtons
   *
   * @return iterable<string, array{string, string, string, string}>
   */
  public static function iconOnlyButtons(): iterable
  {
    $modal = '<twig:Austral:Modal modalId="recipe" returnUrl="/recipes"/>';
    $navigation = '<twig:Austral:Navigation items="{{ [{entitled: \'Menu\', keyname: \'menu\', url: \'/\', children: [{entitled: \'Child\', keyname: \'child\', url: \'/child\'}]}] }}"/>';
    yield 'close button of a modal' => [$modal, '//button[@data-modal-close]', 'Close', 'Fermer'];
    yield 'return button of a modal' => [$modal, '//a[contains(@class, "return")]', 'Back', 'Retour'];
    yield 'button of a sub menu' => [$navigation, '//button[@data-toggle-container]', 'Sub menu of “Menu”', 'Sous-menu « Menu »'];
  }

  /**
   * testTheNameOfAnIconOnlyButtonIsItsEntitled
   *
   * @param string $template
   * @param string $query
   * @param string $english
   * @param string $french
   *
   * @return void
   */
  #[DataProvider('iconOnlyButtons')]
  public function testTheNameOfAnIconOnlyButtonIsItsEntitled(string $template, string $query, string $english, string $french): void
  {
    foreach (['en' => $english, 'fr' => $french] as $locale => $name)
    {
      $xpath = $this->render($template, $locale);
      self::assertSame(1, $xpath->query($query)->length);
      $texts = [];
      foreach ($xpath->query($query.'//text()[normalize-space()][not(ancestor::*[@aria-hidden="true"])]') as $text)
      {
        $texts[] = trim((string) $text->nodeValue);
      }
      self::assertSame([$name], $texts, 'Its entitled only, in "'.$locale.'".');
    }
  }

  /**
   * testTheReturnButtonOfAModalHasItsUrl
   *
   * @return void
   */
  public function testTheReturnButtonOfAModalHasItsUrl(): void
  {
    $xpath = $this->render('<twig:Austral:Modal modalId="recipe" returnUrl="/recipes"/>');

    self::assertSame('/recipes', $xpath->evaluate('string(//a[contains(@class, "return")]/@href)'));
    self::assertSame(0, $this->render('<twig:Austral:Modal modalId="recipe"/>')->query('//a')->length, 'No return button without URL.');
  }

  /**
   * testAPictoIsDecorativeUnlessItHasAName
   *
   * @return void
   */
  public function testAPictoIsDecorativeUnlessItHasAName(): void
  {
    $hidden = 'string(//span[contains(@class, "picto")]/@aria-hidden)';

    self::assertSame('true', $this->render('<twig:Austral:Picto name="austral-picto/lock"/>')->evaluate($hidden));
    self::assertSame('', $this->render('<twig:Austral:Picto name="austral-picto/lock" role="img" aria-label="Protected"/>')->evaluate($hidden), 'A picto with a name is read.');
    self::assertSame('', $this->render('<twig:Austral:Picto name="austral-picto/lock" aria-hidden="{{ false }}"/>')->evaluate($hidden), 'The attribute given is kept.');
  }

  /**
   * testTheBreadcrumbHasAName
   *
   * @return void
   */
  public function testTheBreadcrumbHasAName(): void
  {
    foreach (['en' => 'Breadcrumb', 'fr' => 'Fil d\'Ariane'] as $locale => $name)
    {
      $xpath = $this->render('<twig:Austral:Breadcrumb items="{{ [{entitled: \'Home\', url: \'/\'}, {entitled: \'Recipes\', url: \'/recipes\'}] }}"/>', $locale);
      self::assertSame($name, $xpath->evaluate('string(//nav/@aria-label)'));
    }
  }

  /**
   * render
   * Renders the template.
   *
   * @param string $template
   * @param string $locale
   *
   * @return \DOMXPath
   */
  private function render(string $template, string $locale = 'en'): \DOMXPath
  {
    $translator = self::getContainer()->get('translator');
    self::assertInstanceOf(LocaleAwareInterface::class, $translator);
    $translator->setLocale($locale);
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate($template)->render();

    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

    return new \DOMXPath($document);
  }
}
