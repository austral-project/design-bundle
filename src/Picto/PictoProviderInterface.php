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

namespace Austral\DesignBundle\Picto;

/**
 * Austral Picto Provider Interface.
 *
 * A library of pictos that are not files of the folders of austral_design.picto (pictos of a database, of a package
 * with its own names...). Austral:Picto reads its files first, then asks the providers in the order of their tag
 * austral.design.picto_provider (priority), then renders the default picto. Declare the provider as an explicit
 * service with this tag:
 *
 *   App\Picto\MyPictoProvider:
 *     tags:
 *       - { name: austral.design.picto_provider }
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
interface PictoProviderInterface
{
  /**
   * Tag of the providers, read by Austral:Picto (tagged iterator).
   */
  public const string TAG = 'austral.design.picto_provider';

  /**
   * find
   * The markup of the picto named $name (<library>/<name>), inserted as it is in Austral:Picto: an <svg> sanitized by
   * the provider (or an <img> for a picture), null when the provider does not have it.
   *
   * @param string $name
   *
   * @return string|null
   */
  public function find(string $name): ?string;
}
