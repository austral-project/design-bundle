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

namespace Austral\DesignBundle\Tests\Theme;

use Austral\DesignBundle\Tests\Fixtures\DesignKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Twig\Environment;

/**
 * The confirmation modal of confirm.js (@AustralDesign/components/modal/confirm.html.twig): translated texts by
 * default, a text after the title hidden when empty.
 */
final class ConfirmModalTest extends KernelTestCase
{
  protected static function getKernelClass(): string
  {
    return DesignKernel::class;
  }

  /**
   * FrameworkBundle registers the ErrorHandler of Symfony when the kernel boots: it is removed after the test, as in
   * ListThemeTest.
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

  public function testTheDefaultTextsAreTranslated(): void
  {
    $xpath = $this->render([], 'fr');

    self::assertSame('Confirmer ?', trim($xpath->evaluate('string(//*[@id="modal-confirm-title"])')));
    self::assertSame('Annuler', trim($xpath->evaluate('string(//button[@data-confirm-no]//*[contains(@class, "entitled")])')));
    self::assertSame('Confirmer', trim($xpath->evaluate('string(//button[@data-confirm-yes]//*[contains(@class, "entitled")])')));
  }

  public function testTheTextAfterTheTitleIsHiddenWhenEmpty(): void
  {
    $xpath = $this->render([]);

    $text = $xpath->query('//*[@data-confirm-text]');
    self::assertSame(1, $text->length, 'Always in the modal: confirm.js writes the text of the element that opens it.');
    self::assertTrue($text->item(0) instanceof \DOMElement && $text->item(0)->hasAttribute('hidden'));
  }

  public function testTheTextAfterTheTitle(): void
  {
    $xpath = $this->render(['title' => 'Delete this element?', 'text' => 'This cannot be undone.']);

    $text = $xpath->query('//*[@data-confirm-text]');
    self::assertTrue($text->item(0) instanceof \DOMElement && !$text->item(0)->hasAttribute('hidden'));
    self::assertSame('This cannot be undone.', trim($xpath->evaluate('string(//*[@data-confirm-text])')));
    self::assertSame(1, $xpath->query('//*[@id="modal-confirm-title"]/following::*[@data-confirm-text]')->length, 'After the title.');
  }

  public function testAModalIsOpenWithThePageOnlyWhenAsked(): void
  {
    $xpath = $this->render([]);
    self::assertArrayNotHasKey('open', self::options($xpath, 'modal-confirm'));

    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $document = new \DOMDocument();
    $document->loadHTML($twig->createTemplate('<twig:Austral:Modal modalId="codes" open="{{ true }}"/>')->render(), \LIBXML_NOERROR | \LIBXML_NOWARNING);
    self::assertTrue(self::options(new \DOMXPath($document), 'codes')['open'] ?? null, 'Read by modal.js.');
  }

  /**
   * @return array<string, mixed> data-modal
   */
  private static function options(\DOMXPath $xpath, string $id): array
  {
    $options = json_decode($xpath->evaluate("string(//*[@id='{$id}']/@data-modal)"), true);
    self::assertIsArray($options);

    return $options;
  }

  /**
   * @param array<string, mixed> $variables
   */
  private function render(array $variables, string $locale = 'en'): \DOMXPath
  {
    $container = self::getContainer();
    $translator = $container->get('translator');
    self::assertInstanceOf(LocaleAwareInterface::class, $translator);
    $translator->setLocale($locale);
    $twig = $container->get('twig');
    self::assertInstanceOf(Environment::class, $twig);

    $html = $twig->render('@AustralDesign/components/modal/confirm.html.twig', $variables);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

    return new \DOMXPath($document);
  }
}
