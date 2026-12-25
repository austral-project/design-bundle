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
use Twig\Environment;

/**
 * Austral Component Buttons Test.
 *
 * The buttons of the components are Austral:Buttons: the toggles of Austral:Card and Austral:Form:Fieldset (icon-only,
 * theme link, color primary, picto arrow-down), the button of the informations of Austral:Form:Fields:Upload and the
 * template of a suggestion of the address autocomplete of Austral:Form:Fields:Input. None of them is loaded by the
 * ReloadTrigger module.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class ComponentButtonsTest extends KernelTestCase
{
  /**
   * {@inheritDoc}
   */
  protected static function getKernelClass(): string
  {
    return DesignKernel::class;
  }

  /**
   * tearDown
   * FrameworkBundle registers the ErrorHandler of Symfony when the kernel boots: it is removed after the test, as in
   * ButtonTest.
   *
   * @return void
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
   * testTheToggleOfACardIsAnIconOnlyLinkButton
   *
   * @return void
   */
  public function testTheToggleOfACardIsAnIconOnlyLinkButton(): void
  {
    $xpath = $this->render('<twig:Austral:Card id="block-1" title="Block" collapsible="{{ true }}" open="{{ false }}" toggleLabel="Open or close"/>');

    $toggle = $this->only($xpath, '//button[contains(@class, "card-toggle")]');
    $this->assertIconOnlyLinkButton($toggle, 'austral-picto/simply-down');
    self::assertSame('block-1', $toggle->getAttribute('data-collapse-trigger'));
    self::assertSame('block-1-body', $toggle->getAttribute('aria-controls'));
    self::assertSame('false', $toggle->getAttribute('aria-expanded'));
    self::assertSame('Open or close', $toggle->getAttribute('aria-label'));
  }

  /**
   * testTheToggleOfAFieldsetIsAnIconOnlyLinkButton
   *
   * @return void
   */
  public function testTheToggleOfAFieldsetIsAnIconOnlyLinkButton(): void
  {
    $xpath = $this->render('<twig:Austral:Form:Fieldset id="fieldset-general" name="general" label="General" collapse="{{ true }}" open="{{ true }}"></twig:Austral:Form:Fieldset>');

    $toggle = $this->only($xpath, '//button[contains(@class, "fieldset-collapse-button")]');
    $this->assertIconOnlyLinkButton($toggle, 'austral-picto/simply-down');
    self::assertSame('fieldset-general', $toggle->getAttribute('data-collapse-trigger'));
    self::assertSame('fieldset-general-fields', $toggle->getAttribute('aria-controls'));
    self::assertSame('true', $toggle->getAttribute('aria-expanded'));
    self::assertSame('General', $toggle->getAttribute('aria-label'));
  }

  /**
   * testTheInformationsOfAnUploadAreAnIconOnlyLinkButton
   *
   * @return void
   */
  public function testTheInformationsOfAnUploadAreAnIconOnlyLinkButton(): void
  {
    $xpath = $this->render('<twig:Austral:Form:Fields:Upload id="document" name="document" field="{{ {widget: {extensions: [\'pdf\']} } }}"/>');

    $button = $this->only($xpath, '//button[contains(@class, "file-upload-helper-button")]');
    $this->assertIconOnlyLinkButton($button, 'austral-picto/info');
    self::assertSame('document-upload-infos', $button->getAttribute('aria-describedby'), 'The tooltip describes the button.');
    self::assertSame(1, $xpath->query('//div[@id="document-upload-infos"][@role="tooltip"]')->length);
  }

  /**
   * testTheInputOfAnAddressAutocompleteHasTheTemplateOfASuggestion
   *
   * @return void
   */
  public function testTheInputOfAnAddressAutocompleteHasTheTemplateOfASuggestion(): void
  {
    $xpath = $this->render('<twig:Austral:Form:Fields:Input id="address" name="address" datas="{{ {\'data-address-autocomplete\': {id: \'address\'} } }}"/>');

    $suggestion = $this->only($xpath, '//template[@data-address-autocomplete-template]//button');
    self::assertStringContainsString('theme-link', $suggestion->getAttribute('class'));
    self::assertStringContainsString('full', $suggestion->getAttribute('class'));
    self::assertSame('button', $suggestion->getAttribute('type'));
    self::assertFalse($suggestion->hasAttribute('data-reload-trigger'));
    self::assertSame(1, $xpath->query('//template[@data-address-autocomplete-template]//button//span[contains(@class, "entitled")]')->length, 'The entitled written by the script.');
    self::assertSame(1, $xpath->query('//template[@data-address-autocomplete-template]//button//span[contains(@class, "picto")]/svg')->length, 'The picto austral-picto/pin.');

    $other = $this->render('<twig:Austral:Form:Fields:Input id="title" name="title"/>');
    self::assertSame(0, $other->query('//template')->length, 'No template without the address autocomplete.');
  }

  /**
   * testTheChildrenOfButtonsHaveTheirColorAndTheirPictos
   *
   * @return void
   */
  public function testTheChildrenOfButtonsHaveTheirColorAndTheirPictos(): void
  {
    $xpath = $this->render('<twig:Austral:Buttons children="{{ [{entitled: \'Cancel\', href: \'/\'}, {entitled: \'Delete\', htmlTag: \'button\', color: \'tertiary\', picto: \'austral-picto/trash\', pictoRight: \'austral-picto/arrow-right\'}] }}"/>');

    $delete = $this->only($xpath, '//button');
    self::assertStringContainsString(' color-tertiary', $delete->getAttribute('class'));
    self::assertStringContainsString(' has-picto-left has-picto-right', $delete->getAttribute('class'));
    self::assertSame(2, $xpath->query('//button//span[contains(@class, "picto")]/svg')->length);
    $cancel = $this->only($xpath, '//a');
    self::assertStringContainsString(' color-primary', $cancel->getAttribute('class'), 'The default color.');
    self::assertStringNotContainsString('has-picto', $cancel->getAttribute('class'), 'No picto when it is not given.');
  }

  /**
   * assertIconOnlyLinkButton
   * An icon-only Austral:Button (theme link, color primary) of type button, with a picto, never loaded by the
   * ReloadTrigger module.
   *
   * @param \DOMElement $button
   * @param string      $picto
   *
   * @return void
   */
  private function assertIconOnlyLinkButton(\DOMElement $button, string $picto): void
  {
    $classes = explode(' ', $button->getAttribute('class'));
    foreach (['button', 'theme-link', 'color-primary', 'hide-entitled', 'has-picto-left'] as $class)
    {
      self::assertContains($class, $classes, $button->getAttribute('class'));
    }
    self::assertSame('button', $button->getAttribute('type'));
    self::assertFalse($button->hasAttribute('data-reload-trigger'), 'A button is never loaded by the ReloadTrigger module.');
    $pictos = new \DOMXPath($button->ownerDocument)->query('.//span[contains(@class, "picto")]/svg', $button);
    self::assertNotFalse($pictos);
    self::assertSame(1, $pictos->length, 'The picto '.$picto.'.');
  }

  /**
   * only
   * The only element of the query.
   *
   * @param \DOMXPath $xpath
   * @param string    $query
   *
   * @return \DOMElement
   */
  private function only(\DOMXPath $xpath, string $query): \DOMElement
  {
    $elements = $xpath->query($query);
    self::assertNotFalse($elements);
    self::assertSame(1, $elements->length, $query);
    $element = $elements->item(0);
    self::assertInstanceOf(\DOMElement::class, $element);

    return $element;
  }

  /**
   * render
   * Renders the template.
   *
   * @param string $template
   *
   * @return \DOMXPath
   */
  private function render(string $template): \DOMXPath
  {
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate($template)->render();

    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

    return new \DOMXPath($document);
  }
}
