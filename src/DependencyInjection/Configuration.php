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
 *       sources: ['/graphic-items/libraries/simple-icons.json']   # JSON of other libraries, read by the Picto field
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
              ->info('Picto rendered when the component has no name, or a name that no folder and no provider has')
              ->cannotBeEmpty()
              ->defaultValue('austral-picto/circle-help')
            ->end()
            ->arrayNode('sources')
              ->info('URLs of JSON files of pictos (format of assets/svg/svg.json) loaded by the selector of the field Austral:Form:Fields:Picto, after austral-picto')
              ->scalarPrototype()->cannotBeEmpty()->end()
            ->end()
          ->end()
        ->end()
      ->end();

    return $treeBuilder;
  }
}
