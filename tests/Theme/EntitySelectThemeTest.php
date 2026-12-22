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
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Twig\Environment;

/**
 * The select of an entity created or edited in a modal (EntityField of form-bundle: austral.widget.create_url and
 * austral.widget.edit_url, the URLs on the select in data-entity-create and data-entity-edit), rendered by the form
 * theme (@AustralDesign/form/austral-layout.html.twig) in its row (form_row, Austral:Form:Row): in the block "after"
 * (div.field-after, as the counter of a number field), the button "edit" of the value of a single select and the button
 * "create"; in the block "outside" (after div.field-container), the modal shared by the selects of the page
 * (Austral:Form:Fields:EntityModal).
 */
final class EntitySelectThemeTest extends KernelTestCase
{
  private const string CREATE_URL = '/admin/tag/create?view=modal';

  private const string EDIT_URL = '/admin/tag/__id__/edit?view=modal';

  private const string CREATE = '//button[@data-entity-modal="create"]';

  private const string EDIT = '//button[@data-entity-modal="edit"]';

  private const string TEMPLATE = '//template[@data-entity-modal-template]';

  private const string AFTER = '//li[@data-field="#%s"]/div[contains(concat(" ", @class, " "), " field-container ")]/div[contains(concat(" ", @class, " "), " field-after ")]';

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

  public function testTheSingleSelectWithAValue(): void
  {
    $xpath = $this->render(['tag' => self::field(['data' => 'b'])]);

    self::assertSame(1, $xpath->query('//select[@id="form_tag"][@data-entity-create][@data-entity-edit]')->length, 'The URLs on the select, for entity-modal.js.');

    $edit = self::EDIT.'[@type="button"][contains(concat(" ", @class, " "), " field-select-entity ")]';
    self::assertSame(1, $xpath->query($edit)->length, 'The button "edit" of the value, next to the select.');
    self::assertSame(0, $xpath->query(self::EDIT.'[@hidden]')->length, 'Visible: the select has a value.');
    self::assertSame('form_tag', $xpath->evaluate('string('.self::EDIT.'/@aria-controls)'), 'The select of the button.');
    self::assertSame('Edit the item chosen', $xpath->evaluate('string('.self::EDIT.'/@aria-label)'));
    self::assertSame('Edit the item chosen', trim($xpath->evaluate('string('.self::EDIT.'//*[contains(@class, "entitled")])')), 'The label hidden but in the button.');
    self::assertSame(1, $xpath->query(self::EDIT.'[contains(@class, "hide-entitled")]//*[contains(@class, "picto")]//svg')->length, 'The picto edit.');

    $create = self::CREATE.'[@type="button"][contains(concat(" ", @class, " "), " field-select-entity ")][not(@hidden)]';
    self::assertSame(1, $xpath->query($create)->length, 'The button "create", next to the select.');
    self::assertSame('form_tag', $xpath->evaluate('string('.self::CREATE.'/@aria-controls)'));
    self::assertSame('Create an item', $xpath->evaluate('string('.self::CREATE.'/@aria-label)'));
    self::assertSame('Create an item', trim($xpath->evaluate('string('.self::CREATE.'//*[contains(@class, "entitled")])')));
    self::assertSame(1, $xpath->query(self::CREATE.'[contains(@class, "hide-entitled")]//*[contains(@class, "picto")]//svg')->length, 'The picto plus.');

    self::assertSame(0, $xpath->query('//button[@data-entity-modal][@disabled]')->length);
    $after = sprintf(self::AFTER, 'tag');
    self::assertSame(1, $xpath->query($after.'/button[@data-entity-modal="edit"]/following-sibling::button[@data-entity-modal="create"]')->length, 'In the block "after" of the row: the button "edit", then the button "create".');
    self::assertSame(0, $xpath->query('//div[contains(concat(" ", @class, " "), " field-content ")]//button[@data-entity-modal]')->length, 'Not in the widget.');
    self::assertSame(1, $xpath->query('//li[@data-field="#tag"]/div[contains(concat(" ", @class, " "), " field-container ")]/following-sibling::template[@data-entity-modal-template]')->length, 'In the block "outside" of the row, after div.field-container.');
    self::assertSame(1, $xpath->query(self::TEMPLATE)->length, 'The modal shared by the selects.');
    self::assertSame(1, $xpath->query(self::TEMPLATE.'//*[@data-modal][@data-entity-modal-dialog]')->length, 'An Austral:Modal in the template.');
  }

  public function testTheSingleSelectWithoutValue(): void
  {
    $xpath = $this->render(['tag' => self::field(['required' => false, 'placeholder' => ''])]);

    self::assertSame(1, $xpath->query(self::EDIT.'[@hidden]')->length, 'No value to edit: hidden (entity-modal.js shows it when a value is chosen).');
    self::assertSame(1, $xpath->query(self::CREATE.'[not(@hidden)]')->length);
  }

  public function testOnlyTheButtonCreate(): void
  {
    $xpath = $this->render(['tag' => self::field(['data' => 'a'], ['create_url' => self::CREATE_URL, 'edit_url' => null])]);

    self::assertSame(1, $xpath->query(self::CREATE)->length);
    self::assertSame(0, $xpath->query(self::EDIT)->length);
    self::assertSame(1, $xpath->query(self::TEMPLATE)->length);
  }

  public function testOnlyTheButtonEdit(): void
  {
    $xpath = $this->render(['tag' => self::field(['data' => 'a'], ['create_url' => null, 'edit_url' => self::EDIT_URL])]);

    self::assertSame(0, $xpath->query(self::CREATE)->length);
    self::assertSame(1, $xpath->query(self::EDIT)->length);
    self::assertSame(1, $xpath->query(self::TEMPLATE)->length);
  }

  public function testTheMultipleSelect(): void
  {
    $xpath = $this->render(['tags' => self::field(['multiple' => true, 'required' => false, 'data' => ['a', 'b']])]);

    self::assertSame(self::EDIT_URL, $xpath->evaluate('string(//select[@id="form_tags"][@multiple]/@data-entity-edit)'), 'The URL of the edition on the select: each value has its own button, added by entity-modal.js.');
    self::assertSame(0, $xpath->query(self::EDIT)->length, 'No button "edit" next to a multiple select.');
    self::assertSame(1, $xpath->query(self::CREATE)->length);
    self::assertSame('form_tags', $xpath->evaluate('string('.self::CREATE.'/@aria-controls)'));
    self::assertSame(1, $xpath->query(self::TEMPLATE.'//template[@data-entity-modal-value-template]/button[@data-entity-modal-value]')->length, 'The template of the button "edit" of a value.');
  }

  public function testWithoutUrlNoButtonAndNoModal(): void
  {
    $xpath = $this->render([
      'status' => ['choices' => ['A' => 'a', 'B' => 'b'], 'data' => 'a', 'austral' => ['create_url' => null, 'edit_url' => null]],
      'level' => ['choices' => ['A' => 'a', 'B' => 'b'], 'data' => 'a', 'austral' => []],
      'plain' => ['choices' => ['A' => 'a', 'B' => 'b'], 'data' => 'a'],
    ]);

    self::assertSame(3, $xpath->query('//select')->length);
    self::assertSame(0, $xpath->query('//button[@data-entity-modal]')->length);
    self::assertSame(0, $xpath->query('//div[contains(concat(" ", @class, " "), " field-after ")]')->length, 'No block "after".');
    self::assertSame(0, $xpath->query(self::TEMPLATE)->length);
  }

  public function testTheModalIsRenderedOnceForTheSelectsOfThePage(): void
  {
    $html = $this->html([
      'tag' => self::field(['data' => 'a']),
      'tags' => self::field(['multiple' => true, 'required' => false]),
      'author' => self::field(['data' => 'b'], ['create_url' => '/admin/author/create?view=modal', 'edit_url' => null]),
    ]);
    $xpath = self::xpath($html);

    self::assertSame(3, $xpath->query(self::CREATE)->length);
    foreach (['tag', 'tags', 'author'] as $name)
    {
      self::assertSame('tag' === $name ? 2 : 1, $xpath->query(sprintf(self::AFTER, $name).'/button[@data-entity-modal]')->length, sprintf('The buttons of "%s" in its row.', $name));
    }
    self::assertSame(1, substr_count($html, 'data-entity-modal-template='), 'One modal for the selects of the page.');
    self::assertSame(1, $xpath->query(self::TEMPLATE)->length);
    self::assertSame(1, $xpath->query('//li[@data-field="#tag"]/template[@data-entity-modal-template]')->length, 'In the row of the first select.');
    self::assertSame(1, $xpath->query('//*[@data-entity-modal-dialog]')->length);
  }

  public function testAnExpandedChoiceHasNoButton(): void
  {
    $xpath = $this->render(['tag' => self::field(['data' => 'a', 'expanded' => true])]);

    self::assertSame(0, $xpath->query('//button[@data-entity-modal]')->length, 'EntityField has no button in mode expanded.');
    self::assertSame(0, $xpath->query(self::TEMPLATE)->length);
  }

  public function testTheUrlsAreEscaped(): void
  {
    $create = '/admin/tag/create?view=modal&a="><script>alert(1)</script>';
    $edit = "/admin/tag/__id__/edit?b='<img src=x onerror=alert(1)>";
    $html = $this->html(['tag' => self::field(['data' => 'a', 'attr' => ['data-entity-create' => $create, 'data-entity-edit' => $edit]], ['create_url' => $create, 'edit_url' => $edit])]);
    $xpath = self::xpath($html);

    self::assertSame($create, $xpath->evaluate('string(//select[@id="form_tag"]/@data-entity-create)'), 'The attribute is not broken.');
    self::assertSame($edit, $xpath->evaluate('string(//select[@id="form_tag"]/@data-entity-edit)'));
    self::assertSame(0, $xpath->query('//script|//img')->length);
    self::assertStringNotContainsString('<script>', $html);
    self::assertStringNotContainsString('<img', $html);
    self::assertSame(1, $xpath->query(self::CREATE)->length);
    self::assertSame(1, $xpath->query(self::EDIT)->length);
  }

  public function testTheLabelsAreTranslated(): void
  {
    $xpath = $this->render(['tag' => self::field(['data' => 'a'])], 'fr');

    $create = $xpath->evaluate('string('.self::CREATE.'/@aria-label)');
    $edit = $xpath->evaluate('string('.self::EDIT.'/@aria-label)');
    self::assertNotSame('', $create);
    self::assertNotSame('', $edit);
    self::assertNotSame('Create an item', $create);
    self::assertNotSame('Edit the item chosen', $edit);
    self::assertSame($create, trim($xpath->evaluate('string('.self::CREATE.'//*[contains(@class, "entitled")])')));
  }

  public function testTheButtonsOfADisabledSelectAreDisabled(): void
  {
    $xpath = $this->render(['tag' => self::field(['data' => 'a', 'disabled' => true])]);

    self::assertSame(1, $xpath->query('//select[@id="form_tag"][@disabled]')->length);
    self::assertSame(1, $xpath->query(self::CREATE.'[@disabled]')->length);
    self::assertSame(1, $xpath->query(self::EDIT.'[@disabled]')->length);
  }

  /**
   * A select of an entity (the options of the ChoiceType, the widget of form-bundle in "austral", the URLs in attr as
   * EntityField gives them).
   *
   * @param array<string, mixed>      $options
   * @param array<string, mixed>|null $widget  create_url and edit_url
   *
   * @return array<string, mixed>
   */
  private static function field(array $options = [], ?array $widget = null): array
  {
    $widget ??= ['create_url' => self::CREATE_URL, 'edit_url' => self::EDIT_URL];
    $attr = array_filter(['data-entity-create' => $widget['create_url'] ?? null, 'data-entity-edit' => $widget['edit_url'] ?? null]);

    return $options + ['choices' => ['A' => 'a', 'B' => 'b'], 'attr' => $attr, 'austral' => $widget];
  }

  /**
   * @param array<string, array<string, mixed>> $fields
   */
  private function render(array $fields, string $locale = 'en'): \DOMXPath
  {
    return self::xpath($this->html($fields, $locale));
  }

  /**
   * The rows of the selects (form_row) one after the other in a page, with the variable "austral" of form-bundle (an
   * EntityField), given here: design-bundle does not depend on form-bundle.
   *
   * @param array<string, array<string, mixed>> $fields the options of the ChoiceType, the widget of form-bundle in "austral" (none without)
   */
  private function html(array $fields, string $locale = 'en'): string
  {
    $translator = self::getContainer()->get('translator');
    self::assertInstanceOf(LocaleAwareInterface::class, $translator);
    $translator->setLocale($locale);
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $builder = $factory->createBuilder(FormType::class);
    foreach ($fields as $name => $options)
    {
      unset($options['austral']);
      $builder->add($name, ChoiceType::class, $options);
    }
    $view = $builder->getForm()->createView();
    foreach ($fields as $name => $options)
    {
      if (\array_key_exists('austral', $options))
      {
        $view->children[$name]->vars['austral'] = ['field_class' => 'entityField', 'widget' => $options['austral'], 'label_position' => null, 'helper' => null, 'before' => null, 'after' => null, 'outside' => null, 'container_class' => '', 'size' => ''];
      }
    }

    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);

    return $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}<ul>{% for child in form %}{{ form_row(child) }}{% endfor %}</ul>")
      ->render(['form' => $view]);
  }

  private static function xpath(string $html): \DOMXPath
  {
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

    return new \DOMXPath($document);
  }
}
