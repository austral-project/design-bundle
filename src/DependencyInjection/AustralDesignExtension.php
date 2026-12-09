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

namespace Austral\DesignBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

/**
 * Loads the Twig components of the design system and their parameters:
 * - austral_design.component_default_value: default sizes, themes and colors of the components;
 * - austral_design.picto: folders where the Austral:Picto component looks for the SVG files, the accepted formats
 *   and the picto used without name, built from the configuration austral_design.picto: the folders of the project
 *   first, then always assets/svg of the bundle (a picto is named by its path in a folder: austral-picto/check).
 * The application overrides austral_design.component_default_value as a parameter.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class AustralDesignExtension extends Extension
{
  /**
   * {@inheritDoc}
   */
  public function load(array $configs, ContainerBuilder $container): void
  {
    $config = $this->processConfiguration(new Configuration(), $configs);

    $loader = new YamlFileLoader($container, new FileLocator(\dirname(__DIR__, 2).'/config'));
    $loader->load('services.yaml');

    // The folders of the project first: the first file found wins. The pictos of the bundle are always searched last.
    $container->setParameter('austral_design.picto', [
      'path' => [...$config['picto']['paths'], \dirname(__DIR__, 2).'/assets/svg'],
      'formats' => ['svg'],
      'default' => $config['picto']['default'],
    ]);
  }

  /**
   * @return string
   */
  public function getNamespace(): string
  {
    return 'https://austral.dev/schema/dic/austral_design';
  }
}
