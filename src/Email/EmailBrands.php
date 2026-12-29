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

use Symfony\Component\Asset\Packages;
use Symfony\Component\HttpFoundation\UrlHelper;

/**
 * Austral Email Brands.
 *
 * The brand of the emails: the one of the first provider (EmailBrandProviderInterface), completed by the configuration
 * austral_design.email.brand (name and logo of Austral by default). Read at each email, without state.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class EmailBrands
{
  /**
   * EmailBrands constructor
   *
   * @param iterable<EmailBrandProviderInterface> $providers
   * @param Packages                              $packages
   * @param UrlHelper                             $urlHelper absolute URL of the logo: host of the request, else framework.router.default_uri
   * @param string                                $name
   * @param string                                $logo      path of an asset, or absolute URL
   */
  public function __construct(
    private readonly iterable $providers,
    private readonly Packages $packages,
    private readonly UrlHelper $urlHelper,
    private readonly string $name,
    private readonly string $logo,
  ) {
  }

  /**
   * current
   * The logo of the configuration keeps the name of the configuration as alternative text: it is not the logo of the
   * site of the provider.
   *
   * @return EmailBrand
   */
  public function current(): EmailBrand
  {
    $brand = $this->provided();
    $name = $brand?->name ?: $this->name;
    $isProvided = '' !== (string) $brand?->logo;

    return new EmailBrand(
      $name,
      $isProvided ? $brand?->logo : $this->urlHelper->getAbsoluteUrl($this->packages->getUrl($this->logo)),
      $isProvided ? ($brand?->logoAlt ?: $name) : $this->name,
      $brand?->url,
    );
  }

  /**
   * provided
   *
   * @return EmailBrand|null
   */
  private function provided(): ?EmailBrand
  {
    foreach ($this->providers as $provider)
    {
      if (null !== $brand = $provider->emailBrand())
      {
        return $brand;
      }
    }

    return null;
  }
}
