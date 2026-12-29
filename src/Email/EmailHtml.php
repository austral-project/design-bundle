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

namespace Austral\DesignBundle\Email;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;

/**
 * Austral Email Html.
 *
 * The content of an email for the mail clients, which ignore the style sheets: the styles are written on the elements.
 * The elements of an email are written with an attribute in the content, and drawn by the layout:
 *
 *   <a href="..." data-button="">Open</a>             a button (alone in its paragraph: a table, also shown by Outlook)
 *   <p data-code="">123456</p>                        a code to type
 *   <p data-notice="">...</p>, data-notice="warning"  a notice
 *   <p data-muted="">...</p>                          a secondary text
 *
 * Without state.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class EmailHtml
{
  /**
   * Attributes of the elements of an email, in the order they are read: attribute => key of the styles.
   */
  public const array ELEMENTS = [
    'data-button' => 'button',
    'data-code' => 'code',
    'data-notice' => 'notice',
    'data-muted' => 'muted',
  ];

  /**
   * Styles by tag and by element; "button-cell" is the cell around a button (its padding is for Outlook).
   */
  public const array STYLES = [
    'p' => 'margin:0 0 16px;',
    'h1' => 'margin:0 0 20px;font-size:24px;line-height:31px;font-weight:700;',
    'h2' => 'margin:8px 0 14px;font-size:20px;line-height:27px;font-weight:700;',
    'h3' => 'margin:8px 0 12px;font-size:17px;line-height:25px;font-weight:700;',
    'ul' => 'margin:0 0 16px;padding:0 0 0 22px;',
    'ol' => 'margin:0 0 16px;padding:0 0 0 22px;',
    'li' => 'margin:0 0 6px;',
    'a' => 'color:#1a1a1a;text-decoration:underline;',
    'hr' => 'margin:24px 0;border:0;border-top:1px solid #e3e5e9;',
    'img' => 'max-width:100%;height:auto;',
    'button' => 'display:inline-block;padding:15px 28px;text-align:center;border-radius:6px;background-color:#000000;color:#ffffff;font-weight:700;text-decoration:none;',
    'button-cell' => 'border-radius:6px;background-color:#000000;mso-padding-alt:15px 28px;',
    'button-table' => 'margin:12px 0 24px;border-collapse:separate;',
    'code' => 'margin:8px 0 20px;padding:22px 12px;border:1px solid #d5d8de;border-radius:8px;text-align:center;font-family:\'Courier New\',Courier,monospace;font-size:34px;line-height:42px;font-weight:700;letter-spacing:0.2em;',
    'notice' => 'margin:24px 0 16px;padding:14px 16px;border-radius:8px;background-color:#f6f7f9;font-size:14px;line-height:22px;',
    'notice-warning' => 'margin:24px 0 16px;padding:14px 16px;border-radius:8px;background-color:#fff6d6;color:#5c4300;font-size:14px;line-height:22px;',
    'muted' => 'margin:0 0 16px;font-size:14px;line-height:22px;color:#5b616b;word-break:break-word;',
  ];

  /**
   * Tags after which the text version goes to the next line.
   */
  private const array BLOCKS = ['P', 'DIV', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'UL', 'OL', 'TABLE', 'BLOCKQUOTE', 'HR', 'TR'];

  /**
   * withStyles
   * Writes the styles on the elements of a content. A style already on an element wins (it is written after).
   *
   * @param string                $html
   * @param array<string, string> $styles replaces the styles of the same keys (STYLES); an empty "button-cell": the
   *                                      buttons stay links in their paragraph
   *
   * @return string
   */
  public function withStyles(string $html, array $styles = []): string
  {
    $styles += self::STYLES;
    $body = $this->body($html);
    if (null === $body)
    {
      return $html;
    }
    foreach (iterator_to_array($body->querySelectorAll('*')) as $element)
    {
      $this->style($element, $styles[$this->key($element)] ?? '');
    }
    foreach (iterator_to_array($body->querySelectorAll('a[data-button]')) as $button)
    {
      $this->drawButton($button, $styles);
    }
    foreach (array_keys(self::ELEMENTS) as $attribute)
    {
      foreach (iterator_to_array($body->querySelectorAll("[{$attribute}]")) as $element)
      {
        $element->removeAttribute($attribute);
      }
    }

    return $body->innerHTML;
  }

  /**
   * toText
   * The text version of a content: a line by block, the address of a link after its text.
   *
   * @param string $html
   *
   * @return string
   */
  public function toText(string $html): string
  {
    $body = $this->body($html);
    $text = null !== $body ? $this->textOf($body) : '';
    $lines = array_map(trim(...), explode("\n", $text));

    return trim((string) preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines)));
  }

  /**
   * body
   *
   * @param string $html
   *
   * @return Element|null
   */
  private function body(string $html): ?Element
  {
    return HTMLDocument::createFromString('<!DOCTYPE html><html><head></head><body>'.$html.'</body></html>', \LIBXML_NOERROR, 'UTF-8')->body;
  }

  /**
   * key
   *
   * @param Element $element
   *
   * @return string key of its styles
   */
  private function key(Element $element): string
  {
    foreach (self::ELEMENTS as $attribute => $key)
    {
      if ($element->hasAttribute($attribute))
      {
        return 'notice' === $key && 'warning' === $element->getAttribute($attribute) ? 'notice-warning' : $key;
      }
    }

    return strtolower($element->tagName);
  }

  /**
   * style
   *
   * @param Element $element
   * @param string  $style
   *
   * @return void
   */
  private function style(Element $element, string $style): void
  {
    if ('' !== $style)
    {
      $element->setAttribute('style', $style.($element->getAttribute('style') ?? ''));
    }
  }

  /**
   * drawButton
   * A button alone in its paragraph takes the place of the paragraph, in a table (Outlook ignores the padding of a
   * link); a button in a text stays a link.
   *
   * @param Element               $button
   * @param array<string, string> $styles
   *
   * @return void
   */
  private function drawButton(Element $button, array $styles): void
  {
    $paragraph = $button->parentElement;
    $document = $button->ownerDocument;
    if ('' === $styles['button-cell'] || null === $document || null === $paragraph || 'P' !== $paragraph->tagName
      || $this->visible($paragraph->textContent) !== $this->visible($button->textContent)
      || null !== $paragraph->querySelector('img') || 1 !== $paragraph->querySelectorAll('a')->length)
    {
      return;
    }
    $table = $document->createElement('table');
    foreach (['role' => 'presentation', 'cellpadding' => '0', 'cellspacing' => '0', 'border' => '0'] as $name => $value)
    {
      $table->setAttribute($name, $value);
    }
    if (str_contains($styles['button-table'], 'margin:12px auto'))
    {
      $table->setAttribute('align', 'center');
    }
    $this->style($table, $styles['button-table']);
    $row = $table->appendChild($document->createElement('tbody'))->appendChild($document->createElement('tr'));
    $cell = $document->createElement('td');
    $this->style($cell, $styles['button-cell']);
    $row->appendChild($cell);
    $cell->appendChild($button);
    $paragraph->replaceWith($table);
  }

  /**
   * visible
   * A text without the characters of width zero that an editor writes around a link.
   *
   * @param string|null $text
   *
   * @return string
   */
  private function visible(?string $text): string
  {
    return trim(str_replace("\u{200B}", '', (string) $text));
  }

  /**
   * textOf
   *
   * @param Node $node
   *
   * @return string
   */
  private function textOf(Node $node): string
  {
    if ($node instanceof Text)
    {
      return (string) preg_replace('/\s+/u', ' ', str_replace("\u{200B}", '', $node->data));
    }
    if ($node instanceof Element && 'BR' === $node->tagName)
    {
      return "\n";
    }
    if ($node instanceof Element && \in_array($node->tagName, ['STYLE', 'SCRIPT'], true))
    {
      return '';
    }
    $text = '';
    foreach ($node->childNodes as $child)
    {
      $text .= $this->textOf($child);
    }
    if (!$node instanceof Element)
    {
      return $text;
    }
    $href = 'A' === $node->tagName ? (string) $node->getAttribute('href') : '';

    return match (true)
    {
      '' !== $href && $href !== trim($text) => rtrim($text).": {$href}",
      'LI' === $node->tagName => '- '.trim($text)."\n",
      \in_array($node->tagName, self::BLOCKS, true) => trim($text)."\n\n",
      default => $text,
    };
  }
}
