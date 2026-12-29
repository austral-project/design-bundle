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
 * Austral Email Brand Provider Interface.
 *
 * Gives the brand of the emails for the current request, e.g. the logo of the current domain (domain-bundle). Tag
 * austral_design.email_brand_provider (automatic for the classes of the application), the highest priority first: the
 * first brand that is not null is used.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
interface EmailBrandProviderInterface
{
  /**
   * Tag of the providers.
   */
  public const string TAG = 'austral_design.email_brand_provider';

  /**
   * emailBrand
   *
   * @return EmailBrand|null null: the next provider, then the configuration
   */
  public function emailBrand(): ?EmailBrand;
}
