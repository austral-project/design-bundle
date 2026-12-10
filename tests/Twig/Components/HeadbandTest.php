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
 * Austral:Headband: the picto or the image of the page, or with backUrl a back button in their place.
 */
final class HeadbandTest extends KernelTestCase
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

  public function testThePictoOfThePage(): void
  {
    $xpath = $this->render(['title' => 'Users', 'picto' => 'austral-picto/user']);

    self::assertSame(1, $xpath->query('//header//*[contains(@class, "headband-visual--picto")]')->length);
    self::assertSame(0, $xpath->query('//header//a[contains(@class, "headband-back")]')->length);
  }

  public function testTheBackButtonReplacesThePictoAndTheImage(): void
  {
    $xpath = $this->render(['title' => 'John', 'picto' => 'austral-picto/user', 'image' => '/image.png', 'backUrl' => '/admin/users'], 'fr');

    $back = $xpath->query('//header//*[contains(@class, "headband-visual--back")]//a[contains(@class, "headband-back")][@href="/admin/users"]');
    self::assertSame(1, $back->length);
    self::assertSame('Retour', $xpath->evaluate('string(//a[contains(@class, "headband-back")]/@aria-label)'), 'Translated label by default.');
    self::assertSame(0, $xpath->query('//header//*[contains(@class, "headband-visual--picto")]')->length);
    self::assertSame(0, $xpath->query('//header//img')->length);
  }

  public function testTheLabelOfTheBackButton(): void
  {
    $xpath = $this->render(['title' => 'Token', 'backUrl' => '/admin/me', 'backLabel' => 'Back to my account']);

    self::assertSame('Back to my account', $xpath->evaluate('string(//a[contains(@class, "headband-back")]/@aria-label)'));
    self::assertSame('Back to my account', $xpath->evaluate('string(//a[contains(@class, "headband-back")]/@title)'));
  }

  /**
   * @param array<string, mixed> $props
   */
  private function render(array $props, string $locale = 'en'): \DOMXPath
  {
    $container = self::getContainer();
    $translator = $container->get('translator');
    self::assertInstanceOf(LocaleAwareInterface::class, $translator);
    $translator->setLocale($locale);
    $twig = $container->get('twig');
    self::assertInstanceOf(Environment::class, $twig);

    $html = $twig->createTemplate("{{ component('Austral:Headband', props) }}")->render(['props' => $props]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

    return new \DOMXPath($document);
  }
}
