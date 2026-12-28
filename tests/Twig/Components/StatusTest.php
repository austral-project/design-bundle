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
use Austral\DesignBundle\Twig\Components\Status\Status;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Twig\Environment;

/**
 * Austral:Status: a badge (span) by default; a link with href, a button with htmlTag button (type button by default),
 * its attributes as given, a picto before its text (block picto).
 */
final class StatusTest extends KernelTestCase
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

  public function testTheTagFollowsTheLink(): void
  {
    self::assertSame('span', new Status()->preMount([])['htmlTag']);
    self::assertSame('a', new Status()->preMount(['href' => '/pages/1'])['htmlTag'], 'A link with href.');
    self::assertSame('a', new Status()->preMount(['href' => '/pages/1', 'htmlTag' => 'button'])['htmlTag']);
    self::assertSame('span', new Status()->preMount(['htmlTag' => 'a'])['htmlTag'], 'No link without URL.');
    self::assertNull(new Status()->preMount(['href' => ''])['href'], 'An empty URL is no URL.');
    self::assertSame('button', new Status()->preMount(['htmlTag' => 'button'])['htmlTag']);
  }

  public function testAnUnknownTagIsRefused(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new Status()->preMount(['htmlTag' => 'div']);
  }

  public function testTheBadge(): void
  {
    $xpath = $this->render('<twig:Austral:Status status="success" value="{{ value }}"/>', ['value' => 'On <b>']);

    self::assertSame('On <b>', $xpath->evaluate('string(//span[contains(@class, "status-success")])'), 'Its text, escaped.');
    self::assertSame(0, $xpath->query('//a | //button')->length);
  }

  public function testALink(): void
  {
    $xpath = $this->render('<twig:Austral:Status href="/pages/1/edit/en" status="warning" value="EN" aria-label="English: edit" hreflang="en"/>');

    $link = '//a[@href="/pages/1/edit/en"]';
    self::assertSame('EN', $xpath->evaluate('string('.$link.')'));
    self::assertSame('English: edit', $this->attribute($xpath, $link, 'aria-label'), 'The attributes as given.');
    self::assertSame('en', $this->attribute($xpath, $link, 'hreflang'));
    self::assertStringContainsString('status-warning', (string) $this->attribute($xpath, $link, 'class'));
  }

  public function testAButtonWithAPicto(): void
  {
    $xpath = $this->render('<twig:Austral:Status htmlTag="button" value="DE" data-confirm-url="/pages/1/translate/de"><twig:block name="picto"><twig:Austral:Picto name="austral-picto/plus" size="sm"/></twig:block></twig:Austral:Status>');

    $button = '//button[@data-confirm-url="/pages/1/translate/de"]';
    self::assertSame('button', $this->attribute($xpath, $button, 'type'), 'Never a submit by default.');
    self::assertSame('DE', $this->text($xpath, $button), 'The text, after the picto.');
    self::assertSame('true', $this->attribute($xpath, $button.'/span[contains(@class, "status-picto")]', 'aria-hidden'), 'The picto, hidden from the screen readers.');
    self::assertSame(1, $xpath->query($button.'/span[contains(@class, "status-picto")]//svg')->length);
  }

  /**
   * @param array<string, mixed> $context
   */
  private function render(string $template, array $context = []): \DOMXPath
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
