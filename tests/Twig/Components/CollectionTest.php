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
use Austral\DesignBundle\Twig\Components\Form\Fields\Collection;
use Austral\DesignBundle\Twig\Components\Form\Fields\CollectionEntry;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Twig\Environment;

/**
 * Austral:Form:Fields:Collection and Austral:Form:Fields:CollectionEntry: the markup read by collection.js and
 * sortable.js (data-collection, data-collection-container, data-collection-add, data-replace-id, data-sortable*,
 * data-embed-id, data-delete, .sortable-handle).
 */
final class CollectionTest extends KernelTestCase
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

  public function testTheProps(): void
  {
    $collection = new Collection()->preMount(['id' => 'form_items', 'name' => 'items']);
    self::assertFalse($collection['sortable']);
    self::assertNull($collection['addLabel']);
    self::assertSame([], $collection['templates']);
    self::assertSame('__name__', $collection['prototypeName']);
    self::assertFalse($collection['hasEntries']);
    self::assertFalse($collection['embedded']);

    $entry = new CollectionEntry()->preMount(['entryId' => 0]);
    self::assertSame('0', $entry['entryId'], 'The key of an entry of a list.');
    self::assertFalse($entry['sortable']);
    self::assertFalse($entry['deletable']);
    self::assertFalse($entry['error']);
    self::assertSame('', $entry['class']);
    self::assertNull($entry['deleteLabel']);
    self::assertNull($entry['sortableLabel']);
  }

  public function testTheNameIsRequired(): void
  {
    $this->expectException(MissingOptionsException::class);
    new Collection()->preMount(['id' => 'form_items']);
  }

  public function testTheEntryIdIsRequired(): void
  {
    $this->expectException(MissingOptionsException::class);
    new CollectionEntry()->preMount([]);
  }

  public function testThePrefixOfTheKeyAndTheMaximumOfEntries(): void
  {
    $xpath = $this->render(<<<'TWIG'
      <twig:Austral:Form:Fields:Collection id="form_rows" name="rows" keyPrefix="n" max="{{ 3 }}"/>
      TWIG);

    $options = json_decode($xpath->evaluate('string(//div[@id="form_rows-content-embed"]/@data-collection)'), true);
    self::assertIsArray($options);
    self::assertSame('n', $options['keyPrefix'], 'The key of a new entry: "n" followed by letters and digits (collection.js).');
    self::assertSame(3, $options['max'], 'The buttons "add" are disabled at 3 entries (collection.js).');
  }

  public function testACollectionWithATemplate(): void
  {
    $xpath = $this->render(<<<'TWIG'
      <twig:Austral:Form:Fields:Collection id="form_items" name="items" sortable="{{ true }}" addLabel="Add an item" templates="{{ {items: '<div data-embed-id="__key__"></div>'} }}" prototypeName="__key__" hasEntries="{{ true }}">
        <twig:block name="entries">
          <twig:Austral:Form:Fields:CollectionEntry entryId="0" sortable="{{ true }}" deletable="{{ true }}" error="{{ true }}" class="my-entry">
            <twig:block name="content"><input type="text" name="items[0]"></twig:block>
          </twig:Austral:Form:Fields:CollectionEntry>
        </twig:block>
      </twig:Austral:Form:Fields:Collection>
      TWIG);

    $collection = '//div[@id="form_items-content-embed"][contains(@class, "collection-embed-fields-master")]';
    self::assertSame(['keyname' => 'items', 'templates' => ['items' => '<div data-embed-id="__key__"></div>'], 'keyPrefix' => null, 'max' => 0], json_decode($xpath->evaluate('string('.$collection.'/@data-collection)'), true));
    $container = $collection.'/div[@data-collection-container="items"][@data-replace-id="__key__"][contains(@class, "form-items")]';
    self::assertSame('.sortable-handle', $xpath->evaluate('string('.$container.'/@data-sortable-handle)'));
    self::assertSame('Moved: position %position% of %total%', $xpath->evaluate('string('.$container.'/@data-sortable-moved)'));
    self::assertSame('.collection-embed-element', $xpath->evaluate('string('.$container.'/@data-sortable-draggable)'));
    self::assertSame('*[data-collection-sortabled]', $xpath->evaluate('string('.$container.'/@data-sortable-input)'));
    self::assertSame(1, $xpath->query($collection.'/div[contains(@class, "add-new-collection-embed")][contains(@class, "top")]//button[@data-collection-add="items"]')->length, 'The button "add" above the entries.');
    self::assertSame(1, $xpath->query($collection.'/div[contains(@class, "add-new-collection-embed")][contains(@class, "top")][contains(@class, "toggle-view")][not(contains(@class, "hide"))]//button[@data-collection-add="items"]')->length, 'The button "add" above, shown with entries.');
    self::assertSame(1, $xpath->query($collection.'/div[contains(@class, "add-new-collection-embed")][contains(@class, "bottom")][not(contains(@class, "toggle-view"))]//button[@data-collection-add="items"]')->length, 'The button "add" below, always shown.');
    self::assertSame('Add an item', trim($xpath->evaluate('string(//button[@data-collection-add][1]//*[contains(@class, "entitled")])')));

    $entry = $container.'/div[@data-embed-id="0"][contains(@class, "collection-embed-element")][contains(@class, "my-entry")][contains(@class, "error")]';
    self::assertSame(1, $xpath->query($entry.'/div[@class="hover"]/div[@class="collection-embed-form"]/input[@name="items[0]"]')->length, 'The fields of the entry.');
    self::assertSame('Move (up and down arrows)', trim($xpath->evaluate('string('.$entry.'//div[@class="sortable-content"]/button[contains(@class, "sortable-handle")]//*[contains(@class, "entitled")])')));
    self::assertSame('Delete', trim($xpath->evaluate('string('.$entry.'//div[@class="delete-content"]/button[@data-delete=".collection-embed-element"]//*[contains(@class, "entitled")])')));
  }

  public function testTheTemplateOfAnEntryCanBeItsBlockPrototype(): void
  {
    $xpath = $this->render(<<<'TWIG'
      <twig:Austral:Form:Fields:Collection id="form_items" name="items" hasEntries="{{ true }}">
        <twig:block name="entries"></twig:block>
        <twig:block name="prototype">
          <twig:Austral:Form:Fields:CollectionEntry entryId="__name__" class="init-form">
            <twig:block name="content"><input type="text" name="items[__name__]"></twig:block>
          </twig:Austral:Form:Fields:CollectionEntry>
        </twig:block>
      </twig:Austral:Form:Fields:Collection>
      TWIG);

    $options = json_decode($xpath->evaluate('string(//div[@id="form_items-content-embed"]/@data-collection)'), true);
    self::assertSame('items', $options['keyname']);
    self::assertStringStartsWith('<div data-embed-id="__name__"', $options['templates']['items'], 'Its root is the entry.');
    self::assertStringContainsString('name="items[__name__]"', $options['templates']['items']);
    self::assertSame(2, $xpath->query('//button[@data-collection-add="items"]')->length, 'The buttons "add".');
    self::assertSame(0, $xpath->query('//div[@data-collection-container="items"]/*')->length, 'The template is not an entry.');
  }

  public function testACollectionWithoutTemplate(): void
  {
    $xpath = $this->render(<<<'TWIG'
      <twig:Austral:Form:Fields:Collection id="form_items" name="items">
        <twig:block name="entries">
          <twig:Austral:Form:Fields:CollectionEntry entryId="0" deleteLabel="Remove" sortableLabel="Drag">
            <twig:block name="content"><input type="text" name="items[0]"></twig:block>
          </twig:Austral:Form:Fields:CollectionEntry>
        </twig:block>
      </twig:Austral:Form:Fields:Collection>
      TWIG, 'fr');

    self::assertSame(0, $xpath->query('//*[@data-collection-add]')->length, 'No template: no button "add".');
    self::assertSame(0, $xpath->query('//*[@data-sortable]')->length);
    self::assertSame(0, $xpath->query('//*[@data-embed-id="0"]//button')->length, 'Neither sortable nor deletable.');
    self::assertSame('__name__', $xpath->evaluate('string(//*[@data-collection-container]/@data-replace-id)'));

    $xpath = $this->render('<twig:Austral:Form:Fields:Collection id="c" name="c" templates="{{ {c: \'<div></div>\'} }}"/>'."\n".'<twig:Austral:Form:Fields:CollectionEntry entryId="0" deletable="{{ true }}" sortable="{{ true }}"/>', 'fr');
    self::assertSame(1, $xpath->query('//div[contains(@class, "top")][contains(@class, "hide")]//button[@data-collection-add="c"]')->length, 'Without entry, the button above is hidden.');
    self::assertSame(1, $xpath->query('//div[contains(@class, "bottom")][not(contains(@class, "hide"))]//button[@data-collection-add="c"]')->length, 'The button below stays.');
    self::assertSame('Ajouter', trim($xpath->evaluate('string(//button[@data-collection-add][1]//*[contains(@class, "entitled")])')), 'Translated labels by default.');
    self::assertSame('Supprimer', trim($xpath->evaluate('string(//button[@data-delete]//*[contains(@class, "entitled")])')));
    self::assertSame('Déplacer (flèches haut et bas)', trim($xpath->evaluate('string(//button[contains(@class, "sortable-handle")]//*[contains(@class, "entitled")])')));
  }

  /**
   * A fixed collection (embedded): its entries are part of the parent form, the class removes the box.
   */
  public function testAnEmbeddedCollection(): void
  {
    $embedded = '//div[@id="form_items-content-embed"][contains(concat(" ", normalize-space(@class), " "), " collection-embed-fields-embedded ")]';

    $xpath = $this->render('<twig:Austral:Form:Fields:Collection id="form_items" name="items" embedded="{{ true }}"/>');
    self::assertSame(1, $xpath->query($embedded)->length);

    $xpath = $this->render('<twig:Austral:Form:Fields:Collection id="form_items" name="items"/>');
    self::assertSame(0, $xpath->query($embedded)->length, 'Not embedded by default.');
  }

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
