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
 *     email:
 *       default_layout: framed
 *       brand:   { name: 'My site', logo: images/email-logo.png }
 *       layouts:
 *         newsletter: { template: 'email/layout/newsletter.html.twig', label: 'Newsletter', image: images/newsletter.svg }
 *         letter:     { enabled: false }                              # a layout of the bundle not offered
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
        ->arrayNode('email')
          ->info('Emails: their layouts and their brand')
          ->addDefaultsIfNotSet()
          ->children()
            ->scalarNode('default_layout')->cannotBeEmpty()->defaultValue('framed')->info('Layout of the emails that choose none')->end()
            ->arrayNode('brand')
              ->info('Name and logo when no provider gives them (EmailBrandProviderInterface, e.g. the domain of domain-bundle)')
              ->addDefaultsIfNotSet()
              ->children()
                ->scalarNode('name')->cannotBeEmpty()->defaultValue('Austral')->end()
                ->scalarNode('logo')->cannotBeEmpty()->defaultValue('bundles/australdesign/images/email/logo.png')->info('Path of an asset or absolute URL: PNG, JPEG or GIF, the SVG are not shown by most mail clients')->end()
              ->end()
            ->end()
            ->arrayNode('layouts')
              ->info('Layouts of the application, by name; the name of a layout of the bundle (framed, centered, letter) replaces it')
              ->normalizeKeys(false)
              ->useAttributeAsKey('name')
              ->arrayPrototype()
                ->children()
                  ->booleanNode('enabled')->defaultTrue()->end()
                  ->scalarNode('template')->defaultNull()->info('Twig template, which extends @AustralDesign/email/base.html.twig')->end()
                  ->scalarNode('label')->defaultNull()->info('Translation key (domain austral) or text, the name by default')->end()
                  ->scalarNode('description')->defaultNull()->end()
                  ->scalarNode('image')->defaultNull()->info('Path of the asset of the thumbnail (a square)')->end()
                ->end()
                ->validate()
                  ->ifTrue(static fn (array $layout): bool => $layout['enabled'] && !$layout['template'])
                  ->thenInvalid('A layout of emails needs its "template".')
                ->end()
              ->end()
            ->end()
          ->end()
        ->end()
      ->end();

    return $treeBuilder;
  }
}
