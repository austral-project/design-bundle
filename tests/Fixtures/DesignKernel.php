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
use Austral\DesignBundle\Picto\PictoProviderInterface;
use Austral\ToolsBundle\AustralToolsBundle;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\UX\TwigComponent\TwigComponentBundle;

/**
 * Application of the rendering tests: Twig, the Twig components and the design system, to render the templates of
 * the bundle (themes, components) as an application does. The channel of the pictos: a JSON of another library
 * (austral_design.picto.sources) and a provider of the pictos "brands/*" (ProviderFixture).
 *
 * The CSRF protection (and the session it needs) is enabled in the environment ENVIRONMENT_CSRF only.
 */
final class DesignKernel extends Kernel implements CompilerPassInterface
{
  use MicroKernelTrait;

  /**
   * Environment of the tests with the CSRF protection: bootKernel(['environment' => DesignKernel::ENVIRONMENT_CSRF]).
   *
   * @var string
   */
  public const string ENVIRONMENT_CSRF = 'test_csrf';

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
        // The forms, for the fields of the filter theme (FormView of filter-bundle)
        'form' => true,
        'csrf_protection' => false,
      ]);
      if (self::ENVIRONMENT_CSRF === $container->getParameter('kernel.environment'))
      {
        $container->loadFromExtension('framework', [
          'session' => ['storage_factory_id' => 'session.storage.factory.mock_file'],
          'csrf_protection' => true,
        ]);
      }
      $container->loadFromExtension('twig', ['strict_variables' => true]);
      $container->loadFromExtension('twig_component', ['anonymous_template_directory' => 'components/']);
      // No log on the output of the tests (the default logger writes the debug messages of the Twig components)
      $container->register('logger', NullLogger::class);
      // The channel of the pictos: a JSON of another library for the selector, a provider of the library "brands"
      $container->loadFromExtension('austral_design', ['picto' => ['sources' => ['/my-pictos.json']]]);
      $container->register(ProviderFixture::class, ProviderFixture::class)->addTag(PictoProviderInterface::TAG);
    });
  }

  /**
   * The tests of the themes build their forms with the form factory of the container: a private service, removed from
   * the container when no service uses it, it is made public for the tests.
   *
   * @param ContainerBuilder $container
   *
   * @return void
   */
  public function process(ContainerBuilder $container): void
  {
    if ($container->hasDefinition('form.factory'))
    {
      $container->getDefinition('form.factory')->setPublic(true);
    }
  }
}
