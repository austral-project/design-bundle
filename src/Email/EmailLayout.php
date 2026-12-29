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

/**
 * Austral Email Layout.
 *
 * A layout of the emails (austral_design.email.layouts): what is around the content.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class EmailLayout
{
  /**
   * EmailLayout constructor
   *
   * @param string      $name
   * @param string      $template    Twig template
   * @param string      $label       Translation key (domain austral), or a text
   * @param string|null $description Translation key (domain austral), or a text
   * @param string|null $image       Path of the asset of its thumbnail (a square)
   */
  public function __construct(
    public string $name,
    public string $template,
    public string $label,
    public ?string $description = null,
    public ?string $image = null,
  ) {
  }
}
