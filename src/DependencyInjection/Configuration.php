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

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * Austral Design Configuration.
 *
 *   austral_design:
 *     picto:
 *       paths:   ['%kernel.project_dir%/assets/svg']   # folders of the project, before the pictos of the bundle
 *       default: austral-picto/circle-help
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class Configuration implements ConfigurationInterface
{
  /**
   * {@inheritDoc}
   */
  public function getConfigTreeBuilder(): TreeBuilder
  {
    $treeBuilder = new TreeBuilder('austral_design');
    $treeBuilder->getRootNode()
      ->addDefaultsIfNotSet()
      ->children()
        ->arrayNode('picto')
          ->info('Pictos of the component Austral:Picto: SVG files named by their path without extension (austral-picto/check)')
          ->addDefaultsIfNotSet()
          ->children()
            ->arrayNode('paths')
              ->info('Folders of the project, searched before assets/svg of the bundle: a picto of the project replaces the picto of the bundle with the same name')
              ->scalarPrototype()->cannotBeEmpty()->end()
            ->end()
            ->scalarNode('default')
              ->info('Picto rendered when the component has no name')
              ->cannotBeEmpty()
              ->defaultValue('austral-picto/circle-help')
            ->end()
          ->end()
        ->end()
      ->end();

    return $treeBuilder;
  }
}
