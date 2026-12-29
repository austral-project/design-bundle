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

use Twig\Environment;

/**
 * Austral Email Layouts.
 *
 * The layouts of the emails, those of the bundle (framed, centered, letter) and of the application
 * (austral_design.email.layouts), and the rendering of a content in one of them. The template of a layout receives:
 * content (HTML, given to the filter austral_email_styles), subject, brand (EmailBrand), locale.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class EmailLayouts
{
  /**
   * @var array<string, EmailLayout>
   */
  private readonly array $layouts;

  /**
   * EmailLayouts constructor
   *
   * @param Environment                                                                                                 $twig
   * @param array<string, array{template: string, label?: string|null, description?: string|null, image?: string|null}> $layouts
   * @param string                                                                                                      $default
   */
  public function __construct(
    private readonly Environment $twig,
    array $layouts,
    private readonly string $default,
  ) {
    $list = [];
    foreach ($layouts as $name => $layout)
    {
      $list[$name] = new EmailLayout($name, $layout['template'], $layout['label'] ?? $name, $layout['description'] ?? null, $layout['image'] ?? null);
    }
    $this->layouts = $list;
  }

  /**
   * all
   *
   * @return array<string, EmailLayout> by name
   */
  public function all(): array
  {
    return $this->layouts;
  }

  /**
   * has
   *
   * @param string|null $name
   *
   * @return bool
   */
  public function has(?string $name): bool
  {
    return null !== $name && isset($this->layouts[$name]);
  }

  /**
   * getDefault
   *
   * @return string name of the default layout
   */
  public function getDefault(): string
  {
    return $this->default;
  }

  /**
   * render
   *
   * @param string|null $name    an unknown layout (removed from the configuration) gives the default one: an email is never lost
   * @param string      $content HTML of the content, its variables already replaced
   * @param string      $subject
   * @param EmailBrand  $brand
   * @param string|null $locale
   *
   * @return string the whole HTML document
   */
  public function render(?string $name, string $content, string $subject, EmailBrand $brand, ?string $locale = null): string
  {
    $layout = $this->layouts[$this->has($name) ? $name : $this->default];

    return $this->twig->render($layout->template, [
      'content' => $content,
      'subject' => $subject,
      'brand' => $brand,
      'locale' => $locale,
    ]);
  }
}
