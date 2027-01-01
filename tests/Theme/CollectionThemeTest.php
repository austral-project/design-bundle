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
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormFactoryInterface;
use Twig\Environment;

/**
 * The collection of the form theme (CollectionEmbedField of form-bundle), rendered with the components
 * Austral:Form:Fields:Collection and Austral:Form:Fields:CollectionEntry: the same markup as the macros collection_entry
 * and collection_add of the theme before them (tests/Fixtures/collection, rendered by those macros; the label of the
 * handle of sort is now translated), apart from the whitespace and the order of the attributes, the template of an
 * entry included (data-collection).
 */
final class CollectionThemeTest extends KernelTestCase
{
  protected static function getKernelClass(): string
  {
    return DesignKernel::class;
  }

  /**
   * FrameworkBundle registers the ErrorHandler of Symfony when the kernel boots: it is removed after the test, as in
   * FormThemeTest.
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
   * @return iterable<string, array{string, list<string>, array<string, mixed>, bool}>
   */
  public static function collections(): iterable
  {
    yield 'sortable, add, delete and an error' => ['full', ['first', 'second'], ['button' => 'Add an item', 'allow' => ['add' => true, 'delete' => true], 'sortable' => true, 'prototype_name' => '__name__'], true];
    yield 'without add and delete' => ['noadd', ['first'], ['button' => null, 'allow' => ['add' => false, 'delete' => false], 'sortable' => false, 'prototype_name' => '__name__'], false];
    yield 'without entry' => ['empty', [], ['button' => 'Add', 'allow' => ['add' => true, 'delete' => true], 'sortable' => false, 'prototype_name' => '__name__'], false];
  }

  /**
   * @param list<string>         $data
   * @param array<string, mixed> $widget
   */
  #[DataProvider('collections')]
  public function testTheMarkupIsTheOneOfTheMacros(string $fixture, array $data, array $widget, bool $error): void
  {
    $html = $this->render($data, $widget, $error);

    $expected = file_get_contents(\dirname(__DIR__).'/Fixtures/collection/'.$fixture.'.html');
    self::assertIsString($expected);
    self::assertSame(self::structure($expected), self::structure($html));
  }

  public function testTheTemplateOfAnEntryStartsWithTheEntry(): void
  {
    // collection.js adds the first node of the template: no whitespace before the entry
    $html = $this->render(['first'], ['button' => 'Add', 'allow' => ['add' => true, 'delete' => true], 'sortable' => false, 'prototype_name' => '__name__'], false);
    $xpath = self::xpath($html);

    $options = json_decode((string) $xpath->evaluate('string(//*[@data-collection]/@data-collection)'), true);
    self::assertIsArray($options);
    self::assertSame('items', $options['keyname']);
    self::assertStringStartsWith('<div data-embed-id="__name__"', $options['templates']['items']);
    self::assertSame(1, $xpath->query('//*[@data-collection-container="items"]/*[@data-embed-id="0"]')->length);
  }

  /**
   * @return iterable<string, array{array<string, mixed>, bool}>
   */
  public static function embeddedCollections(): iterable
  {
    yield 'fixed: no add, delete nor sort' => [['allow' => ['add' => false, 'delete' => false], 'sortable' => false], true];
    yield 'with add' => [['allow' => ['add' => true, 'delete' => false], 'sortable' => false], false];
    yield 'with delete' => [['allow' => ['add' => false, 'delete' => true], 'sortable' => false], false];
    yield 'sortable' => [['allow' => ['add' => false, 'delete' => false], 'sortable' => true], false];
  }

  /**
   * A fixed collection (no entry added, deleted nor sorted) is embedded in the parent form.
   *
   * @param array<string, mixed> $widget
   */
  #[DataProvider('embeddedCollections')]
  public function testAFixedCollectionIsEmbedded(array $widget, bool $embedded): void
  {
    $html = $this->render(['first'], $widget + ['button' => null, 'prototype_name' => '__name__'], false);

    $classes = (string) self::xpath($html)->evaluate('string(//*[@data-collection]/@class)');
    self::assertSame($embedded, \in_array('collection-embed-fields-embedded', explode(' ', $classes), true), $classes);
  }

  /**
   * @param list<string>         $data
   * @param array<string, mixed> $widget
   */
  private function render(array $data, array $widget, bool $error): string
  {
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $form = $factory->createBuilder(FormType::class, ['items' => $data])
      ->add('items', CollectionType::class, ['entry_type' => TextType::class, 'allow_add' => true, 'allow_delete' => true])
      ->getForm();
    if ($error)
    {
      $form->get('items')->get('1')->addError(new FormError('Wrong value.'));
    }
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);

    // The variable "austral" of form-bundle (a CollectionEmbedField), given here: design-bundle does not depend on form-bundle
    return $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}{{ form_widget(form.items, {austral: austral}) }}")
      ->render(['form' => $form->createView(), 'austral' => ['field_class' => 'collectionEmbedField', 'widget' => $widget]]);
  }

  private static function xpath(string $html): \DOMXPath
  {
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

    return new \DOMXPath($document);
  }

  /**
   * The structure of a HTML: the elements with their attributes sorted (classes normalized, the templates of
   * data-collection as structures) and their texts without the whitespace; an SVG by its drawing only
   * (the fixtures have the title of the pictos, the components do not).
   *
   * @return list<mixed>
   */
  private static function structure(string $html): array
  {
    $body = self::xpath($html)->query('//body')->item(0);
    self::assertInstanceOf(\DOMElement::class, $body);

    return self::nodes($body);
  }

  /**
   * @return list<mixed>
   */
  private static function nodes(\DOMNode $parent): array
  {
    $nodes = [];
    foreach ($parent->childNodes as $node)
    {
      if ($node instanceof \DOMText)
      {
        $text = trim((string) preg_replace('/\s+/', ' ', $node->textContent));
        if ('' !== $text)
        {
          $nodes[] = $text;
        }
        continue;
      }
      if (!$node instanceof \DOMElement)
      {
        continue;
      }
      if ('svg' === $node->nodeName)
      {
        $nodes[] = ['svg', array_map(static fn (\DOMElement $path): string => $path->getAttribute('d'), iterator_to_array($node->getElementsByTagName('path'), false))];
        continue;
      }
      $attributes = [];
      foreach ($node->attributes as $attribute)
      {
        $value = $attribute->value;
        if ('class' === $attribute->name)
        {
          $value = trim((string) preg_replace('/\s+/', ' ', $value));
        }
        if ('data-collection' === $attribute->name)
        {
          $options = json_decode($value, true);
          self::assertIsArray($options);
          $options['templates'] = array_map(static fn (string $template): array => self::structure($template), $options['templates']);
          // Options added after the macros (collection.js), at their default values: not in the fixtures
          if (null === ($options['keyPrefix'] ?? null) && 0 === ($options['max'] ?? 0))
          {
            unset($options['keyPrefix'], $options['max']);
          }
          $value = $options;
        }
        $attributes[$attribute->name] = $value;
      }
      ksort($attributes);
      $nodes[] = [$node->nodeName, $attributes, self::nodes($node)];
    }

    return $nodes;
  }
}
