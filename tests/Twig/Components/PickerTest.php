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
use Austral\DesignBundle\Twig\Components\Form\Fields\Picker;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Twig\Environment;

/**
 * Austral:Form:Fields:Picker: the hidden input of the value, its preview (block preview, with a value only) and the
 * buttons "choose" and "clear" (hidden without value), with the data hooks of the script of the bundle that uses it;
 * the other attributes on the container. Appearance box (3.1, the default): the whole box is the button "choose", an illustration
 * and the label "choose" without value, the label "edit" with a value, no button "clear".
 */
final class PickerTest extends KernelTestCase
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
    $data = new Picker()->preMount(['id' => 'form_picto']);

    self::assertSame('form_picto', $data['id']);
    self::assertSame('', $data['name']);
    self::assertNull($data['value']);
    self::assertFalse($data['disabled']);
    self::assertFalse($data['chooseDisabled']);
    self::assertNull($data['chooseLabel']);
    self::assertNull($data['clearLabel']);
    self::assertNull($data['editLabel']);
    self::assertSame('box', $data['appearance'], 'The box of 3.1 by default (the field of a picto).');
    self::assertSame([], $data['inputAttr']);
    self::assertSame('inline', new Picker()->preMount(['id' => 'form_picto', 'appearance' => 'inline'])['appearance']);
    self::assertNull(new Picker()->preMount(['id' => 'form_picto', 'value' => ''])['value'], 'An empty value is no value.');
    self::assertSame('12', new Picker()->preMount(['id' => 'form_picto', 'value' => 12])['value']);
  }

  public function testAnUnknownAppearanceIsRefused(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new Picker()->preMount(['id' => 'form_picto', 'appearance' => 'large']);
  }

  public function testTheIdIsRequired(): void
  {
    $this->expectException(MissingOptionsException::class);
    new Picker()->preMount([]);
  }

  public function testWithAValue(): void
  {
    $xpath = $this->render('<twig:Austral:Form:Fields:Picker appearance="inline" id="form_picto" name="form[picto]" value="{{ keyname }}" class="my-picker" data-my-picker="{{ options }}" inputAttr="{{ {autocomplete: \'off\'} }}"><twig:block name="preview"><twig:Austral:Picto name="{{ keyname }}"/></twig:block></twig:Austral:Form:Fields:Picker>', ['keyname' => 'austral-picto/cog', 'options' => '{"url":"/picker"}']);

    $picker = '//div[contains(concat(" ", @class, " "), " picker ")][contains(concat(" ", @class, " "), " my-picker ")]';
    self::assertSame(1, $xpath->query($picker.'[contains(concat(" ", @class, " "), " appearance-inline ")]')->length, 'Inline.');
    self::assertSame('{"url":"/picker"}', $xpath->evaluate('string('.$picker.'/@data-my-picker)'), 'The other attributes on the container.');
    $input = $picker.'/input[@type="hidden"][@data-picker-input]';
    self::assertSame('form_picto', $xpath->evaluate('string('.$input.'/@id)'));
    self::assertSame('form[picto]', $xpath->evaluate('string('.$input.'/@name)'));
    self::assertSame('austral-picto/cog', $xpath->evaluate('string('.$input.'/@value)'));
    self::assertSame('', $xpath->evaluate('string('.$input.'/@autocomplete)'), 'Not valid on a hidden input.');
    self::assertSame(1, $xpath->query($picker.'/*[@data-picker-preview]//*[contains(@class, "picto")]//svg')->length, 'The preview of the value.');
    $choose = $picker.'//button[@data-picker-choose]';
    self::assertSame('Choose', trim($xpath->evaluate('string('.$choose.'//*[contains(@class, "entitled")])')));
    self::assertNull($xpath->query($choose)->item(0)?->attributes?->getNamedItem('disabled'));
    $clear = $picker.'//button[@data-picker-clear]';
    self::assertSame(1, $xpath->query($clear.'[contains(@class, "hide-entitled")][contains(@class, "color-tertiary")]')->length, 'Icon-only, tertiary.');
    self::assertSame('Clear', trim($xpath->evaluate('string('.$clear.'//*[contains(@class, "entitled")])')));
    self::assertSame(0, $xpath->query($clear.'[@hidden]')->length, 'Shown with a value.');
  }

  public function testWithoutValue(): void
  {
    $xpath = $this->render('<twig:Austral:Form:Fields:Picker appearance="inline" id="form_picto" name="form[picto]"><twig:block name="preview"><span class="never">x</span></twig:block></twig:Austral:Form:Fields:Picker>');

    self::assertSame('', $xpath->evaluate('string(//input[@data-picker-input]/@value)'));
    self::assertSame(0, $xpath->query('//*[@data-picker-preview]/*')->length, 'No preview without value.');
    self::assertSame(1, $xpath->query('//*[@data-picker-preview]')->length, 'The zone of the preview stays, for the script.');
    self::assertSame(1, $xpath->query('//button[@data-picker-clear][@hidden]')->length, 'Nothing to clear.');
  }

  public function testTheLabelsAndTheStates(): void
  {
    $xpath = $this->render('<twig:Austral:Form:Fields:Picker appearance="inline" id="a" name="a" value="x" chooseLabel="Pick a picto" clearLabel="Remove the picto" chooseDisabled="{{ true }}"/>');

    self::assertSame('Pick a picto', trim($xpath->evaluate('string(//button[@data-picker-choose]//*[contains(@class, "entitled")])')));
    self::assertSame('Remove the picto', trim($xpath->evaluate('string(//button[@data-picker-clear]//*[contains(@class, "entitled")])')));
    self::assertSame(1, $xpath->query('//button[@data-picker-choose][@disabled]')->length, 'chooseDisabled: the button "choose" only.');
    self::assertSame(0, $xpath->query('//button[@data-picker-clear][@disabled]')->length);

    $xpath = $this->render('<twig:Austral:Form:Fields:Picker appearance="inline" id="a" name="a" value="x" disabled="{{ true }}"/>', [], 'fr');
    self::assertSame(1, $xpath->query('//div[contains(concat(" ", @class, " "), " picker ")][contains(@class, "disabled")]/input[@disabled]')->length);
    self::assertSame(2, $xpath->query('//button[@data-picker-choose or @data-picker-clear][@disabled]')->length, 'disabled: the input and the buttons.');
    self::assertSame('Choisir', trim($xpath->evaluate('string(//button[@data-picker-choose]//*[contains(@class, "entitled")])')), 'Translated labels by default.');
    self::assertSame('Vider', trim($xpath->evaluate('string(//button[@data-picker-clear]//*[contains(@class, "entitled")])')));
  }

  public function testTheBoxWithAValue(): void
  {
    $xpath = $this->render('<twig:Austral:Form:Fields:Picker appearance="box" id="form_picto" name="form[picto]" value="{{ keyname }}" data-my-picker=""><twig:block name="preview"><twig:Austral:Picto name="{{ keyname }}"/></twig:block></twig:Austral:Form:Fields:Picker>', ['keyname' => 'austral-picto/cog']);

    $picker = '//div[contains(concat(" ", @class, " "), " picker ")][contains(concat(" ", @class, " "), " appearance-box ")][@data-my-picker]';
    self::assertSame(1, $xpath->query($picker)->length);
    self::assertSame('austral-picto/cog', $xpath->evaluate('string('.$picker.'/input[@type="hidden"][@data-picker-input]/@value)'));
    $box = $picker.'/button[@type="button"][contains(@class, "picker-box")][@data-picker-choose]';
    self::assertSame(1, $xpath->query($box)->length, 'The whole box is the button "choose".');
    self::assertSame(1, $xpath->query('//*[@data-picker-choose]')->length);
    self::assertNull($xpath->query($box)->item(0)?->attributes?->getNamedItem('disabled'));
    self::assertSame(1, $xpath->query($box.'/*[@data-picker-preview]//*[contains(@class, "picto")]//svg')->length, 'The preview in the box.');
    self::assertSame('Edit', trim($xpath->evaluate('string('.$box.'//*[contains(@class, "picker-edit")]//*[contains(@class, "button")]//*[contains(@class, "entitled")])')), 'An Austral:Button "edit" in the box.');
    self::assertSame(1, $xpath->query($box.'/span[@class="picker-edit"]/span[contains(concat(" ", @class, " "), " button ")]')->length, 'A span: the box is the button.');
    self::assertSame(0, $xpath->query($box.'//button')->length, 'No button in the button.');
    self::assertSame(0, $xpath->query('//*[@data-picker-clear]')->length, 'No button "clear": the bundle brings it in its choice.');
  }

  public function testTheBoxWithoutValue(): void
  {
    $xpath = $this->render('<twig:Austral:Form:Fields:Picker appearance="box" id="form_picto" name="form[picto]"><twig:block name="preview"><span class="never">x</span></twig:block></twig:Austral:Form:Fields:Picker>');

    $box = '//div[contains(@class, "appearance-box")]/button[contains(@class, "picker-box")][@data-picker-choose]';
    $preview = $xpath->query($box.'/*[@data-picker-preview]')->item(0);
    self::assertNotNull($preview, 'The zone of the preview stays, for the script.');
    self::assertSame(0, $preview->childNodes->length, 'Empty: the state "without value" of the styles (:empty).');
    self::assertSame(1, $xpath->query($box.'//*[contains(@class, "picker-empty")]//svg[@id="picker-picto-svg"]')->length, 'The illustration (templates/svg/picker-empty.svg.twig).');
    self::assertSame('Choose', trim($xpath->evaluate('string('.$box.'//*[contains(@class, "picker-empty-label")])')));

    $xpath = $this->render('<twig:Austral:Form:Fields:Picker appearance="box" id="a" name="a" value="x" chooseLabel="Select a picto" editLabel="Edit the picto" chooseDisabled="{{ true }}"/>');
    self::assertSame('Select a picto', trim($xpath->evaluate('string(//*[contains(@class, "picker-empty-label")])')));
    self::assertSame('Edit the picto', trim($xpath->evaluate('string(//*[contains(@class, "picker-edit")]//*[contains(@class, "entitled")])')));
    self::assertSame(1, $xpath->query('//button[@data-picker-choose][@disabled]')->length, 'chooseDisabled: the box.');

    $xpath = $this->render('<twig:Austral:Form:Fields:Picker appearance="box" id="a" name="a" value="x" disabled="{{ true }}"/>', [], 'fr');
    self::assertSame(1, $xpath->query('//div[contains(@class, "disabled")]/input[@disabled]')->length);
    self::assertSame(1, $xpath->query('//button[@data-picker-choose][@disabled]')->length);
    self::assertSame('Modifier', trim($xpath->evaluate('string(//*[contains(@class, "picker-edit")]//*[contains(@class, "entitled")])')), 'Translated label by default.');
    self::assertSame('Choisir', trim($xpath->evaluate('string(//*[contains(@class, "picker-empty-label")])')));
  }

  /**
   * @param array<string, mixed> $context
   */
  private function render(string $template, array $context = [], string $locale = 'en'): \DOMXPath
  {
    $translator = self::getContainer()->get('translator');
    self::assertInstanceOf(LocaleAwareInterface::class, $translator);
    $translator->setLocale($locale);
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate($template)->render($context);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

    return new \DOMXPath($document);
  }
}
