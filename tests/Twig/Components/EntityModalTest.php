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

use Austral\DesignBundle\EntityModal\EntityModalTracker;
use Austral\DesignBundle\Tests\Fixtures\DesignKernel;
use Austral\DesignBundle\Twig\Components\Form\Fields\EntityModal;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Symfony\Contracts\Service\ResetInterface;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Twig\Environment;

/**
 * Austral:Form:Fields:EntityModal: the modal shared by the selects of an entity (data-entity-create,
 * data-entity-edit), rendered once by request (EntityModalTracker): a <template data-entity-modal-template> with an
 * empty Austral:Modal "full" and the template of the button "edit" of a value of a multiple select.
 */
final class EntityModalTest extends KernelTestCase
{
  private const string TEMPLATE = '//template[@data-entity-modal-template]';

  protected static function getKernelClass(): string
  {
    return DesignKernel::class;
  }

  /**
   * FrameworkBundle registers the ErrorHandler of Symfony when the kernel boots: it is removed after the test, as in
   * PictoFieldTest.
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

  public function testTheTrackerIsClaimedOnceByRequest(): void
  {
    $tracker = new EntityModalTracker();

    self::assertInstanceOf(ResetInterface::class, $tracker);
    self::assertTrue($tracker->claim(), 'The first caller of the request renders the modal.');
    self::assertFalse($tracker->claim());
    self::assertFalse($tracker->claim());
    $tracker->reset();
    self::assertTrue($tracker->claim(), 'The next request renders it again.');
    self::assertFalse($tracker->claim());
  }

  public function testTheProps(): void
  {
    $data = new EntityModal(new EntityModalTracker())->preMount(['template' => true]);

    self::assertSame('entity-modal', $data['modalId']);
    self::assertArrayNotHasKey('template', $data, 'Computed, not a prop.');
  }

  public function testTheFirstComponentOfTheRequestHasTheTemplate(): void
  {
    $tracker = new EntityModalTracker();
    $first = new EntityModal($tracker);
    $first->postMount([]);
    $second = new EntityModal($tracker);
    $second->postMount([]);

    self::assertTrue($first->hasTemplate());
    self::assertFalse($second->hasTemplate());
    $tracker->reset();
    $next = new EntityModal($tracker);
    $next->postMount([]);
    self::assertTrue($next->hasTemplate(), 'The next request renders it again.');
  }

  public function testTheTemplate(): void
  {
    $html = $this->html('<twig:Austral:Form:Fields:EntityModal/>');
    // The parser of the tests reads the content of a <template> as the other elements
    $xpath = self::xpath($html);

    self::assertSame(1, $xpath->query(self::TEMPLATE)->length);
    self::assertSame(['modal' => 'entity-modal'], json_decode($xpath->evaluate('string('.self::TEMPLATE.'/@data-entity-modal-template)'), true), 'The prefix of the ids of the modals cloned.');

    $modal = self::TEMPLATE.'//div[@id="entity-modal"][@data-modal][@data-entity-modal-dialog][contains(@class, "modal-area")][contains(@class, "full")][contains(@class, "entity-modal")]';
    self::assertSame(1, $xpath->query($modal)->length, 'An Austral:Modal "full".');
    self::assertSame('dialog', $xpath->evaluate('string('.$modal.'/@role)'));
    self::assertSame('true', $xpath->evaluate('string('.$modal.'/@aria-modal)'));
    self::assertNotSame('', trim($xpath->evaluate('string('.$modal.'/@aria-label)')), 'Named before the form is loaded.');
    self::assertSame(1, $xpath->query($modal.'//*[@data-modal-content]')->length, 'The content, filled by the script.');

    $value = self::TEMPLATE.'//template[@data-entity-modal-value-template]/button[@type="button"][@data-entity-modal-value][contains(@class, "field-select-entity-value")]';
    self::assertSame(1, $xpath->query($value)->length, 'The button "edit" of a value of a multiple select.');
    self::assertSame('Edit “%label%”', $xpath->evaluate('string('.$value.'/@data-entity-modal-label)'), 'The label of the value given by the script.');
    self::assertSame(1, $xpath->query($value.'//*[contains(@class, "picto")]//svg')->length, 'The picto edit.');
  }

  public function testTheTemplateIsTranslated(): void
  {
    $xpath = self::xpath($this->html('<twig:Austral:Form:Fields:EntityModal/>', 'fr'));

    $label = $xpath->evaluate('string('.self::TEMPLATE.'//*[@data-entity-modal-value]/@data-entity-modal-label)');
    self::assertStringContainsString('%label%', $label);
    self::assertNotSame('Edit “%label%”', $label);
  }

  public function testTheModalIsRenderedOnceByRequest(): void
  {
    $html = $this->html('<twig:Austral:Form:Fields:EntityModal/><twig:Austral:Form:Fields:EntityModal/><twig:Austral:Form:Fields:EntityModal/>');

    self::assertSame(1, substr_count($html, 'data-entity-modal-template='), 'One modal for the selects of the page.');

    $resetter = self::getContainer()->get('services_resetter');
    self::assertInstanceOf(ResetInterface::class, $resetter);
    $resetter->reset();
    self::assertSame(1, substr_count($this->html('<twig:Austral:Form:Fields:EntityModal/>'), 'data-entity-modal-template='), 'The next request renders it again.');
  }

  private function html(string $template, string $locale = 'en'): string
  {
    $translator = self::getContainer()->get('translator');
    self::assertInstanceOf(LocaleAwareInterface::class, $translator);
    $translator->setLocale($locale);
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);

    return $twig->createTemplate($template)->render();
  }

  private static function xpath(string $html): \DOMXPath
  {
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

    return new \DOMXPath($document);
  }
}
