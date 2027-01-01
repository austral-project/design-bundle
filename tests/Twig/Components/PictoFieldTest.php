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

use Austral\DesignBundle\Picto\PictoSelectorTracker;
use Austral\DesignBundle\Tests\Fixtures\DesignKernel;
use Austral\DesignBundle\Twig\Components\Form\Fields\Picto;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;
use Symfony\Contracts\Service\ResetInterface;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Twig\Environment;

/**
 * Austral:Form:Fields:Picto: the picker in its appearance box with the hidden input of the name of the picto and the
 * picto in its preview (Austral:Picto: a file, or a provider); the first field of a request renders the shared
 * selector (Austral:Form:Fields:PictoSelector): a <template> with the modal, its options (the sources of
 * austral_design.picto.sources) and the templates of the parts that the script clones.
 */
final class PictoFieldTest extends KernelTestCase
{
  private const string FIELD = '//div[contains(concat(" ", @class, " "), " picker ")][contains(concat(" ", @class, " "), " appearance-box ")][contains(concat(" ", @class, " "), " picto-field ")][@data-picto-field]';

  protected static function getKernelClass(): string
  {
    return DesignKernel::class;
  }

  /**
   * FrameworkBundle registers the ErrorHandler of Symfony when the kernel boots: it is removed after the test, as in
   * PickerTest.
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
    $data = new Picto(new PictoSelectorTracker())->preMount(['id' => 'form_picto', 'selector' => true]);

    self::assertSame('form_picto', $data['id']);
    self::assertSame('', $data['name']);
    self::assertNull($data['value']);
    self::assertFalse($data['disabled']);
    self::assertNull($data['chooseLabel']);
    self::assertNull($data['editLabel']);
    self::assertSame([], $data['inputAttr']);
    self::assertArrayNotHasKey('selector', $data, 'Computed, not a prop.');
    self::assertNull(new Picto(new PictoSelectorTracker())->preMount(['id' => 'form_picto', 'value' => ''])['value'], 'An empty value is no picto.');
  }

  public function testTheIdIsRequired(): void
  {
    $this->expectException(MissingOptionsException::class);
    new Picto(new PictoSelectorTracker())->preMount([]);
  }

  public function testTheFirstFieldOfTheRequestHasTheSelector(): void
  {
    $tracker = new PictoSelectorTracker();
    $first = new Picto($tracker);
    $first->postMount([]);
    $second = new Picto($tracker);
    $second->postMount([]);

    self::assertTrue($first->hasSelector());
    self::assertFalse($second->hasSelector());
    self::assertInstanceOf(ResetInterface::class, $tracker);
    $tracker->reset();
    $next = new Picto($tracker);
    $next->postMount([]);
    self::assertTrue($next->hasSelector(), 'The next request renders it again.');
  }

  public function testWithAPicto(): void
  {
    $xpath = $this->render('<twig:Austral:Form:Fields:Picto id="form_picto" name="form[picto]" value="{{ keyname }}" class="my-field" inputAttr="{{ {autocomplete: \'off\'} }}"/>', ['keyname' => 'austral-picto/cog']);

    $field = self::FIELD.'[contains(concat(" ", @class, " "), " my-field ")]';
    self::assertSame(1, $xpath->query($field)->length, 'The picker in its appearance box, the other attributes on it.');
    $input = $field.'/input[@type="hidden"][@data-picker-input]';
    self::assertSame('form_picto', $xpath->evaluate('string('.$input.'/@id)'));
    self::assertSame('form[picto]', $xpath->evaluate('string('.$input.'/@name)'));
    self::assertSame('austral-picto/cog', $xpath->evaluate('string('.$input.'/@value)'));
    self::assertSame('', $xpath->evaluate('string('.$input.'/@autocomplete)'), 'Not valid on a hidden input.');
    $box = $field.'/button[@data-picker-choose][not(@disabled)]';
    self::assertSame(1, $xpath->query($box)->length, 'The box is the button "choose".');
    self::assertSame(1, $xpath->query($box.'/*[@data-picker-preview]/span[contains(concat(" ", @class, " "), " picto ")][contains(concat(" ", @class, " "), " fill ")]//svg')->length, 'The picto rendered on the server.');
    self::assertSame('Edit picto', trim($xpath->evaluate('string('.$box.'//*[contains(@class, "picker-edit")]//*[contains(@class, "entitled")])')));
    self::assertSame(0, $xpath->query($field.'//*[@data-picker-clear]')->length, 'The picto is deleted in the selector.');
  }

  public function testAPictoOfAProvider(): void
  {
    $xpath = $this->render('<twig:Austral:Form:Fields:Picto id="form_picto" name="form[picto]" value="brands/github"/>');

    self::assertSame(1, $xpath->query(self::FIELD.'//*[@data-picker-preview]//svg[@id="brands-github"]')->length, 'Austral:Picto asks the providers.');
  }

  public function testWithoutPictoAndDisabled(): void
  {
    $xpath = $this->render('<twig:Austral:Form:Fields:Picto id="form_picto" name="form[picto]" disabled="{{ true }}"/>', [], 'fr');

    self::assertSame('', $xpath->evaluate('string('.self::FIELD.'/input[@data-picker-input]/@value)'));
    self::assertSame(1, $xpath->query(self::FIELD.'/input[@data-picker-input][@disabled]')->length);
    self::assertSame(1, $xpath->query(self::FIELD.'/button[@data-picker-choose][@disabled]')->length);
    self::assertSame(0, $xpath->query(self::FIELD.'//*[@data-picker-preview]/*')->length, 'No preview without picto.');
    self::assertSame('Sélectionner un picto', trim($xpath->evaluate('string('.self::FIELD.'//*[contains(@class, "picker-empty-label")])')), 'Translated labels by default.');
  }

  public function testTheLabels(): void
  {
    $xpath = $this->render('<twig:Austral:Form:Fields:Picto id="a" chooseLabel="Pick" editLabel="Change" value="austral-picto/cog"/>');

    self::assertSame('Pick', trim($xpath->evaluate('string(//*[contains(@class, "picker-empty-label")])')));
    self::assertSame('Change', trim($xpath->evaluate('string(//*[contains(@class, "picker-edit")]//*[contains(@class, "entitled")])')));
  }

  public function testTheSelectorIsRenderedOnceByTheFirstField(): void
  {
    $html = $this->html('<twig:Austral:Form:Fields:Picto id="first" name="first"/><twig:Austral:Form:Fields:Picto id="second" name="second"/>');
    $xpath = self::xpath($html);

    self::assertSame(2, $xpath->query(self::FIELD)->length);
    self::assertSame(1, substr_count($html, 'data-picto-selector-template='), 'One selector for the fields of the page.');
    $template = $xpath->query('//template[@data-picto-selector-template]')->item(0);
    self::assertNotNull($template);
    self::assertSame('first', $xpath->evaluate('string(preceding-sibling::div[1]/input/@id)', $template), 'After the first field.');

    $options = json_decode($xpath->evaluate('string(@data-picto-selector-template)', $template), true);
    self::assertSame([
      'modal' => 'picto-selector',
      'sources' => ['/my-pictos.json'],
      'libraries' => ['austral-picto' => 'Austral'],
      'hiddenLibraries' => ['loader'],
    ], $options, 'The sources of austral_design.picto.sources.');

    // The next request renders it again
    $tracker = self::getContainer()->get('services_resetter');
    self::assertInstanceOf(ResetInterface::class, $tracker);
    $tracker->reset();
    self::assertSame(1, substr_count($this->html('<twig:Austral:Form:Fields:Picto id="third"/>'), 'data-picto-selector-template='));
  }

  public function testTheSelector(): void
  {
    $html = $this->html('<twig:Austral:Form:Fields:PictoSelector modalId="my-selector"/>');
    // The parser of the tests reads the content of a <template> as the other elements
    $content = self::xpath($html);

    $modal = '//div[@id="my-selector"][contains(@class, "modal-area")][contains(@class, "full")][contains(@class, "picto-selector-modal")][@data-picto-selector]';
    self::assertSame(1, $content->query($modal)->length, 'An Austral:Modal "full".');
    self::assertSame('Select a picto', $content->evaluate('string('.$modal.'/@aria-label)'));
    self::assertSame('Select category', trim($content->evaluate('string('.$modal.'//*[contains(@class, "picto-selector-libraries")]//h2)')));
    self::assertSame(1, $content->query($modal.'//ul[@data-picto-selector-libraries][not(*)]')->length, 'The libraries, filled by the script.');
    $clear = $modal.'//button[@data-picto-selector-clear][contains(@class, "theme-outline")][contains(@class, "color-tertiary")][contains(@class, "align-extended")]';
    self::assertSame('Delete picto', trim($content->evaluate('string('.$clear.'//*[contains(@class, "entitled")])')));
    self::assertSame(1, $content->query($clear.'//svg')->length, 'The picto trash of the button.');
    self::assertSame(1, $content->query($modal.'//input[@type="search"][@id="my-selector-search"][@data-picto-selector-search][@data-modal-autofocus]')->length);
    self::assertSame('Search', trim($content->evaluate('string('.$modal.'//label[@for="my-selector-search"])')));
    self::assertSame(1, $content->query($modal.'//*[@data-picto-selector-groups][not(*)]')->length);

    // The templates of the parts, rendered by the components of the design system
    self::assertSame(1, $content->query('//li/button[@data-picto-selector-library][contains(@class, "theme-link")]//*[contains(@class, "entitled")]')->length, 'The Austral:Button of a library.');
    $group = '//section[@data-picto-selector-group][@hidden]';
    self::assertSame(1, $content->query($group.'/div[contains(@class, "title-area")][@data-picto-selector-group-title]//*[contains(@class, "value")]')->length, 'The Austral:Title of a library.');
    self::assertSame(1, $content->query($group.'/ul[contains(@class, "tiles-area")][contains(@class, "size-xs")][contains(@class, "theme-outline")][@data-picto-selector-tiles][not(*)]')->length, 'Its Austral:Tiles, filled lazily.');
    self::assertSame(2, $content->query('//li[contains(@class, "tile")]/button[@data-picto-selector-value][@aria-pressed="false"]')->length, 'The tile of a picto and the tile of an image.');
    self::assertSame(1, $content->query('//li[contains(@class, "tile")]/button[@data-picto-selector-value]//*[contains(@class, "picto")]//svg')->length);
    self::assertSame(1, $content->query('//li[contains(@class, "tile")]/button[@data-picto-selector-value]//img')->length);
    self::assertSame(6, $content->query('//template')->length, 'The template of the selector and the 5 templates of its parts.');
  }

  /**
   * @param array<string, mixed> $context
   */
  private function render(string $template, array $context = [], string $locale = 'en'): \DOMXPath
  {
    return self::xpath($this->html($template, $context, $locale));
  }

  /**
   * @param array<string, mixed> $context
   */
  private function html(string $template, array $context = [], string $locale = 'en'): string
  {
    $translator = self::getContainer()->get('translator');
    self::assertInstanceOf(LocaleAwareInterface::class, $translator);
    $translator->setLocale($locale);
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);

    return $twig->createTemplate($template)->render($context);
  }

  private static function xpath(string $html): \DOMXPath
  {
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

    return new \DOMXPath($document);
  }
}
