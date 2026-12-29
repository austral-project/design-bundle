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
use Austral\DesignBundle\Twig\Base\Action;
use Austral\DesignBundle\Twig\Components\Button\Button;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Twig\Environment;

/**
 * Austral Button Test.
 *
 * Internal or external link of Austral:Button (Base\Action): an internal link is loaded by the ReloadTrigger module
 * (data-reload-trigger); target "_blank" always makes the link external; isInternal false no longer forces a target.
 * Only an action with an href gets data-reload-trigger by default: never a button, a span or a link without href.
 * A link with an href is a link for the screen readers: role "button" is for the clickable elements without role.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(Action::class)]
#[CoversClass(Button::class)]
final class ButtonTest extends KernelTestCase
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
   * FrameworkBundle registers the ErrorHandler of Symfony (exception handler) when the kernel boots: it is removed
   * after the test, otherwise PHPUnit marks it as risky ("did not remove its own exception handlers").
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
   * testAnInternalLinkIsLoadedByTheReloadTrigger
   *
   * @return void
   */
  public function testAnInternalLinkIsLoadedByTheReloadTrigger(): void
  {
    $link = $this->link('<twig:Austral:Button href="/pages" entitled="Pages" />');

    self::assertSame('/pages', $link->getAttribute('href'));
    self::assertTrue($link->hasAttribute('data-reload-trigger'));
    self::assertFalse($link->hasAttribute('target'));
  }

  /**
   * testTheAdditionalTextAsWritten
   *
   * @return void
   */
  public function testTheAdditionalTextAsWritten(): void
  {
    self::assertStringNotContainsString('additional-as-written', $this->link('<twig:Austral:Button href="/api" entitled="Pages" additional="/pages" />')->getAttribute('class'), 'In uppercase by default, as before.');
    self::assertStringContainsString('additional-as-written', $this->link('<twig:Austral:Button href="/api" entitled="Pages" additional="/pages" :additionalUppercase="false" />')->getAttribute('class'));
  }

  /**
   * testTargetBlankMakesTheLinkExternal
   *
   * @return void
   */
  public function testTargetBlankMakesTheLinkExternal(): void
  {
    $link = $this->link('<twig:Austral:Button href="/preview/1" entitled="Preview" target="_blank" />');

    self::assertSame('_blank', $link->getAttribute('target'));
    self::assertFalse($link->hasAttribute('data-reload-trigger'), 'A link opened in a new tab is never loaded by the ReloadTrigger module.');
  }

  /**
   * testTargetBlankAddsRelNoopener
   *
   * @return void
   */
  public function testTargetBlankAddsRelNoopener(): void
  {
    self::assertSame('noopener', $this->link('<twig:Austral:Button href="/preview/1" entitled="Preview" target="_blank" />')->getAttribute('rel'), 'A new tab gets no access to the page (window.opener).');
    self::assertSame('noreferrer noopener', $this->link('<twig:Austral:Button href="/preview/1" entitled="Preview" target="_blank" rel="noreferrer" />')->getAttribute('rel'), 'A rel given gets noopener.');
    self::assertSame('external NoOpener', $this->link('<twig:Austral:Button href="/preview/1" entitled="Preview" target="_blank" rel="external NoOpener" />')->getAttribute('rel'), 'A rel with noopener (any case) is kept.');
    self::assertFalse($this->link('<twig:Austral:Button href="/pages" entitled="Pages" />')->hasAttribute('rel'), 'No rel without target _blank.');
    self::assertFalse($this->link('<twig:Austral:Button href="https://austral.dev" entitled="Website" target="austral" :isInternal="false" />')->hasAttribute('rel'), 'No rel for another target.');
  }

  /**
   * testTargetBlankIsComparedInLowerCase
   *
   * @return void
   */
  public function testTargetBlankIsComparedInLowerCase(): void
  {
    $link = $this->link('<twig:Austral:Button href="/preview/1" entitled="Preview" target="_BLANK" />');

    self::assertSame('_BLANK', $link->getAttribute('target'));
    self::assertFalse($link->hasAttribute('data-reload-trigger'), 'A new tab in upper case is never loaded by the ReloadTrigger module.');
    self::assertSame('noopener', $link->getAttribute('rel'));
  }

  /**
   * testTargetBlankWinsOverIsInternalTrue
   *
   * @return void
   */
  public function testTargetBlankWinsOverIsInternalTrue(): void
  {
    $link = $this->link('<twig:Austral:Button href="/preview/1" entitled="Preview" target="_blank" :isInternal="true" />');

    self::assertSame('_blank', $link->getAttribute('target'));
    self::assertFalse($link->hasAttribute('data-reload-trigger'));
  }

  /**
   * testAnExternalLinkWithoutTargetOpensInTheSameTab
   *
   * @return void
   */
  public function testAnExternalLinkWithoutTargetOpensInTheSameTab(): void
  {
    $link = $this->link('<twig:Austral:Button href="https://austral.dev" entitled="Website" :isInternal="false" />');

    self::assertSame('https://austral.dev', $link->getAttribute('href'));
    self::assertFalse($link->hasAttribute('target'), 'isInternal false no longer forces target "_blank".');
    self::assertFalse($link->hasAttribute('data-reload-trigger'));
  }

  /**
   * testAnExternalLinkKeepsItsOtherTarget
   *
   * @return void
   */
  public function testAnExternalLinkKeepsItsOtherTarget(): void
  {
    $link = $this->link('<twig:Austral:Button href="https://austral.dev" entitled="Website" target="austral" :isInternal="false" />');

    self::assertSame('austral', $link->getAttribute('target'));
    self::assertFalse($link->hasAttribute('data-reload-trigger'));
  }

  /**
   * testAButtonWithoutHrefHasNoReloadTrigger
   *
   * @return void
   */
  public function testAButtonWithoutHrefHasNoReloadTrigger(): void
  {
    $button = $this->element('<twig:Austral:Button htmlTag="button" type="button" entitled="Open" />', 'button');

    self::assertFalse($button->hasAttribute('data-reload-trigger'), 'A button is never loaded by the ReloadTrigger module by default.');
    self::assertFalse($button->hasAttribute('href'));
  }

  /**
   * testASpanHasNoReloadTrigger
   *
   * @return void
   */
  public function testASpanHasNoReloadTrigger(): void
  {
    self::assertFalse($this->element('<twig:Austral:Button htmlTag="span" entitled="Label" />', 'span[contains(concat(" ", @class, " "), " button ")]')->hasAttribute('data-reload-trigger'));
    self::assertFalse($this->element('<twig:Austral:Button htmlTag="span" href="/pages" entitled="Label" />', 'span[contains(concat(" ", @class, " "), " button ")]')->hasAttribute('data-reload-trigger'), 'A span never keeps an href.');
  }

  /**
   * testALinkWithoutHrefHasNoReloadTrigger
   *
   * @return void
   */
  public function testALinkWithoutHrefHasNoReloadTrigger(): void
  {
    self::assertFalse($this->link('<twig:Austral:Button entitled="Pages" />')->hasAttribute('data-reload-trigger'));
    self::assertFalse($this->link('<twig:Austral:Button href="" entitled="Pages" />')->hasAttribute('data-reload-trigger'), 'An empty href is no href.');
  }

  /**
   * testAnExplicitReloadTriggerIsKept
   *
   * @return void
   */
  public function testAnExplicitReloadTriggerIsKept(): void
  {
    $link = $this->link('<twig:Austral:Button entitled="Pages" data-reload-trigger="" :reloadTriggerOptions="{pathUrl: \'/pages\'}" />');

    self::assertTrue($link->hasAttribute('data-reload-trigger'), 'data-reload-trigger given without href is kept.');
    self::assertSame(['pathUrl' => '/pages'], json_decode($link->getAttribute('data-reload-trigger-options'), true));
  }

  /**
   * testTheCurrentButtonKeepsItsClass
   *
   * @return void
   */
  public function testTheCurrentButtonKeepsItsClass(): void
  {
    $button = $this->element('<twig:Austral:Button href="/pages" entitled="Pages" class="my-button" isCurrent="{{ true }}"/>', 'span[contains(@class, "button ")]');

    self::assertStringEndsWith(' my-button current', $button->getAttribute('class'));
    self::assertStringEndsWith(' current', $this->element('<twig:Austral:Button href="/pages" entitled="Pages" isCurrent="{{ true }}"/>', 'span[contains(@class, "button ")]')->getAttribute('class'));
  }

  /**
   * roles
   *
   * @return iterable<string, array{string, string, string|null, string|null}> Attributes, tag, role, type
   */
  public static function roles(): iterable
  {
    yield 'link with an href' => ['href="/pages"', 'a', null, null];
    yield 'external link' => ['href="/pages" target="_blank"', 'a', null, null];
    yield 'button' => ['htmlTag="button"', 'button', null, 'button'];
    yield 'submit button' => ['htmlTag="button" type="submit"', 'button', null, 'submit'];
    yield 'link without href' => ['data-modal-open="recipe"', 'a', 'button', null];
    yield 'disabled link' => ['href="/pages" disabled="{{ true }}"', 'a', 'button', null];
    yield 'span' => ['htmlTag="span"', 'span', 'button', null];
    yield 'current button' => ['href="/pages" isCurrent="{{ true }}"', 'span', null, null];
    yield 'current link' => ['aria-current="page"', 'a', null, null];
    yield 'role given' => ['href="/pages" role="tab"', 'a', 'tab', null];
    yield 'role given to a span' => ['htmlTag="span" role="presentation"', 'span', 'presentation', null];
  }

  /**
   * testOnlyAClickableElementWithoutRoleOfItsOwnHasTheRoleButton
   *
   * @param string      $attributes
   * @param string      $tag
   * @param string|null $role
   * @param string|null $type
   *
   * @return void
   */
  #[DataProvider('roles')]
  public function testOnlyAClickableElementWithoutRoleOfItsOwnHasTheRoleButton(string $attributes, string $tag, ?string $role, ?string $type): void
  {
    $button = $this->element('<twig:Austral:Button entitled="Pages" '.$attributes.' />', $tag.'[contains(concat(" ", @class, " "), " button ")]');

    self::assertSame($role, $button->hasAttribute('role') ? $button->getAttribute('role') : null);
    self::assertSame($type, $button->hasAttribute('type') ? $button->getAttribute('type') : null);
  }

  /**
   * link
   * Renders the template and returns its only link.
   *
   * @param string $template
   *
   * @return \DOMElement
   */
  private function link(string $template): \DOMElement
  {
    return $this->element($template, 'a');
  }

  /**
   * element
   * Renders the template and returns its only element matching the XPath step.
   *
   * @param string $template
   * @param string $step
   *
   * @return \DOMElement
   */
  private function element(string $template, string $step): \DOMElement
  {
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate($template)->render();

    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);
    $elements = new \DOMXPath($document)->query('//'.$step);
    self::assertNotFalse($elements);
    self::assertCount(1, $elements, $html);
    $element = $elements->item(0);
    self::assertInstanceOf(\DOMElement::class, $element);

    return $element;
  }
}
