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
 * Austral Email Brand.
 *
 * What the layouts of the emails show of the site: its name, its logo (absolute URLs) and its homepage. An empty value of a
 * provider is completed by the configuration (EmailBrands).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class EmailBrand
{
  /**
   * EmailBrand constructor
   *
   * @param string|null $name    Name of the site
   * @param string|null $logo    Absolute URL of the logo: PNG, JPEG or GIF (the SVG are not shown by most mail clients)
   * @param string|null $logoAlt Alternative text of the logo, the name of the site by default
   * @param string|null $url     Absolute URL of the homepage: the link of the logo, no link when null
   */
  public function __construct(
    public ?string $name = null,
    public ?string $logo = null,
    public ?string $logoAlt = null,
    public ?string $url = null,
  ) {
  }
}
