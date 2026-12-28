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
use Austral\DesignBundle\Twig\Components\LabeledStatus\LabeledStatus;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;
use Twig\Environment;

/**
 * Austral:LabeledStatus: a frame, its label (a link with href, named by hrefLabel) and the status next to it (block
 * content), its attributes on the frame.
 */
final class LabeledStatusTest extends KernelTestCase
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

  public function testTheLabelIsRequired(): void
  {
    $this->expectException(MissingOptionsException::class);
    new LabeledStatus()->preMount([]);
  }

  public function testAnEmptyLabelIsRefused(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new LabeledStatus()->preMount(['label' => '']);
  }

  public function testAnEmptyUrlIsNoLink(): void
  {
    $props = new LabeledStatus()->preMount(['label' => 'EN', 'href' => '', 'hrefLabel' => '']);

    self::assertNull($props['href']);
    self::assertNull($props['hrefLabel']);
  }

  public function testTheLabelAndItsStatus(): void
  {
    $xpath = $this->render('<twig:Austral:LabeledStatus label="{{ label }}" role="group" aria-label="English" data-language="en"><twig:Austral:Status status="success" value="Published"/></twig:Austral:LabeledStatus>', ['label' => 'EN <b>']);

    $frame = '//*[@data-language="en"]';
    self::assertSame('group', $this->attribute($xpath, $frame, 'role'), 'The attributes on the frame.');
    self::assertSame('English', $this->attribute($xpath, $frame, 'aria-label'));
    self::assertSame('EN <b>', $xpath->evaluate('string('.$frame.'//*[contains(@class, "labeled-status-label")])'), 'The label, escaped.');
    self::assertSame('Published', trim($xpath->evaluate('string('.$frame.'//*[contains(@class, "status-success")])')), 'The status, its content.');
    self::assertSame(0, $xpath->query('//a')->length, 'No link without URL.');
  }

  public function testTheLabelIsALink(): void
  {
    $xpath = $this->render('<twig:Austral:LabeledStatus label="EN" href="/pages/1/edit/en" hrefLabel="English: Published, edit"><twig:Austral:Status value="Published"/></twig:Austral:LabeledStatus>');

    $link = '//a[@href="/pages/1/edit/en"]';
    self::assertSame('EN', $xpath->evaluate('string('.$link.')'), 'The link holds the label only.');
    self::assertSame('English: Published, edit', $this->attribute($xpath, $link, 'aria-label'));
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
}
