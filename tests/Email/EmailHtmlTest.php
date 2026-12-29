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

namespace Austral\DesignBundle\Tests\Email;

use Austral\DesignBundle\Email\EmailHtml;
use PHPUnit\Framework\TestCase;

final class EmailHtmlTest extends TestCase
{
  /**
   * testTheStylesAreOnTheElements
   *
   * @return void
   */
  public function testTheStylesAreOnTheElements(): void
  {
    $html = new EmailHtml()->withStyles('<p>Café</p><p style="color:red">B</p><p data-code="">482915</p>', ['p' => 'margin:1px;']);

    self::assertStringContainsString('<p style="margin:1px;">Café</p>', $html);
    self::assertStringContainsString('<p style="margin:1px;color:red">B</p>', $html, 'The style of the content wins.');
    self::assertStringContainsString('monospace', $html);
    self::assertStringNotContainsString('data-code', $html);
  }

  /**
   * testAButtonAloneInItsParagraphIsInATable
   *
   * @return void
   */
  public function testAButtonAloneInItsParagraphIsInATable(): void
  {
    $button = '<a href="https://www.austral.test/?a=1&amp;b=2" data-button="">Open</a>';
    $emailHtml = new EmailHtml();

    // The editor writes characters of width zero and a line break around a link
    $alone = $emailHtml->withStyles("<p>\u{200B}{$button}\u{200B}<br></p>");
    self::assertStringContainsString('<table role="presentation"', $alone);
    self::assertStringContainsString('mso-padding-alt', $alone);
    self::assertStringContainsString('href="https://www.austral.test/?a=1&amp;b=2"', $alone);
    self::assertStringNotContainsString('<p', $alone);

    self::assertStringNotContainsString('<table', $emailHtml->withStyles("<p>Text {$button}</p>"));
    self::assertStringNotContainsString('<table', $emailHtml->withStyles("<p>{$button}</p>", ['button-cell' => '']));
  }

  /**
   * testTheTextVersionKeepsTheLinks
   *
   * @return void
   */
  public function testTheTextVersionKeepsTheLinks(): void
  {
    $text = new EmailHtml()->toText('<p>Hello   Jane,</p><p><a href="https://www.austral.test/a?b=1&amp;c=2">Open</a></p><ul><li>One</li><li>Two</li></ul><p>Address:<br>https://www.austral.test</p>');

    self::assertSame("Hello Jane,\n\nOpen: https://www.austral.test/a?b=1&c=2\n\n- One\n- Two\n\nAddress:\nhttps://www.austral.test", $text);
  }
}
