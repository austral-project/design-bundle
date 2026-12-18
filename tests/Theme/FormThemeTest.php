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
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Twig\Environment;

/**
 * The form theme of the design system (@AustralDesign/form/austral-layout.html.twig): a select (ChoiceType not
 * expanded) is Austral:Form:Fields:Select, with the options of Symfony; a repeated password (PasswordField of
 * form-bundle) is a row of the design system for each input; the fieldsets "right" are in a column on the right.
 */
final class FormThemeTest extends KernelTestCase
{
  protected static function getKernelClass(): string
  {
    return DesignKernel::class;
  }

  /**
   * FrameworkBundle registers the ErrorHandler of Symfony (exception handler) when the kernel boots: it is removed
   * after the test, otherwise PHPUnit marks it as risky ("did not remove its own exception handlers").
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

  public function testTheSelectIsTheSelectOfTheDesignSystem(): void
  {
    $xpath = $this->render(['status' => ['choices' => ['Draft' => 'draft', 'Published' => 'published'], 'placeholder' => 'All', 'required' => false, 'data' => 'published']]);

    $select = '//div[contains(concat(" ", @class, " "), " field-select ")]/select[@id="form_status"]';
    self::assertSame('form[status]', $this->attribute($xpath, $select, 'name'));
    self::assertNotNull($this->attribute($xpath, $select, 'data-select'), 'Enhanced by select.js.');
    self::assertNotNull($this->attribute($xpath, $select, 'data-select-options'));
    $labels = json_decode((string) $this->attribute($xpath, $select, 'data-select-labels'), true);
    self::assertIsArray($labels, 'The texts of Choices.js, translated.');
    self::assertSame(['noResults', 'noChoices'], array_keys($labels), 'The labels of the keyboard: only for the multiple select.');
    self::assertSame(['', 'draft', 'published'], $this->values($xpath, $select.'/option'), 'One empty option, the placeholder.');
    self::assertSame('All', trim($xpath->evaluate('string('.$select.'/option[1])')));
    self::assertSame('published', $this->attribute($xpath, $select.'/option[@selected]', 'value'));
  }

  public function testTheMultipleSelect(): void
  {
    $xpath = $this->render(['tags' => ['choices' => ['A' => 'a', 'B' => 'b', 'C' => 'c'], 'multiple' => true, 'required' => false, 'data' => ['a', 'c']]]);

    $select = '//div[contains(concat(" ", @class, " "), " field-select-multiple ")]/select[@id="form_tags"]';
    self::assertSame('form[tags][]', $this->attribute($xpath, $select, 'name'));
    self::assertSame('multiple', $this->attribute($xpath, $select, 'multiple'));
    self::assertSame(['a', 'c'], $this->values($xpath, $select.'/option[@selected]'));
    self::assertSame(['a', 'b', 'c'], $this->values($xpath, $select.'/option'), 'No empty option: no value chosen is the empty value of a multiple select.');
    $labels = json_decode((string) $this->attribute($xpath, $select, 'data-select-labels'), true);
    self::assertIsArray($labels, 'The labels of select.js for the keyboard and the screen readers.');
    self::assertSame(['noResults', 'noChoices', 'remove', 'values', 'search'], array_keys($labels));
  }

  public function testTheFormIsSentByTheReloadTrigger(): void
  {
    // By default: data-reload-trigger on the <form>; an attribute given to the form wins, false removes it
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $render = static function (array $attr) use ($factory, $twig): \DOMXPath {
      $view = $factory->createBuilder(FormType::class, null, ['attr' => $attr])->add('title', TextType::class)->getForm()->createView();
      $html = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}{{ form_start(form) }}{{ form_end(form, {render_rest: false}) }}")->render(['form' => $view]);
      $document = new \DOMDocument();
      $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

      return new \DOMXPath($document);
    };

    self::assertSame('', $this->attribute($render([]), '//form', 'data-reload-trigger'));
    self::assertNull($this->attribute($render(['data-reload-trigger' => false]), '//form', 'data-reload-trigger'));
    $xpath = $render(['data-reload-trigger-options' => '{"refresh":{"default":"#content"}}']);
    self::assertSame('', $this->attribute($xpath, '//form', 'data-reload-trigger'));
    self::assertSame('{"refresh":{"default":"#content"}}', $this->attribute($xpath, '//form', 'data-reload-trigger-options'));
  }

  public function testTheAttributesOfTheRow(): void
  {
    // row_attr of a field (form-bundle: option row_attr) is the attr of Austral:Form:Row: on the .field-row, its class
    // added to the class given to the component (the size of the row)
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate("{{ component('Austral:Form:Row', {tag: 'li', name: 'title', typeField: 'text', class: 'col--6', attr: {class: 'my-row', 'data-row': 'title'}}) }}")->render();
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);
    $xpath = new \DOMXPath($document);

    $row = '//li[contains(concat(" ", @class, " "), " field-row ")]';
    self::assertSame('title', $this->attribute($xpath, $row, 'data-row'));
    $class = ' '.$this->attribute($xpath, $row, 'class').' ';
    self::assertStringContainsString(' my-row ', $class);
    self::assertStringContainsString(' col--6 ', $class, 'The class of the attributes does not replace the size.');
    self::assertStringContainsString(' field-row-title ', $class);
  }

  public function testTheTypeOfTheRowGivenByTheFormType(): void
  {
    // The variable austral_type_field of the view (set by a form type in buildView) is the type of the row, before the
    // rules of the field class and of the block prefixes
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $austral = ['field_class' => 'switchField', 'widget' => [], 'label_position' => null, 'helper' => null, 'before' => null, 'after' => null, 'container_class' => '', 'size' => ''];
    $render = static function (array $vars) use ($factory, $twig, $austral): \DOMXPath {
      $view = $factory->createBuilder(FormType::class)->add('title', TextType::class)->getForm()->createView();
      $html = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}<ul>{{ form_row(form.title, vars) }}</ul>")
        ->render(['form' => $view, 'vars' => $vars + ['austral' => $austral]]);
      $document = new \DOMDocument();
      $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

      return new \DOMXPath($document);
    };
    $row = '//li[contains(concat(" ", @class, " "), " field-row ")]';

    $class = ' '.$this->attribute($render(['austral_type_field' => 'graphic-item']), $row, 'class').' ';
    self::assertStringContainsString(' field-row-graphic-item ', $class);
    self::assertStringNotContainsString(' field-row-toggle ', $class, 'Before the rule of the field class.');

    self::assertStringContainsString(' field-row-toggle ', ' '.$this->attribute($render([]), $row, 'class').' ', 'Without it, the rules of the theme.');
    self::assertStringContainsString(' field-row-toggle ', ' '.$this->attribute($render(['austral_type_field' => '']), $row, 'class').' ', 'An empty type is no type.');
    self::assertStringContainsString(' field-row-toggle ', ' '.$this->attribute($render(['austral_type_field' => ['graphic-item']]), $row, 'class').' ', 'Only a string.');
  }

  public function testTheSwitcherField(): void
  {
    // SwitcherField of form-bundle: Austral:Form:Fields:Switcher with the theme and the size of its widget, the colors
    // of a choice in data-choice-options of its input, in a row "switcher"
    $xpath = $this->renderExpandedRow([
      'field_class' => 'switcherField',
      'widget' => ['theme' => 'soft', 'size' => 'compact', 'colors' => ['Yes' => ['backgroundHighlight' => 'green', 'colorChecked' => 'white']]],
    ]);

    self::assertStringContainsString(' field-row-switcher ', ' '.$this->attribute($xpath, '//li[contains(concat(" ", @class, " "), " field-row ")]', 'class').' ');
    $class = ' '.$this->attribute($xpath, '//*[@data-switcher]', 'class').' ';
    self::assertStringContainsString(' theme-soft ', $class);
    self::assertStringContainsString(' size-compact ', $class);
    self::assertSame(2, $xpath->query('//*[@data-switcher]//input[@type="radio"]')->length);
    self::assertSame(['backgroundHighlight' => 'green', 'colorChecked' => 'white'], json_decode((string) $this->attribute($xpath, '//input[@id="form_status_1"]', 'data-choice-options'), true, 512, \JSON_THROW_ON_ERROR));
    self::assertNull($this->attribute($xpath, '//input[@id="form_status_0"]', 'data-choice-options'), 'A choice without colors: the colors of the theme.');
    self::assertSame(0, $xpath->query('//*[contains(concat(" ", @class, " "), " field-choice-list ")]')->length);
  }

  public function testTheSwitcherFieldByDefault(): void
  {
    $class = ' '.$this->attribute($this->renderExpandedRow(['field_class' => 'switcherField', 'widget' => []]), '//*[@data-switcher]', 'class').' ';

    self::assertStringContainsString(' theme-solid ', $class);
    self::assertStringContainsString(' size-full ', $class);
  }

  public function testTheChoiceFieldIsAChoiceList(): void
  {
    // ChoiceField of form-bundle: always the list of choices (the switcher is SwitcherField), even with the
    // "direction" of a 4.0 beta
    $xpath = $this->renderExpandedRow(['field_class' => 'choiceField', 'widget' => ['multiple' => false, 'direction' => 'vertical', 'colors' => []]]);

    self::assertStringContainsString(' field-row-choice-list ', ' '.$this->attribute($xpath, '//li[contains(concat(" ", @class, " "), " field-row ")]', 'class').' ');
    self::assertSame(1, $xpath->query('//ul[contains(concat(" ", @class, " "), " field-choice-list ")]')->length);
    self::assertSame(0, $xpath->query('//*[@data-switcher]')->length);
  }

  public function testTheChoiceElementThemeIsNoLongerASwitcher(): void
  {
    // The theme "choiceElement" of the selects is removed from form-bundle: SwitcherField
    $xpath = $this->renderExpandedRow(['field_class' => 'selectField', 'widget' => ['multiple' => false, 'tags' => false, 'theme' => 'choiceElement', 'direction' => 'horizontal']]);

    self::assertSame(0, $xpath->query('//*[@data-switcher]')->length);
    self::assertSame(0, $xpath->query('//*[contains(concat(" ", @class, " "), " field-row-choice-element ")]')->length);
  }

  public function testTheRequiredSelectWithoutPlaceholder(): void
  {
    $xpath = $this->render(['status' => ['choices' => ['Draft' => 'draft', 'Published' => 'published'], 'required' => true]]);

    self::assertSame(['draft', 'published'], $this->values($xpath, '//select[@id="form_status"]/option'), 'No empty option.');
  }

  public function testTheRepeatedPasswordIsARowByInput(): void
  {
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $form = $factory->createBuilder(FormType::class)
      ->add('password', RepeatedType::class, ['type' => PasswordType::class, 'first_options' => ['label' => 'Password'], 'second_options' => ['label' => 'Confirmation']])
      ->getForm();
    $form->get('password')->addError(new FormError('The values do not match.'));

    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    // The variable "austral" of form-bundle (a PasswordField), given here: design-bundle does not depend on form-bundle
    $austral = ['field_class' => 'passwordField', 'widget' => ['repeat' => true], 'label_position' => null, 'helper' => 'At least 8 characters.', 'before' => null, 'after' => null, 'container_class' => '', 'size' => ''];
    $html = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}<ul>{{ form_row(form.password, {austral: austral}) }}</ul>")
      ->render(['form' => $form->createView(), 'austral' => $austral]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);
    $xpath = new \DOMXPath($document);

    $group = '//body/ul/li[@id="form_password"][contains(concat(" ", @class, " "), " groups-fields ")][contains(@class, "group-row")]';
    self::assertSame(1, $xpath->query($group)->length, 'The repeated field: a group of fields in the list of the fieldset.');
    $rows = $group.'/ul[@class="fields-rows-container"]/*[contains(concat(" ", @class, " "), " field-row-password ")]';
    self::assertSame(2, $xpath->query($rows)->length, 'A row of the design system by input, in the ul of the group.');
    foreach (['first' => 'Password', 'second' => 'Confirmation'] as $name => $label)
    {
      $row = $rows.'[.//input[@id="form_password_'.$name.'"]]';
      self::assertSame('password', $this->attribute($xpath, $row.'//input[@id="form_password_'.$name.'"]', 'type'));
      self::assertSame($label, trim($xpath->evaluate('string('.$row.'//label[@for="form_password_'.$name.'"])')));
      self::assertSame(1, $xpath->query($row.'//button[@data-password-toggle="#form_password_'.$name.'"]')->length, 'Its own button show / hide, on its input.');
    }
    self::assertSame('The values do not match.', trim($xpath->evaluate('string('.$rows.'[1]//*[@id="form_password_first_errors"])')), 'The errors of the field in the row of the first input.');
    self::assertSame(1, $xpath->query('//*[contains(@class, "helper-content")]')->length, 'The helper once.');
    self::assertSame(0, $xpath->query('//*[contains(concat(" ", @class, " "), " field-row-password ")]//*[contains(concat(" ", @class, " "), " field-row ")]')->length, 'No row in a row.');
  }

  public function testTheFieldsetsOnTheRightAreInAColumnOnTheRight(): void
  {
    $xpath = $this->renderLayout([self::fieldset('general', 'master', ['title']), self::fieldset('status', 'right', ['status'])]);

    $container = '//div[@id="form"][contains(concat(" ", @class, " "), " fields-container ")][contains(concat(" ", @class, " "), " has-right ")]';
    self::assertSame(1, $xpath->query($container.'/div[@class="fields-main"]/fieldset[@id="fieldset-general"]//input[@name="form[title]"]')->length, 'The other fieldsets in the main column.');
    self::assertSame(1, $xpath->query($container.'/div[@class="fields-right"]/fieldset[@id="fieldset-status"][contains(@class, "fieldset-position-right")]//input[@name="form[status]"]')->length, 'The fieldset "right" in the column on the right, after the main column.');

    $xpath = $this->renderLayout([self::fieldset('general', 'master', ['title', 'status'])]);
    self::assertSame(1, $xpath->query('//div[@id="form"][@class="fields-container"]/fieldset[@id="fieldset-general"]')->length, 'Without fieldset "right": no column.');
  }

  public function testTheModals(): void
  {
    $inFieldset = self::modal('more', null, ['status']);
    $ofAField = self::modal('popup-editor-title', 'title', []);
    $xpath = $this->renderLayout([self::fieldset('general', 'master', ['title', $inFieldset]), $ofAField]);

    $container = '//div[@id="form"]';
    self::assertSame(1, $xpath->query($container.'/fieldset[@id="fieldset-general"]//ul[@class="fields-rows-container"]/li[@class="field-modal"]/button[@data-modal-open="modal-more"]')->length, 'A modal in a fieldset: a li with its button.');
    self::assertSame(1, $xpath->query('//li[@class="field-modal"]/div[@id="modal-more"]//input[@name="form[status]"]')->length);
    self::assertSame(1, $xpath->query($container.'/div[@id="modal-popup-editor-title"][contains(@class, "modal-area")]')->length, 'A modal at the root of the form: not in a li.');
    self::assertSame(0, $xpath->query('//*[@data-modal-open="modal-popup-editor-title"]')->length, 'A modal of a field: no button of its own, the field opens it.');
    self::assertSame(0, $xpath->query($container.'/li')->length, 'No li at the root of the form.');
  }

  public function testTheRowsOfADefaultFieldsetNotWrapped(): void
  {
    $xpath = $this->renderLayout([['type' => 'rows', 'id' => 'form-fieldset-default', 'name' => 'default', 'children' => ['title']], self::fieldset('status', 'master', ['status'])]);

    $container = '//div[@id="form"][@class="fields-container"]';
    self::assertSame(1, $xpath->query($container.'/ul[@id="form-fieldset-default"][@class="fields-rows-container"]//input[@name="form[title]"]')->length, 'Its rows in a list of rows, at the root of the form.');
    self::assertSame(0, $xpath->query('//fieldset[@id="form-fieldset-default"]')->length, 'No fieldset.');
    self::assertSame(1, $xpath->query($container.'/fieldset[@id="fieldset-status"]//input[@name="form[status]"]')->length, 'The other fieldsets keep their frame.');
  }

  public function testAHiddenFieldIsAHiddenLiInAListOfRows(): void
  {
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $view = $factory->createBuilder(FormType::class)
      ->add('title', TextType::class)
      ->add('parent', HiddenType::class, ['data' => 'node-1', 'attr' => ['data-parent' => '']])
      ->add('position', HiddenType::class, ['data' => '2'])
      ->getForm()
      ->createView();

    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}{{ block('austral_form_widget', '@AustralDesign/form/austral-layout.html.twig') }}")
      ->render(['form' => $view, 'id' => 'form', 'attr' => [], 'austral_layout' => [self::fieldset('general', 'master', ['title', 'parent'])]]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);
    $xpath = new \DOMXPath($document);

    $rows = '//fieldset[@id="fieldset-general"]//ul[@class="fields-rows-container"]';
    self::assertSame(0, $xpath->query($rows.'/div//input[@name="form[parent]"]')->length, 'No div around the hidden field in the list of rows.');
    self::assertSame(1, $xpath->query($rows.'/li[@hidden][contains(concat(" ", @class, " "), " field-row-hidden ")][contains(concat(" ", @class, " "), " field-row-parent ")]/input[@type="hidden"][@name="form[parent]"][@value="node-1"][@data-parent]')->length, 'In a list of rows: the input alone in a hidden li, with its attributes.');
    self::assertSame(0, $xpath->query('//input[@name="form[parent]"]/parent::div')->length, 'No box around the input.');
    self::assertSame(1, $xpath->query('//div[@id="form"]/input[@type="hidden"][@name="form[position]"][@value="2"]')->length, 'Out of the layout (form_rest): the input alone.');
  }

  public function testTheButtonsOfACollectionAreTranslated(): void
  {
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $form = $factory->createBuilder(FormType::class, ['items' => ['first']])
      ->add('items', CollectionType::class, ['entry_type' => TextType::class, 'allow_add' => true, 'allow_delete' => true])
      ->getForm();
    $translator = self::getContainer()->get('translator');
    self::assertInstanceOf(LocaleAwareInterface::class, $translator);
    $translator->setLocale('fr');

    // The variable "austral" of form-bundle (a CollectionEmbedField), given here: design-bundle does not depend on form-bundle
    $austral = ['field_class' => 'collectionEmbedField', 'widget' => ['button' => 'Add an item', 'allow' => ['add' => true, 'delete' => true], 'sortable' => false, 'prototype_name' => '__name__']];
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}{{ form_widget(form.items, {austral: austral}) }}")
      ->render(['form' => $form->createView(), 'austral' => $austral]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);
    $xpath = new \DOMXPath($document);

    self::assertSame('Supprimer', trim($xpath->evaluate('string(//*[@data-embed-id="0"]//button[@data-delete]//*[contains(@class, "entitled")])')), 'The button that deletes an entry: a translated default text.');
    self::assertSame('Add an item', trim($xpath->evaluate('string(//*[@data-collection-add="items"][1]//*[contains(@class, "entitled")])')));
  }

  /**
   * @param list<string|array<string, mixed>> $children
   *
   * @return array<string, mixed>
   */
  private static function modal(string $name, ?string $fieldname, array $children): array
  {
    return [
      'type' => 'modal',
      'id' => 'modal-'.$name,
      'name' => $name,
      'label' => false,
      'fieldname' => $fieldname,
      'modal' => ['class' => null],
      'button' => ['label' => 'Edit', 'picto' => null, 'class' => null],
      'attr' => [],
      'children' => $children,
    ];
  }

  /**
   * The root form of form-bundle (block austral_form_widget) with the layout of its nodes, given here: design-bundle
   * does not depend on form-bundle.
   *
   * @param list<array<string, mixed>> $layout
   */
  private function renderLayout(array $layout): \DOMXPath
  {
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $view = $factory->createBuilder(FormType::class)->add('title', TextType::class)->add('status', TextType::class)->getForm()->createView();

    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}{{ block('austral_form_widget', '@AustralDesign/form/austral-layout.html.twig') }}")
      ->render(['form' => $view, 'id' => 'form', 'attr' => [], 'austral_layout' => $layout]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

    return new \DOMXPath($document);
  }

  /**
   * @param list<string|array<string, mixed>> $children
   *
   * @return array<string, mixed>
   */
  private static function fieldset(string $name, string $position, array $children): array
  {
    return [
      'type' => 'fieldset',
      'id' => 'fieldset-'.$name,
      'name' => $name,
      'label' => false,
      'show_label' => false,
      'label_parameters' => [],
      'position' => $position,
      'theme' => 'secondary',
      'collapse' => false,
      'attr' => [],
      'children' => $children,
    ];
  }

  /**
   * @param array<string, array<string, mixed>> $fields
   */
  private function render(array $fields): \DOMXPath
  {
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $builder = $factory->createBuilder(FormType::class);
    foreach ($fields as $name => $options)
    {
      $builder->add($name, ChoiceType::class, $options);
    }

    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}{{ form_widget(form) }}")
      ->render(['form' => $builder->getForm()->createView()]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

    return new \DOMXPath($document);
  }

  /**
   * The row of an expanded choice (radios "No" / "Yes") with the variable "austral" of form-bundle, given here:
   * design-bundle does not depend on form-bundle.
   *
   * @param array<string, mixed> $austral field_class and widget
   */
  private function renderExpandedRow(array $austral): \DOMXPath
  {
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $view = $factory->createBuilder(FormType::class)
      ->add('status', ChoiceType::class, ['choices' => ['No' => 'no', 'Yes' => 'yes'], 'expanded' => true])
      ->getForm()
      ->createView();
    $austral += ['label_position' => null, 'helper' => null, 'before' => null, 'after' => null, 'container_class' => '', 'size' => ''];

    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}<ul>{{ form_row(form.status, {austral: austral}) }}</ul>")
      ->render(['form' => $view, 'austral' => $austral]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

    return new \DOMXPath($document);
  }

  private function attribute(\DOMXPath $xpath, string $query, string $name): ?string
  {
    $node = $xpath->query($query)->item(0);
    self::assertInstanceOf(\DOMElement::class, $node, "No element {$query}.");

    return $node->hasAttribute($name) ? $node->getAttribute($name) : null;
  }

  /**
   * @return list<string>
   */
  private function values(\DOMXPath $xpath, string $query): array
  {
    $values = [];
    foreach ($xpath->query($query) as $option)
    {
      self::assertInstanceOf(\DOMElement::class, $option);
      $values[] = $option->getAttribute('value');
    }

    return $values;
  }
}
