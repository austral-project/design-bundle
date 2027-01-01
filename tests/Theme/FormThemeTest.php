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
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Twig\Markup;

/**
 * The form theme of the design system (@AustralDesign/form/austral-layout.html.twig): a select (ChoiceType not
 * expanded) is Austral:Form:Fields:Select, with the options of Symfony; a repeated password (PasswordField of
 * form-bundle) is a row of the design system for each input; the fieldsets "right" are in a column on the right.
 */
final class FormThemeTest extends KernelTestCase
{
  /**
   * HTML of the last form rendered by renderUploadForm(), for the assertions read with the HTML5 parser.
   */
  private string $uploadHtml = '';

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
    self::assertSame(['noResults', 'noChoices', 'search'], array_keys($labels), 'The labels of the values: only for the multiple select.');
    self::assertSame(['', 'draft', 'published'], $this->values($xpath, $select.'/option'), 'One empty option, the placeholder.');
    self::assertSame('All', trim($xpath->evaluate('string('.$select.'/option[1])')));
    self::assertSame('published', $this->attribute($xpath, $select.'/option[@selected]', 'value'));
  }

  public function testARequiredSelectWithoutEmptyChoice(): void
  {
    $xpath = $this->render(['status' => ['choices' => ['Draft' => 'draft'], 'required' => true, 'data' => 'draft']]);

    self::assertNull($this->attribute($xpath, '//select[@id="form_status"]', 'required'), 'Not valid without empty choice.');
    self::assertSame('true', $this->attribute($xpath, '//select[@id="form_status"]', 'aria-required'));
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
    $austral = ['field_class' => 'switchField', 'widget' => [], 'label_position' => null, 'helper' => null, 'before' => null, 'after' => null, 'outside' => null, 'container_class' => '', 'size' => ''];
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

  public function testTheCodeField(): void
  {
    // The attributes given by the CodeField of form-bundle, and its field class
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $view = $factory->createBuilder(FormType::class)
      ->add('code', TextareaType::class, ['data' => '  <b>', 'attr' => ['data-code-editor' => 'php', 'data-code-editor-language-field' => 'language']])
      ->getForm()
      ->createView();
    $austral = ['field_class' => 'codeField', 'widget' => [], 'label_position' => null, 'helper' => null, 'before' => null, 'after' => null, 'outside' => null, 'container_class' => '', 'size' => ''];
    $html = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}<ul>{{ form_row(form.code, {austral: austral}) }}</ul>")
      ->render(['form' => $view, 'austral' => $austral]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);
    $xpath = new \DOMXPath($document);

    self::assertStringContainsString(' field-row-code ', ' '.$this->attribute($xpath, '//li[contains(concat(" ", @class, " "), " field-row ")]', 'class').' ');
    self::assertSame('php', $this->attribute($xpath, '//textarea', 'data-code-editor'));
    self::assertSame('language', $this->attribute($xpath, '//textarea', 'data-code-editor-language-field'));
    $labels = json_decode((string) $this->attribute($xpath, '//textarea', 'data-code-editor-labels'), true);
    self::assertIsArray($labels);
    self::assertSame('Press Escape, then Tab, to leave the editor.', $labels['leave'] ?? null, 'The text for the screen readers.');
    self::assertSame('  <b>', $xpath->query('//textarea')->item(0)?->textContent, 'The code escaped, its indentation kept.');
  }

  /**
   * The texts of a wysiwyg field, read by wysiwyg.js: the name of the toolbar and how to leave the editor too.
   */
  public function testTheTextsOfAWysiwygField(): void
  {
    $factory = self::getContainer()->get('form.factory');
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    self::assertInstanceOf(Environment::class, $twig);
    $view = $factory->createBuilder(FormType::class)
      ->add('text', TextareaType::class, ['attr' => ['data-wysiwyg' => 'true']])
      ->getForm()
      ->createView();
    $html = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}{{ form_widget(form.text) }}")->render(['form' => $view]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);
    $labels = json_decode((string) $this->attribute(new \DOMXPath($document), '//textarea', 'data-wysiwyg-labels'), true);

    self::assertIsArray($labels);
    self::assertSame('Toolbar', $labels['toolbar'] ?? null);
    self::assertSame('Press Escape, then Tab, to leave the editor.', $labels['leave'] ?? null);
  }

  /**
   * The name of a field does not give it the styles of a type of row: a text named "code" is not a code editor.
   */
  public function testTheNameOfAFieldIsNotATypeOfRow(): void
  {
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $template = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}<ul>{{ form_row(form|first, {austral: austral}) }}</ul>");
    $austral = ['field_class' => 'textField', 'widget' => [], 'label_position' => null, 'helper' => null, 'before' => null, 'after' => null, 'outside' => null, 'container_class' => '', 'size' => ''];
    // The types that the styles declare (field-declaration()), and two others
    $types = ['radio', 'hidden'];
    foreach (glob(__DIR__.'/../../assets/components/form/fields/*/_*.scss') ?: [] as $file)
    {
      preg_match_all('/field-declaration\([a-z-]+, "&\.field-row-([a-z-]+)"/', (string) file_get_contents($file), $matches);
      $types = [...$types, ...$matches[1]];
    }
    self::assertContains('code', $types);
    foreach (array_unique([...$types, 'title']) as $name)
    {
      $document = new \DOMDocument();
      $document->loadHTML($template->render(['form' => $factory->createBuilder(FormType::class)->add($name, TextType::class)->getForm()->createView(), 'austral' => $austral]), \LIBXML_NOERROR | \LIBXML_NOWARNING);
      $class = ' '.$this->attribute(new \DOMXPath($document), '//*[contains(concat(" ", @class, " "), " field-row ")]', 'class').' ';
      self::assertStringContainsString(' field-row-text ', $class, $name);
      self::assertSame('title' === $name, str_contains($class, " field-row-{$name} "), $name);
    }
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

  public function testAFieldWithAnErrorIsMarked(): void
  {
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $form = $factory->createBuilder(FormType::class)->add('text', TextareaType::class, ['required' => false])->getForm();
    $form->submit(['text' => '']);
    $render = static function () use ($form, $twig): \DOMXPath {
      $austral = ['field_class' => 'wysiwygField', 'widget' => [], 'label_position' => null, 'helper' => 'Some help', 'before' => null, 'after' => null, 'outside' => null, 'container_class' => '', 'size' => ''];
      $html = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}<ul>{{ form_row(form.text, {austral: austral}) }}</ul>")->render(['form' => $form->createView(), 'austral' => $austral]);
      $document = new \DOMDocument();
      $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

      return new \DOMXPath($document);
    };

    self::assertSame(1, $render()->query('//textarea[not(@aria-invalid)][@aria-describedby="form_text_helper"]')->length);
    $form->get('text')->addError(new FormError('Empty.'));
    $xpath = $render();
    self::assertSame('true', $this->attribute($xpath, '//textarea', 'aria-invalid'), 'Read by the editor of the textarea.');
    self::assertSame('form_text_errors form_text_helper', $this->attribute($xpath, '//textarea', 'aria-describedby'));
    self::assertSame(1, $xpath->query('//*[@id="form_text_errors"]')->length);
    self::assertSame(1, $xpath->query('//*[@id="form_text_helper"]')->length);
  }

  public function testThePhoneField(): void
  {
    // PhoneField of form-bundle: the input "tel" with data-phone (the key) and its default country, its hidden fields
    // (international number, country) with the same key and their errors, in its row "phone"
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $form = $factory->createBuilder(FormType::class)
      ->add('phone', TelType::class)
      ->add('phoneFull', HiddenType::class, ['error_bubbling' => false, 'attr' => ['autocomplete' => 'off', 'data-own' => 'kept']])
      ->add('phoneCountry', HiddenType::class, ['error_bubbling' => false])
      ->getForm();
    $form->get('phoneFull')->addError(new FormError('The international phone number is not valid.'));
    $austral = [
      'field_class' => 'phoneField',
      'widget' => ['full_field' => 'phoneFull', 'country_field' => 'phoneCountry', 'default_country' => 'be', 'key' => 'form_phone', 'full_id' => 'form_phoneFull', 'country_id' => 'form_phoneCountry'],
      'label_position' => null, 'helper' => null, 'before' => null, 'after' => null, 'outside' => null, 'container_class' => '', 'size' => '',
    ];

    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}<ul>{{ form_row(form.phone, {austral: austral}) }}</ul>{{ form_rest(form) }}")
      ->render(['form' => $form->createView(), 'austral' => $austral]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);
    $xpath = new \DOMXPath($document);
    $row = '//li[contains(concat(" ", @class, " "), " field-row-phone ")]';

    self::assertSame('tel', $this->attribute($xpath, $row.'//input[@id="form_phone"]', 'type'));
    self::assertSame('form_phone', $this->attribute($xpath, '//input[@id="form_phone"]', 'data-phone'));
    self::assertSame('be', $this->attribute($xpath, '//input[@id="form_phone"]', 'data-phone-default-country'));
    self::assertSame('form_phone', $this->attribute($xpath, $row.'//input[@type="hidden"][@id="form_phoneFull"]', 'data-phone-full'));
    self::assertSame('kept', $this->attribute($xpath, '//input[@id="form_phoneFull"]', 'data-own'), 'Its own attributes kept.');
    self::assertSame(0, $xpath->query('//input[@type="hidden"][@autocomplete]')->length, 'Not valid on a hidden input.');
    self::assertSame('form_phone', $this->attribute($xpath, $row.'//input[@type="hidden"][@id="form_phoneCountry"]', 'data-phone-country'));
    self::assertSame(1, $xpath->query('//input[@name="form[phoneFull]"]')->length, 'Not rendered again by form_rest().');
    self::assertStringContainsString('The international phone number is not valid.', $xpath->evaluate('string('.$row.')'), 'The errors of the hidden fields in the row.');
  }

  public function testThePhoneFieldWithoutHiddenFields(): void
  {
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $view = $factory->createBuilder(FormType::class)->add('phone', TelType::class)->getForm()->createView();
    $austral = [
      'field_class' => 'phoneField',
      'widget' => ['full_field' => null, 'country_field' => null, 'default_country' => null, 'key' => 'form_phone', 'full_id' => null, 'country_id' => null],
      'label_position' => null, 'helper' => null, 'before' => null, 'after' => null, 'outside' => null, 'container_class' => '', 'size' => '',
    ];

    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}<ul>{{ form_row(form.phone, {austral: austral}) }}</ul>")
      ->render(['form' => $view, 'austral' => $austral]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);
    $xpath = new \DOMXPath($document);

    self::assertSame('form_phone', $this->attribute($xpath, '//input[@id="form_phone"]', 'data-phone'));
    self::assertNull($this->attribute($xpath, '//input[@id="form_phone"]', 'data-phone-default-country'));
    self::assertSame(0, $xpath->query('//input[@type="hidden"]')->length);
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

  public function testTheColorsOfAChoiceAreNotAnAttributeStyle(): void
  {
    // Set by choice-list.js: a strict Content Security Policy refuses an attribute style
    $xpath = $this->renderExpandedRow(['field_class' => 'choiceField', 'widget' => ['multiple' => false, 'direction' => 'vertical', 'colors' => ['Yes' => ['backgroundHighlight' => 'green', 'colorChecked' => 'white']]]]);

    self::assertSame(1, $xpath->query('//li[@data-style="--choice-item-background-checked: green;--choice-item-label-checked-color: white;"]')->length);
    self::assertSame(1, $xpath->query('//li[@data-style]')->length, 'A choice without colors: the colors of the theme.');
    self::assertSame(0, $xpath->query('//*[@style]')->length);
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
    $austral = ['field_class' => 'passwordField', 'widget' => ['repeat' => true], 'label_position' => null, 'helper' => 'At least 8 characters.', 'before' => null, 'after' => null, 'outside' => null, 'container_class' => '', 'size' => ''];
    $html = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}<ul>{{ form_row(form.password, {austral: austral}) }}</ul>")
      ->render(['form' => $form->createView(), 'austral' => $austral]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);
    $xpath = new \DOMXPath($document);

    $group = '//body/ul/li[@id="form_password"][contains(concat(" ", @class, " "), " groups-fields ")][contains(@class, "group-row")]';
    self::assertSame(1, $xpath->query($group)->length, 'The repeated field: a group of fields in the list of the fieldset.');
    $rows = $group.'/ul[@class="fields-rows-container"]/*[contains(concat(" ", @class, " "), " field-row-password ")]';
    self::assertSame(2, $xpath->query($rows)->length, 'A row of the design system by input, in the ul of the group.');
    foreach (['first' => 'Password *', 'second' => 'Confirmation *'] as $name => $label)
    {
      $row = $rows.'[.//input[@id="form_password_'.$name.'"]]';
      self::assertSame('password', $this->attribute($xpath, $row.'//input[@id="form_password_'.$name.'"]', 'type'));
      self::assertSame($label, trim($xpath->evaluate('string('.$row.'//label[@for="form_password_'.$name.'"])')));
      self::assertSame(1, $xpath->query($row.'//button[@data-password-toggle="#form_password_'.$name.'"]')->length, 'Its own button show / hide, on its input.');
      self::assertSame('Show or hide the password', trim($xpath->evaluate('string('.$row.'//button[@data-password-toggle]//span[@class="entitled"])')), 'Its name for the screen readers.');
    }
    self::assertSame('The values do not match.', trim($xpath->evaluate('string('.$rows.'[1]//*[@id="form_password_first_errors"])')), 'The errors of the field in the row of the first input.');
    self::assertSame(1, $xpath->query('//*[contains(@class, "helper-content")]')->length, 'The helper once.');
    self::assertSame(0, $xpath->query('//*[contains(concat(" ", @class, " "), " field-row-password ")]//*[contains(concat(" ", @class, " "), " field-row ")]')->length, 'No row in a row.');
  }

  public function testAFieldsetWithATitleIsANamedGroup(): void
  {
    $xpath = $this->renderLayout([['label' => 'Information', 'show_label' => true] + self::fieldset('general', 'master', ['title']), self::fieldset('box', 'master', ['status'])]);

    $group = '//fieldset[@id="fieldset-general"][@role="group"]';
    self::assertSame('fieldset-general-title', $this->attribute($xpath, $group, 'aria-labelledby'));
    self::assertStringContainsString('Information', (string) $xpath->query('//*[@id="fieldset-general-title"]')->item(0)?->textContent);
    self::assertSame(1, $xpath->query('//fieldset[@id="fieldset-box"][@role="presentation"][not(@aria-labelledby)]')->length, 'Without title: only a box.');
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

  public function testThePageAddsItsFieldsetsAfterThoseOfTheForm(): void
  {
    $xpath = $this->renderLayout([self::fieldset('general', 'master', ['title', 'status'])], new Markup('<section id="page">Page</section>', 'UTF-8'));

    self::assertSame(1, $xpath->query('//div[@id="form"]/fieldset[@id="fieldset-general"]/following-sibling::section[@id="page"]')->length, 'In the container of the fields (austral_append).');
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

  public function testTheModalsHaveAName(): void
  {
    $xpath = $this->renderLayout([self::fieldset('general', 'master', [
      ['label' => 'More options'] + self::modal('titled', null, ['title']),
      self::modal('more', null, ['status']),
    ])]);

    self::assertSame('modal-titled-title', $this->attribute($xpath, '//div[@id="modal-titled"][@role="dialog"]', 'aria-labelledby'));
    self::assertSame('More options', trim($xpath->evaluate('string(//*[@id="modal-titled-title"])')), 'Named by its title.');
    self::assertSame('Edit', $this->attribute($xpath, '//div[@id="modal-more"][@role="dialog"]', 'aria-label'), 'Without title: by the label of its button.');
  }

  public function testTheButtonOfAModalTakesTheOptionsOfTheButton(): void
  {
    // The options of the button of a modal given by form-bundle (size, theme, color, align, full, hide_label, data)
    $modal = self::modal('link', null, ['status']);
    $modal['button'] += ['size' => 'sm', 'theme' => 'outline', 'color' => 'secondary', 'align' => 'extended', 'full' => true, 'hide_label' => true, 'data' => ['target' => 'url']];
    $xpath = $this->renderLayout([self::fieldset('general', 'master', ['title', $modal])]);

    $class = $this->attribute($xpath, '//button[@data-modal-open="modal-link"]', 'class');
    foreach (['size-sm', 'theme-outline', 'color-secondary', 'align-extended', 'full', 'hide-entitled'] as $expected)
    {
      self::assertContains($expected, explode(' ', $class), "The class {$expected} of the button.");
    }
    self::assertSame('url', $this->attribute($xpath, '//button[@data-modal-open="modal-link"]', 'data-target'), 'The data of the button.');

    $class = $this->attribute($this->renderLayout([self::fieldset('general', 'master', ['title', self::modal('more', null, ['status'])])]), '//button[@data-modal-open="modal-more"]', 'class');
    self::assertNotContains('size-sm', explode(' ', $class), 'Without option: the defaults of the button.');
    self::assertNotContains('theme-outline', explode(' ', $class));
    self::assertNotContains('hide-entitled', explode(' ', $class));
  }

  public function testTheFieldsOfTheModalOfAnUploadAreInTheModalOfTheUpload(): void
  {
    // The modal of an upload field (popup-editor-<field> of entity-file-bundle, here in a fieldset): its fields are in
    // the modal of Austral:Form:Fields:Upload, opened by its edit button, and the modal of the layout is not rendered
    $editor = self::modal('popup-editor-image', 'image', ['imageReelname', 'imageAlt']);
    $xpath = $this->renderUploadForm([self::fieldset('general', 'master', ['title', 'image', $editor])]);

    $modal = '//form//div[@id="form_image-upload-modal"][contains(@class, "modal-area")]';
    $fields = $modal.'//div[contains(@class, "file-upload-modal-info")]/ul[contains(concat(" ", @class, " "), " file-upload-modal-fields ")]';
    self::assertSame(1, $xpath->query($fields.'//input[@name="form[imageReelname]"]')->length, 'The name of the file in the modal of the upload, in the <form>.');
    self::assertSame(1, $xpath->query($fields.'//input[@name="form[imageAlt]"]')->length, 'The alternative text in the modal of the upload, in the <form>.');
    self::assertSame(1, $xpath->query($fields.'//label[@for="form_imageAlt"]')->length, 'Each field has its label.');
    self::assertSame(0, $xpath->query('//*[@id="modal-popup-editor-image"]')->length, 'The modal of the layout is not rendered: one modal by file.');
    self::assertSame(['form_image-upload-modal'], array_map(static fn (\DOMElement $button): string => $button->getAttribute('data-modal-open'), iterator_to_array($xpath->query('//*[@data-modal-open]'))), 'One edit button, which opens the modal of the upload.');
    self::assertSame(1, $xpath->query('//input[@name="form[imageAlt]"]')->length, 'Each field rendered once.');
    self::assertSame(0, $xpath->query('//div[contains(concat(" ", @class, " "), " field-container ")]//div[@id="form_image-upload-modal"]')->length, 'The modal is outside the container of the field (div.field-container).');
    // Read with the HTML5 parser (as a browser): the HTML 4 parser of DOMDocument can close the row before the modal
    $document = \Dom\HTMLDocument::createFromString('<!DOCTYPE html><body>'.$this->uploadHtml.'</body>', \LIBXML_NOERROR);
    $uploadModal = $document->getElementById('form_image-upload-modal');
    self::assertNotNull($uploadModal);
    $row = $uploadModal->parentElement;
    self::assertNotNull($row);
    self::assertSame('LI', $row->tagName, 'The modal is at the end of the row of the field.');
    self::assertContains('field-row-image', explode(' ', (string) $row->getAttribute('class')), 'The row of the upload field.');
    self::assertSame(1, $xpath->query('//div[@id="form_image-upload-modal"]')->length, 'One modal.');
    self::assertSame(1, $xpath->query('//input[@type="file"]')->length, 'One input of the file (the modal part does not render the field).');
  }

  public function testWithoutModalTheUploadHasNoFields(): void
  {
    $xpath = $this->renderUploadForm([self::fieldset('general', 'master', ['title', 'image', 'imageReelname', 'imageAlt'])]);

    self::assertSame(1, $xpath->query('//div[@id="form_image-upload-modal"]')->length);
    self::assertSame(0, $xpath->query('//ul[contains(concat(" ", @class, " "), " file-upload-modal-fields ")]')->length, 'No list of fields without modal of the field.');
    self::assertSame(1, $xpath->query('//fieldset[@id="fieldset-general"]//input[@name="form[imageAlt]"]')->length, 'The fields stay where the layout puts them.');
  }

  public function testTheRowsOfADefaultFieldsetNotWrapped(): void
  {
    $xpath = $this->renderLayout([['type' => 'rows', 'id' => 'form-fieldset-default', 'name' => 'default', 'children' => ['title']], self::fieldset('status', 'master', ['status'])]);

    $container = '//div[@id="form"][@class="fields-container"]';
    self::assertSame(1, $xpath->query($container.'/ul[@id="form-fieldset-default"][@class="fields-rows-container"]//input[@name="form[title]"]')->length, 'Its rows in a list of rows, at the root of the form.');
    self::assertSame(0, $xpath->query('//fieldset[@id="form-fieldset-default"]')->length, 'No fieldset.');
    self::assertSame(1, $xpath->query($container.'/fieldset[@id="fieldset-status"]//input[@name="form[status]"]')->length, 'The other fieldsets keep their frame.');
  }

  public function testATemplateIsInALiInAListOfRows(): void
  {
    $template = static fn (string $name): array => ['type' => 'template', 'template' => $name, 'template_vars' => [], 'austral' => []];
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $twig->setLoader(new ChainLoader([$twig->getLoader(), new ArrayLoader([
      'row' => "\n<li id=\"own-row\">Row</li>\n",
      'details' => '<dl id="details"><dt>Name</dt><dd>Value</dd></dl>',
      'empty' => "\n",
    ])]));
    $xpath = $this->renderLayout([self::fieldset('general', 'master', [$template('row'), $template('details'), $template('empty')])]);

    $rows = '//fieldset[@id="fieldset-general"]//ul[@class="fields-rows-container"]';
    self::assertSame(0, $xpath->query($rows.'/*[not(self::li)]')->length, 'Only li in a ul.');
    self::assertSame(2, $xpath->query($rows.'/li')->length, 'Nothing for an empty template.');
    self::assertSame(1, $xpath->query($rows.'/li[@id="own-row"]')->length, 'A template that renders its own li is kept.');
    self::assertSame(1, $xpath->query($rows.'/li/dl[@id="details"]')->length);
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
   * @param Markup|null                $append the markup of the page (variable austral_append)
   */
  private function renderLayout(array $layout, ?Markup $append = null): \DOMXPath
  {
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $view = $factory->createBuilder(FormType::class)->add('title', TextType::class)->add('status', TextType::class)->getForm()->createView();

    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}{{ block('austral_form_widget', '@AustralDesign/form/austral-layout.html.twig') }}")
      ->render(['form' => $view, 'id' => 'form', 'attr' => [], 'austral_layout' => $layout] + (null !== $append ? ['austral_append' => $append] : []));
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

    return new \DOMXPath($document);
  }

  /**
   * A form with an upload field "image" and the fields of its modal (imageReelname, imageAlt), in its <form>, with the
   * layout of form-bundle given in the variables of the view (form.vars.austral_layout) as form-bundle does.
   *
   * @param list<array<string, mixed>> $layout
   */
  private function renderUploadForm(array $layout): \DOMXPath
  {
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $view = $factory->createBuilder(FormType::class)
      ->add('title', TextType::class)
      ->add('image', FileType::class, ['required' => false])
      ->add('imageReelname', TextType::class, ['required' => false])
      ->add('imageAlt', TextType::class, ['required' => false])
      ->getForm()
      ->createView();
    $view->vars['austral_layout'] = $layout;
    // The upload field with its presentation of form-bundle (vars.austral), rendered in an Austral row as in the admin
    $view->children['image']->vars['austral'] = [
      'field_class' => 'uploadField', 'widget' => [],
      'label_position' => null, 'helper' => null, 'before' => null, 'after' => null, 'outside' => null, 'container_class' => '', 'size' => '',
    ];

    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}{{ form_start(form) }}{{ block('austral_form_widget', '@AustralDesign/form/austral-layout.html.twig') }}{{ form_end(form, {render_rest: false}) }}")
      ->render(['form' => $view, 'id' => 'form', 'attr' => [], 'austral_layout' => $layout]);
    $this->uploadHtml = $html;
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
    $austral += ['label_position' => null, 'helper' => null, 'before' => null, 'after' => null, 'outside' => null, 'container_class' => '', 'size' => ''];

    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}<ul>{{ form_row(form.status, {austral: austral}) }}</ul>")
      ->render(['form' => $view, 'austral' => $austral]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

    return new \DOMXPath($document);
  }

  public function testTheBoxBeforeOrAfterTheValueHasTheBackgroundOfTheField(): void
  {
    // before_background / after_background of form-bundle (form.vars.austral) give beforeBackground / afterBackground
    // to Austral:Form:Row: the box of the slot has the class "background"
    $xpath = $this->renderTextRow(['before' => ['html' => 'https://', 'template' => null, 'component' => null, 'parameters' => []], 'before_background' => true, 'after' => ['html' => '€', 'template' => null, 'component' => null, 'parameters' => []]]);

    self::assertSame(1, $xpath->query('//div[contains(concat(" ", @class, " "), " field-before ")][contains(concat(" ", @class, " "), " background ")][contains(., "https://")]')->length, 'The box before the value with a background.');
    self::assertSame(1, $xpath->query('//div[contains(concat(" ", @class, " "), " field-after ")][not(contains(concat(" ", @class, " "), " background "))][contains(., "€")]')->length, 'The box after the value without background (default).');
  }

  public function testTheSlotOutsideIsUnderTheBoxOfTheField(): void
  {
    // outside of form-bundle (form.vars.austral): in the row (block "outside" of Austral:Form:Row), after the box
    $xpath = $this->renderTextRow(['outside' => ['html' => '<small class="slot-outside">Summary</small>', 'template' => null, 'component' => null, 'parameters' => []]]);

    $outside = $xpath->query('//small[@class="slot-outside"]')->item(0);
    self::assertInstanceOf(\DOMElement::class, $outside);
    self::assertSame(0, $xpath->query('ancestor::div[contains(concat(" ", @class, " "), " field-container ")]', $outside)->length, 'Out of the box of the field.');
    $box = $outside->parentNode;
    self::assertInstanceOf(\DOMElement::class, $box);
    self::assertSame('field-outside', $box->getAttribute('class'), 'In its box div.field-outside.');
    self::assertSame(1, $xpath->query('preceding-sibling::div[contains(concat(" ", @class, " "), " field-container ")]', $box)->length, 'In the row, after the box of the field.');
    self::assertSame(0, $this->renderTextRow([])->query('//div[@class="field-outside"]')->length, 'No box without slot.');
  }

  /**
   * The row of a text field rendered by the theme, with the variable "austral" of form-bundle given here.
   *
   * @param array<string, mixed> $austral
   */
  private function renderTextRow(array $austral): \DOMXPath
  {
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $view = $factory->createBuilder(FormType::class)
      ->add('website', TextType::class)
      ->getForm()
      ->createView();
    $austral += ['field_class' => 'textField', 'widget' => [], 'label_position' => null, 'helper' => null, 'before' => null, 'after' => null, 'outside' => null, 'container_class' => '', 'size' => ''];

    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}<ul>{{ form_row(form.website, {austral: austral}) }}</ul>")
      ->render(['form' => $view, 'austral' => $austral]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

    return new \DOMXPath($document);
  }

  public function testTheNumberFieldHasACounterByDefault(): void
  {
    // NumberField of form-bundle with its counter (widget.counter): a button − in the box before the value, a button +
    // in the box after it, translated, controlling the input; the bounds and the step on the input, in a row "number"
    $translator = self::getContainer()->get('translator');
    self::assertInstanceOf(LocaleAwareInterface::class, $translator);
    $translator->setLocale('fr');
    $xpath = $this->renderNumberRow(['widget' => ['counter' => true, 'min' => 0, 'max' => 5, 'step' => 0.5]]);

    self::assertStringContainsString(' field-row-number ', ' '.$this->attribute($xpath, '//li[contains(concat(" ", @class, " "), " field-row ")]', 'class').' ');
    $subtract = '//div[contains(concat(" ", @class, " "), " field-before ")]//button[@data-number-subtract]';
    $add = '//div[contains(concat(" ", @class, " "), " field-after ")]//button[@data-number-add]';
    self::assertSame(1, $xpath->query($subtract)->length);
    self::assertSame(1, $xpath->query($add)->length);
    self::assertSame('form_rating', $this->attribute($xpath, $subtract, 'aria-controls'));
    self::assertSame('form_rating', $this->attribute($xpath, $add, 'aria-controls'));
    self::assertSame('button', $this->attribute($xpath, $add, 'type'));
    self::assertSame('Diminuer la valeur', trim($xpath->evaluate('string('.$subtract.'//*[contains(@class, "entitled")])')), 'A translated label.');
    self::assertSame('Augmenter la valeur', trim($xpath->evaluate('string('.$add.'//*[contains(@class, "entitled")])')));
    self::assertNull($this->attribute($xpath, $subtract, 'disabled'), 'Enabled with the field: input.js disables it at its bound.');
    self::assertSame('0', $this->attribute($xpath, '//input[@id="form_rating"]', 'data-number-min'));
    self::assertSame('5', $this->attribute($xpath, '//input[@id="form_rating"]', 'data-number-max'));
    self::assertSame('0.5', $this->attribute($xpath, '//input[@id="form_rating"]', 'data-number-step'));
  }

  public function testTheCounterOfAnIntegerWithoutBounds(): void
  {
    $xpath = $this->renderNumberRow(['widget' => ['counter' => true, 'min' => null, 'max' => null, 'step' => 1]], IntegerType::class);

    self::assertStringContainsString(' field-row-number ', ' '.$this->attribute($xpath, '//li[contains(concat(" ", @class, " "), " field-row ")]', 'class').' ', 'An integer with its counter: a row "number" too.');
    self::assertSame(1, $xpath->query('//button[@data-number-subtract]')->length);
    self::assertSame(1, $xpath->query('//button[@data-number-add]')->length);
    self::assertNull($this->attribute($xpath, '//input[@id="form_rating"]', 'data-number-min'), 'No bound: no attribute.');
    self::assertNull($this->attribute($xpath, '//input[@id="form_rating"]', 'data-number-max'));
    self::assertSame('1', $this->attribute($xpath, '//input[@id="form_rating"]', 'data-number-step'));
  }

  public function testTheNumberFieldWithoutCounter(): void
  {
    $xpath = $this->renderNumberRow(['widget' => ['counter' => false, 'min' => 0, 'max' => 5, 'step' => 1]], IntegerType::class);

    self::assertSame(0, $xpath->query('//button[@data-number-subtract] | //button[@data-number-add]')->length);
    self::assertNull($this->attribute($xpath, '//input[@id="form_rating"]', 'data-number-step'));
    self::assertNull($this->attribute($xpath, '//input[@id="form_rating"]', 'data-number-min'));
    self::assertStringNotContainsString(' field-row-number ', ' '.$this->attribute($xpath, '//li[contains(concat(" ", @class, " "), " field-row ")]', 'class').' ', 'The row of its form type.');
  }

  public function testTheSlotsOfANumberFieldAreBetweenTheButtonsAndTheInput(): void
  {
    $xpath = $this->renderNumberRow([
      'widget' => ['counter' => true, 'min' => null, 'max' => null, 'step' => 1],
      'before' => ['html' => '<span class="slot-before">Qty</span>', 'template' => null, 'component' => null, 'parameters' => []],
      'after' => ['html' => '<span class="slot-after">kg</span>', 'template' => null, 'component' => null, 'parameters' => []],
    ]);

    self::assertSame(1, $xpath->query('//div[contains(concat(" ", @class, " "), " field-before ")]//span[@class="slot-before"]/preceding::button[@data-number-subtract]')->length, 'The button −, then the slot before.');
    self::assertSame(1, $xpath->query('//div[contains(concat(" ", @class, " "), " field-after ")]//span[@class="slot-after"]/following::button[@data-number-add]')->length, 'The slot after, then the button +.');
  }

  public function testTheButtonsOfADisabledNumberFieldAreDisabled(): void
  {
    $xpath = $this->renderNumberRow(['widget' => ['counter' => true, 'min' => null, 'max' => null, 'step' => 1]], NumberType::class, ['disabled' => true]);

    self::assertNotNull($this->attribute($xpath, '//button[@data-number-subtract]', 'disabled'));
    self::assertNotNull($this->attribute($xpath, '//button[@data-number-add]', 'disabled'));
  }

  /**
   * The errors of the form itself, found by the ReloadTrigger module, which gives them the focus; not those of a field.
   *
   * @return void
   */
  public function testTheErrorsOfTheForm(): void
  {
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $render = static function (int $errors) use ($factory, $twig): \DOMXPath {
      $form = $factory->createBuilder(FormType::class)->add('title', TextType::class)->getForm();
      $form->submit(['title' => '']);
      $form->get('title')->addError(new FormError('Wrong title.'));
      for ($i = 1; $i <= $errors; ++$i)
      {
        $form->addError(new FormError("Refused {$i}."));
      }
      $html = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}{{ form(form) }}")->render(['form' => $form->createView()]);
      $document = new \DOMDocument();
      $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

      return new \DOMXPath($document);
    };

    $xpath = $render(0);
    self::assertSame(1, $xpath->query('//*[@id="form_title_errors"]')->length);
    self::assertSame(0, $xpath->query('//*[@data-form-error]')->length, 'The error of a field is in its row.');

    foreach ([1, 2] as $errors)
    {
      $xpath = $render($errors);
      self::assertSame(1, $xpath->query('//*[@data-form-error]')->length);
      self::assertSame('form_errors', $this->attribute($xpath, '//form//*[@data-form-error]', 'id'));
      self::assertSame('-1', $this->attribute($xpath, '//*[@data-form-error]', 'tabindex'), 'Focusable by the script only.');
      for ($i = 1; $i <= $errors; ++$i)
      {
        self::assertStringContainsString("Refused {$i}.", $xpath->evaluate('string(//*[@data-form-error])'));
      }
    }
  }

  /**
   * The row of a number field "rating" rendered by the theme, with the variable "austral" of form-bundle (a NumberField)
   * given here.
   *
   * @param array<string, mixed> $austral
   * @param class-string         $type
   * @param array<string, mixed> $options
   */
  private function renderNumberRow(array $austral, string $type = NumberType::class, array $options = []): \DOMXPath
  {
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $view = $factory->createBuilder(FormType::class)
      ->add('rating', $type, $options)
      ->getForm()
      ->createView();
    $austral += ['field_class' => 'numberField', 'widget' => [], 'label_position' => null, 'helper' => null, 'before' => null, 'after' => null, 'outside' => null, 'container_class' => '', 'size' => ''];

    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate("{% form_theme form '@AustralDesign/form/austral-layout.html.twig' %}<ul>{{ form_row(form.rating, {austral: austral}) }}</ul>")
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
