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

use Austral\DesignBundle\Email\EmailBrandProviderInterface;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

/**
 * Loads the Twig components of the design system and their parameters:
 * - austral_design.component_default_value: default sizes, themes and colors of the components;
 * - austral_design.picto: folders where the Austral:Picto component looks for the SVG files, the accepted formats
 *   and the picto used without name, built from the configuration austral_design.picto: the folders of the project
 *   first, then always assets/svg of the bundle (a picto is named by its path in a folder: austral-picto/check);
 * - austral_design.picto_sources: URLs of the JSON files of other libraries of pictos, loaded by the selector of the
 *   field Austral:Form:Fields:Picto (configuration austral_design.picto.sources, added by the bundles that provide
 *   pictos, e.g. graphic-items-bundle).
 * - austral_design.email.*: layouts of the emails (EmailLayouts), those of the bundle and of the application, and the
 *   brand of the emails without provider (EmailBrands).
 * The pictos that are not files are given by the services tagged austral.design.picto_provider
 * (PictoProviderInterface), asked by Austral:Picto after its files.
 * The application overrides austral_design.component_default_value as a parameter.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class AustralDesignExtension extends Extension
{
  /**
   * Layouts of the emails of the bundle.
   */
  public const array EMAIL_LAYOUTS = [
    'framed' => [
      'template' => '@AustralDesign/email/framed.html.twig',
      'label' => 'email.layouts.framed.label',
      'description' => 'email.layouts.framed.description',
      'image' => 'bundles/australdesign/images/email/framed.svg',
    ],
    'centered' => [
      'template' => '@AustralDesign/email/centered.html.twig',
      'label' => 'email.layouts.centered.label',
      'description' => 'email.layouts.centered.description',
      'image' => 'bundles/australdesign/images/email/centered.svg',
    ],
    'letter' => [
      'template' => '@AustralDesign/email/letter.html.twig',
      'label' => 'email.layouts.letter.label',
      'description' => 'email.layouts.letter.description',
      'image' => 'bundles/australdesign/images/email/letter.svg',
    ],
  ];

  /**
   * {@inheritDoc}
   *
   * @throws \InvalidArgumentException when the default layout of the emails is not one of the layouts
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
    $container->setParameter('austral_design.picto_sources', array_values(array_unique($config['picto']['sources'])));

    // The layouts of the application complete, or replace by their name, those of the bundle
    $layouts = array_filter($config['email']['layouts'] + self::EMAIL_LAYOUTS, static fn (array $layout): bool => $layout['enabled'] ?? true);
    if (!isset($layouts[$config['email']['default_layout']]))
    {
      throw new \InvalidArgumentException(\sprintf('The layout "%s" of "austral_design.email.default_layout" is not one of the layouts: "%s".', $config['email']['default_layout'], implode('", "', array_keys($layouts))));
    }
    $container->setParameter('austral_design.email.layouts', $layouts);
    $container->setParameter('austral_design.email.default_layout', $config['email']['default_layout']);
    $container->setParameter('austral_design.email.brand.name', $config['email']['brand']['name']);
    $container->setParameter('austral_design.email.brand.logo', $config['email']['brand']['logo']);
    $container->registerForAutoconfiguration(EmailBrandProviderInterface::class)->addTag(EmailBrandProviderInterface::TAG);
  }

  /**
   * @return string
   */
  public function getNamespace(): string
  {
    return 'https://austral.dev/schema/dic/austral_design';
  }
}
