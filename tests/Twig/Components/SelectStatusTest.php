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
use Austral\DesignBundle\Twig\Components\SelectStatus\SelectStatus;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;
use Twig\Environment;

/**
 * Austral:SelectStatus: the choices normalized (status neutral by default, the current one by current or currentValue),
 * editable only with a choice that changes the value; the markup read by select-status.js and confirm.js (menu button,
 * menu of menuitemradio, links or forms with the CSRF token, data-confirm), the current value only otherwise; the
 * current value as a link (href) with a text of its own (text), the button holding the arrow only.
 */
final class SelectStatusTest extends KernelTestCase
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

  public function testTheChoicesAreNormalized(): void
  {
    [$draft, $published] = SelectStatus::normalize([
      ['label' => 'Draft', 'value' => 'draft'],
      ['label' => 'Published', 'value' => 1, 'status' => 'success', 'url' => '', 'confirm' => true],
    ], '1');

    // The order of the keys depends on the version of OptionsResolver: they are sorted
    $expected = ['label' => 'Draft', 'value' => 'draft', 'url' => null, 'picto' => null, 'status' => 'neutral', 'confirm' => false, 'current' => false, 'class' => null];
    ksort($expected);
    ksort($draft);
    self::assertSame($expected, $draft);
    self::assertSame('1', $published['value'], 'The value is a string.');
    self::assertNull($published['url'], 'An empty URL is no URL.');
    self::assertSame('success', $published['status']);
    self::assertTrue($published['confirm']);
    self::assertTrue($published['current'], 'The choice of the current value.');
  }

  public function testTheCurrentChoiceAndTheEditableState(): void
  {
    $data = new SelectStatus()->preMount(['id' => 'status', 'choices' => [
      ['label' => 'Draft', 'value' => 'draft', 'url' => '/draft', 'current' => true],
      ['label' => 'Published', 'value' => 'published', 'url' => '/published'],
    ]]);

    self::assertSame('draft', $data['current']['value']);
    self::assertTrue($data['editable']);
    self::assertSame('get', $data['method']);

    $data = new SelectStatus()->preMount(['id' => 'status', 'currentValue' => 'draft', 'choices' => [
      ['label' => 'Draft', 'value' => 'draft', 'url' => '/draft'],
      ['label' => 'Published', 'value' => 'published'],
    ]]);
    self::assertSame('draft', $data['current']['value'], 'The choice of currentValue.');
    self::assertFalse($data['editable'], 'Only the current choice has a URL: nothing to change.');

    $data = new SelectStatus()->preMount(['id' => 'status', 'editable' => false, 'choices' => [['label' => 'Draft', 'value' => 'draft', 'url' => '/draft']]]);
    self::assertFalse($data['editable']);
    self::assertNull($data['current'], 'No current choice.');
  }

  public function testAnIdIsRequired(): void
  {
    $this->expectException(MissingOptionsException::class);
    new SelectStatus()->preMount(['choices' => []]);
  }

  public function testAnUnknownStatusIsRefused(): void
  {
    $this->expectException(InvalidOptionsException::class);
    SelectStatus::normalize([['label' => 'Draft', 'value' => 'draft', 'status' => 'danger']]);
  }

  public function testAnUnknownMethodIsRefused(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new SelectStatus()->preMount(['id' => 'status', 'method' => 'delete']);
  }

  public function testTheMenuOfTheChoices(): void
  {
    $xpath = $this->render('<twig:Austral:SelectStatus id="page-1-status" choices="{{ choices }}"/>', ['choices' => [
      ['label' => 'Published', 'value' => 'published', 'status' => 'success', 'url' => '/pages/1/status/published', 'picto' => 'austral-picto/check'],
      ['label' => 'Draft <b>', 'value' => 'draft', 'status' => 'warning', 'url' => '/pages/1/status/draft', 'current' => true],
      ['label' => 'Archived', 'value' => 'archived'],
    ]]);

    $root = '//div[@id="page-1-status"]';
    self::assertSame('', $this->attribute($xpath, $root, 'data-select-status'), 'The component select-status.');
    self::assertSame('', $this->attribute($xpath, $root, 'data-reload-trigger-ignore'), 'A click in it does not open the row of a list.');
    $toggle = $root.'//button[@data-select-status-toggle]';
    self::assertSame('button', $this->attribute($xpath, $toggle, 'type'));
    self::assertSame('menu', $this->attribute($xpath, $toggle, 'aria-haspopup'));
    self::assertSame('false', $this->attribute($xpath, $toggle, 'aria-expanded'));
    self::assertSame('page-1-status-menu', $this->attribute($xpath, $toggle, 'aria-controls'));
    self::assertSame('Status: Draft <b>. Change the status', $this->attribute($xpath, $toggle, 'aria-label'), 'The current value in the label, escaped.');
    self::assertSame('Draft <b>', trim($xpath->evaluate('string('.$toggle.'//*[contains(@class, "status-warning")])')), 'The current value in the colors of its status.');
    self::assertNull($this->attribute($xpath, $toggle, 'id'), 'No id on the button (rows of a list).');

    $menu = $root.'//ul[@id="page-1-status-menu"]';
    self::assertSame('menu', $this->attribute($xpath, $menu, 'role'));
    self::assertSame('Change the status', $this->attribute($xpath, $menu, 'aria-label'));
    self::assertSame(3, $xpath->query($menu.'/li[@role="none"]//*[@role="menuitemradio"][@data-select-status-item][@tabindex="-1"]')->length, 'One item by choice, in their order.');

    $link = $menu.'//a[@href="/pages/1/status/published"]';
    self::assertSame('menuitemradio', $this->attribute($xpath, $link, 'role'));
    self::assertSame('false', $this->attribute($xpath, $link, 'aria-checked'));
    self::assertSame('', $this->attribute($xpath, $link, 'data-reload-trigger'), 'Loaded by the ReloadTrigger module.');
    self::assertSame('Published', trim($xpath->evaluate('string('.$link.'//*[contains(@class, "status-success")])')));
    self::assertSame(1, $xpath->query($link.'//span[contains(@class, "picto")]/svg')->length, 'The picto of the choice.');

    $current = $menu.'//*[@role="menuitemradio"][@aria-checked="true"]';
    self::assertSame(1, $xpath->query($current)->length, 'One checked item.');
    self::assertSame('true', $this->attribute($xpath, $current, 'aria-disabled'), 'The current choice does not change the value.');
    self::assertNull($this->attribute($xpath, $current, 'href'));
    self::assertSame('Draft <b>', trim($xpath->evaluate('string('.$current.'//*[contains(@class, "status-warning")])')));

    $disabled = $menu.'//*[@role="menuitemradio"][normalize-space(.)="Archived"]';
    self::assertSame('true', $this->attribute($xpath, $disabled, 'aria-disabled'), 'A choice without URL is disabled.');
    self::assertSame('false', $this->attribute($xpath, $disabled, 'aria-checked'));
    self::assertSame(1, $xpath->query($disabled.'//*[contains(@class, "status-neutral")]')->length, 'Neutral without status.');
    self::assertSame(0, $xpath->query('//form')->length, 'Method get: no form.');
  }

  public function testTheChoicesInPostAndTheConfirmation(): void
  {
    $xpath = $this->render('<twig:Austral:SelectStatus id="page-1-status" method="post" token="csrf-token" currentValue="published" choices="{{ choices }}"/>', ['choices' => [
      ['label' => 'Published', 'value' => 'published', 'status' => 'success', 'url' => '/pages/1/status/published'],
      ['label' => 'Draft', 'value' => 'draft', 'status' => 'warning', 'url' => '/pages/1/status/draft'],
      ['label' => 'Unpublished', 'value' => 'unpublished', 'url' => '/pages/1/status/unpublished', 'confirm' => true],
    ]]);

    $draft = '//form[@method="post"][@action="/pages/1/status/draft"]';
    self::assertSame('', $this->attribute($xpath, $draft, 'data-reload-trigger'), 'Sent by the ReloadTrigger module.');
    self::assertSame('csrf-token', $this->attribute($xpath, $draft.'/input[@type="hidden"][@name="_token"]', 'value'));
    self::assertSame('false', $this->attribute($xpath, $draft.'/button[@type="submit"][@role="menuitemradio"]', 'aria-checked'));
    self::assertSame(0, $xpath->query('//form[@action="/pages/1/status/published"]')->length, 'The current choice: no form.');

    $unpublished = '//form[@method="post"][@action="/pages/1/status/unpublished"]';
    self::assertSame('', $this->attribute($xpath, $unpublished, 'data-select-status-form'), 'Sent by select-status.js after the confirmation.');
    self::assertSame('csrf-token', $this->attribute($xpath, $unpublished.'/input[@name="_token"]', 'value'));
    $button = $unpublished.'/button[@type="button"][@role="menuitemradio"]';
    self::assertSame('Change the status?', $this->attribute($xpath, $button, 'data-confirm'), 'The confirmation modal of confirm.js.');
    self::assertSame('The status will become “Unpublished”.', $this->attribute($xpath, $button, 'data-confirm-text'), 'The text cites the status.');
    self::assertSame('Confirm', $this->attribute($xpath, $button, 'data-confirm-yes'));
    self::assertSame('Cancel', $this->attribute($xpath, $button, 'data-confirm-no'));
    self::assertNull($this->attribute($xpath, $button, 'data-confirm-url'), 'An action of the page: the form is sent at "confirm::accepted".');
  }

  public function testAConfirmationInGet(): void
  {
    $xpath = $this->render('<twig:Austral:SelectStatus id="status" choices="{{ choices }}"/>', ['choices' => [
      ['label' => 'Draft', 'value' => 'draft', 'current' => true],
      ['label' => 'Unpublished', 'value' => 'unpublished', 'url' => '/unpublish', 'confirm' => true],
    ]]);

    $button = '//button[@type="button"][@data-select-status-url="/unpublish"]';
    self::assertSame('Change the status?', $this->attribute($xpath, $button, 'data-confirm'));
    self::assertSame(0, $xpath->query('//a[@href="/unpublish"]')->length, 'No link: the URL is loaded after the confirmation.');
  }

  public function testTheCurrentValueOnlyWhenItCannotBeChanged(): void
  {
    $choices = ['choices' => [
      ['label' => 'Draft', 'value' => 'draft', 'status' => 'warning', 'current' => true, 'url' => '/draft'],
      ['label' => 'Published', 'value' => 'published', 'status' => 'success'],
    ]];
    $xpath = $this->render('<twig:Austral:SelectStatus id="status" choices="{{ choices }}"/>', $choices);

    self::assertSame(0, $xpath->query('//*[@data-select-status]')->length, 'No component.');
    self::assertSame(0, $xpath->query('//button | //ul | //a | //form')->length, 'No button, no menu.');
    self::assertSame('Draft', trim($xpath->evaluate('string(//span[@id="status"]//*[contains(@class, "status-warning")])')), 'The current value in the colors of its status.');

    $xpath = $this->render('<twig:Austral:SelectStatus id="status" editable="{{ false }}" choices="{{ choices }}"/>', ['choices' => [
      ['label' => 'Draft', 'value' => 'draft', 'current' => true],
      ['label' => 'Published', 'value' => 'published', 'url' => '/published'],
    ]]);
    self::assertSame(0, $xpath->query('//*[@data-select-status]')->length, 'editable false.');

    $xpath = $this->render('<twig:Austral:SelectStatus id="status" choices="{{ choices }}"/>', ['choices' => [['label' => 'Draft', 'value' => 'draft']]]);
    self::assertSame('', trim($xpath->evaluate('string(//body)')), 'Nothing without a current value.');
  }

  public function testTheLabelsTranslatedWithTheirDomain(): void
  {
    $xpath = $this->render('<twig:Austral:SelectStatus id="status" translationDomain="austral" choices="{{ choices }}"/>', ['choices' => [
      ['label' => 'confirm.yes', 'value' => 'yes', 'current' => true],
      ['label' => 'confirm.no', 'value' => 'no', 'url' => '/no'],
    ]]);

    self::assertSame('Status: Confirm. Change the status', $this->attribute($xpath, '//button[@data-select-status-toggle]', 'aria-label'));
    self::assertSame('Cancel', trim($xpath->evaluate('string(//a[@href="/no"])')));
  }

  public function testTheCurrentValueIsALinkWithATextOfItsOwn(): void
  {
    $xpath = $this->render('<twig:Austral:SelectStatus id="page-1-en" href="/pages/1/edit/en" text="EN" hrefLabel="English: edit" method="post" token="csrf-token" choices="{{ choices }}"/>', ['choices' => [
      ['label' => 'Published', 'value' => 'published', 'status' => 'success', 'url' => '/pages/1/status/published', 'current' => true],
      ['label' => 'Draft', 'value' => 'draft', 'status' => 'warning', 'url' => '/pages/1/status/draft'],
    ]]);

    $link = '//div[@id="page-1-en"]/a[@href="/pages/1/edit/en"]';
    self::assertSame('English: edit', $this->attribute($xpath, $link, 'aria-label'));
    $value = $link.'//*[contains(@class, "status-success")]';
    self::assertSame('EN', trim($xpath->evaluate('string('.$value.')')), 'The text in the colors of the status.');
    self::assertSame('Published', $this->attribute($xpath, $value, 'title'), 'The label of the status as title.');
    $toggle = '//div[@id="page-1-en"]/button[@data-select-status-toggle]';
    self::assertSame('Status: Published. Change the status', $this->attribute($xpath, $toggle, 'aria-label'));
    self::assertSame(0, $xpath->query($toggle.'//*[contains(@class, "status-area")]')->length, 'The button holds the arrow only.');
    self::assertSame(1, $xpath->query('//form[@action="/pages/1/status/draft"]/input[@name="_token"][@value="csrf-token"]')->length, 'The menu as without link.');
    self::assertSame('Published', $this->text($xpath, '//ul[@id="page-1-en-menu"]//*[@aria-checked="true"]'), 'The labels in the menu.');
  }

  public function testTheSubjectIsInTheNames(): void
  {
    $xpath = $this->render('<twig:Austral:SelectStatus id="page-1" subject="{{ subject }}" choices="{{ choices }}"/>', ['subject' => 'Salt & pepper', 'choices' => [
      ['label' => 'Published', 'value' => 'published', 'url' => '/published', 'current' => true],
      ['label' => 'Draft', 'value' => 'draft', 'url' => '/draft'],
    ]]);

    self::assertSame('Status: Published. Change the status: Salt & pepper', $this->attribute($xpath, '//button[@data-select-status-toggle]', 'aria-label'), 'Escaped once.');
    self::assertSame('Change the status: Salt & pepper', $this->attribute($xpath, '//ul[@id="page-1-menu"]', 'aria-label'));
  }

  public function testALinkWithoutChoiceThatChangesTheValue(): void
  {
    $xpath = $this->render('<twig:Austral:SelectStatus id="page-1-fr" href="/pages/1/edit/fr" text="FR" choices="{{ choices }}"/>', ['choices' => [
      ['label' => 'Draft', 'value' => 'draft', 'status' => 'warning', 'current' => true],
    ]]);

    self::assertSame(0, $xpath->query('//button | //ul')->length, 'No menu.');
    self::assertSame('FR', trim($xpath->evaluate('string(//span[@id="page-1-fr"]/a[@href="/pages/1/edit/fr"]//*[contains(@class, "status-warning")])')));

    $xpath = $this->render('<twig:Austral:SelectStatus id="page-1-de" href="/pages/1/edit/de" text="DE"/>', []);
    self::assertSame('DE', trim($xpath->evaluate('string(//a[@href="/pages/1/edit/de"]//*[contains(@class, "status-neutral")])')), 'Without current choice: the text, neutral.');
    self::assertSame(0, $xpath->query('//*[@title]')->length, 'No label to give as title.');
  }

  /**
   * @param array<string, mixed> $context
   */
  private function render(string $template, array $context): \DOMXPath
  {
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate($template)->render($context);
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
   * text
   * The text of an element without the one of its pictos (the title of an SVG).
   *
   * @param \DOMXPath $xpath
   * @param string    $query
   *
   * @return string
   */
  private function text(\DOMXPath $xpath, string $query): string
  {
    $text = '';
    foreach ($xpath->query($query.'//text()[not(ancestor::svg)]') ?: [] as $node)
    {
      $text .= $node->textContent;
    }

    return trim($text);
  }
}
