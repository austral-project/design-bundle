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

namespace Austral\DesignBundle\Tests\Fixtures;

use Austral\DesignBundle\AustralDesignBundle;
use Austral\ToolsBundle\AustralToolsBundle;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\UX\TwigComponent\TwigComponentBundle;

/**
 * Application of the rendering tests: Twig, the Twig components and the design system, to render the templates of
 * the bundle (themes, components) as an application does.
 */
final class DesignKernel extends Kernel
{
  use MicroKernelTrait;

  public function registerBundles(): iterable
  {
    yield new FrameworkBundle();
    yield new TwigBundle();
    yield new TwigComponentBundle();
    yield new AustralToolsBundle();
    yield new AustralDesignBundle();
  }

  public function getProjectDir(): string
  {
    return \dirname(__DIR__, 2);
  }

  public function getCacheDir(): string
  {
    return sys_get_temp_dir().'/austral-design-tests/cache';
  }

  public function getLogDir(): string
  {
    return sys_get_temp_dir().'/austral-design-tests/logs';
  }

  protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
  {
    $loader->load(static function (ContainerBuilder $container): void {
      $container->loadFromExtension('framework', [
        'secret' => 'test',
        'test' => true,
        'http_method_override' => false,
        'handle_all_throwables' => true,
        'php_errors' => ['log' => true],
        'translator' => ['fallbacks' => ['en']],
        'default_locale' => 'en',
        'router' => ['utf8' => true],
      ]);
      $container->loadFromExtension('twig', ['strict_variables' => true]);
      $container->loadFromExtension('twig_component', ['anonymous_template_directory' => 'components/']);
      // No log on the output of the tests (the default logger writes the debug messages of the Twig components)
      $container->register('logger', NullLogger::class);
    });
  }
}
