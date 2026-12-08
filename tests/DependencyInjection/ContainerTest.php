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

namespace Austral\DesignBundle\Tests\DependencyInjection;

use Austral\DesignBundle\DependencyInjection\AustralDesignExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\Translation\IdentityTranslator;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * The Twig components are declared explicitly (the bundle has no autoconfiguration): only their tag twig.component
 * gives their configuration (key, template, expose_public_props), never the #[AsTwigComponent] attribute, and every
 * service must be created.
 */
final class ContainerTest extends TestCase
{
  private const string COMPONENT_NAMESPACE = 'Austral\\DesignBundle\\Twig\\Components\\';

  private const string TEMPLATES = __DIR__.'/../../templates/';

  /**
   * The components of the bundle: class => [key, template].
   */
  private const array COMPONENTS = [
    self::COMPONENT_NAMESPACE.'Avatar\\Avatar' => ['Austral:Avatar', '@AustralDesign/components/avatar/avatar.html.twig'],
    self::COMPONENT_NAMESPACE.'Breadcrumb\\Breadcrumb' => ['Austral:Breadcrumb', '@AustralDesign/components/breadcrumb/breadcrumb.html.twig'],
    self::COMPONENT_NAMESPACE.'Button\\Button' => ['Austral:Button', '@AustralDesign/components/button/button.html.twig'],
    self::COMPONENT_NAMESPACE.'Button\\Buttons' => ['Austral:Buttons', '@AustralDesign/components/button/buttons.html.twig'],
    self::COMPONENT_NAMESPACE.'Details\\Details' => ['Austral:Details', '@AustralDesign/components/details/details.html.twig'],
    self::COMPONENT_NAMESPACE.'Filter\\FilterView' => ['Austral:Filter', '@AustralDesign/components/filter/filter.html.twig'],
    self::COMPONENT_NAMESPACE.'Form\\Fields\\ChoiceList' => ['Austral:Form:Fields:ChoiceList', '@AustralDesign/components/form/fields/choice-list.html.twig'],
    self::COMPONENT_NAMESPACE.'Form\\Fields\\Input' => ['Austral:Form:Fields:Input', '@AustralDesign/components/form/fields/input.html.twig'],
    self::COMPONENT_NAMESPACE.'Form\\Fields\\Select' => ['Austral:Form:Fields:Select', '@AustralDesign/components/form/fields/select.html.twig'],
    self::COMPONENT_NAMESPACE.'Form\\Fields\\Switcher' => ['Austral:Form:Fields:Switcher', '@AustralDesign/components/form/fields/switcher.html.twig'],
    self::COMPONENT_NAMESPACE.'Form\\Fields\\Textarea' => ['Austral:Form:Fields:Textarea', '@AustralDesign/components/form/fields/textarea.html.twig'],
    self::COMPONENT_NAMESPACE.'Form\\Fields\\Toggle' => ['Austral:Form:Fields:Toggle', '@AustralDesign/components/form/fields/toggle.html.twig'],
    self::COMPONENT_NAMESPACE.'Form\\Fields\\Upload' => ['Austral:Form:Fields:Upload', '@AustralDesign/components/form/fields/upload.html.twig'],
    self::COMPONENT_NAMESPACE.'Form\\Fieldset' => ['Austral:Form:Fieldset', '@AustralDesign/components/form/fieldset.html.twig'],
    self::COMPONENT_NAMESPACE.'Form\\Form' => ['Austral:Form', '@AustralDesign/components/form/form.html.twig'],
    self::COMPONENT_NAMESPACE.'Form\\Label' => ['Austral:Form:Label', '@AustralDesign/components/form/label.html.twig'],
    self::COMPONENT_NAMESPACE.'Form\\Row' => ['Austral:Form:Row', '@AustralDesign/components/form/row.html.twig'],
    self::COMPONENT_NAMESPACE.'Headband\\Headband' => ['Austral:Headband', '@AustralDesign/components/headband/headband.html.twig'],
    self::COMPONENT_NAMESPACE.'List\\ListView' => ['Austral:List', '@AustralDesign/components/list/list.html.twig'],
    self::COMPONENT_NAMESPACE.'Modal\\Modal' => ['Austral:Modal', '@AustralDesign/components/modal/modal.html.twig'],
    self::COMPONENT_NAMESPACE.'Navigation\\Navigation' => ['Austral:Navigation', '@AustralDesign/components/navigation/navigation.html.twig'],
    self::COMPONENT_NAMESPACE.'Pagination\\Pagination' => ['Austral:Pagination', '@AustralDesign/components/pagination/pagination.html.twig'],
    self::COMPONENT_NAMESPACE.'Picto\\Picto' => ['Austral:Picto', '@AustralDesign/components/picto/picto.html.twig'],
    self::COMPONENT_NAMESPACE.'Picture\\Picture' => ['Austral:Picture', '@AustralDesign/components/picture/picture.html.twig'],
    self::COMPONENT_NAMESPACE.'Spacer\\Spacer' => ['Austral:Spacer', '@AustralDesign/components/spacer/spacer.html.twig'],
    self::COMPONENT_NAMESPACE.'Text\\Text' => ['Austral:Text', '@AustralDesign/components/text/text.html.twig'],
    self::COMPONENT_NAMESPACE.'Status\\Status' => ['Austral:Status', '@AustralDesign/components/status/status.html.twig'],
    self::COMPONENT_NAMESPACE.'Tiles\\Tiles' => ['Austral:Tiles', '@AustralDesign/components/tiles/tiles.html.twig'],
    self::COMPONENT_NAMESPACE.'Title\\Title' => ['Austral:Title', '@AustralDesign/components/title/title.html.twig'],
  ];

  /**
   * @return iterable<string, array{class-string}>
   */
  public static function components(): iterable
  {
    foreach (self::componentClasses() as $class)
    {
      yield $class => [$class];
    }
  }

  /**
   * @param class-string $class
   */
  #[DataProvider('components')]
  public function testEveryComponentCanBeCreated(string $class): void
  {
    $container = self::loadExtension();
    foreach ($container->getDefinitions() as $id => $definition)
    {
      if (str_starts_with($id, 'Austral\\DesignBundle\\'))
      {
        $definition->setPublic(true);
      }
    }
    $container->compile();

    self::assertInstanceOf($class, $container->get($class));
  }

  /**
   * @return iterable<string, array{class-string, string, string}>
   */
  public static function declaredComponents(): iterable
  {
    foreach (self::COMPONENTS as $class => [$key, $template])
    {
      yield $key => [$class, $key, $template];
    }
  }

  public function testEveryComponentIsDeclared(): void
  {
    $expected = array_keys(self::COMPONENTS);
    sort($expected);

    self::assertSame($expected, self::componentClasses());
  }

  /**
   * @param class-string $class
   */
  #[DataProvider('declaredComponents')]
  public function testTheTagGivesTheConfigurationOfTheComponent(string $class, string $key, string $template): void
  {
    $tags = self::loadExtension()->getDefinition($class)->getTag('twig.component');
    self::assertCount(1, $tags);
    self::assertSame($key, $tags[0]['key'] ?? null);
    self::assertSame($template, $tags[0]['template'] ?? null);
    // without expose_public_props, a component declared by its tag does not pass its public properties to the template
    self::assertTrue($tags[0]['expose_public_props'] ?? false);
    self::assertSame('attributes', $tags[0]['attributes_var'] ?? 'attributes');
  }

  /**
   * @param class-string $class
   */
  #[DataProvider('components')]
  public function testNoComponentHasTheAttribute(string $class): void
  {
    self::assertSame(
      [],
      new \ReflectionClass($class)->getAttributes(AsTwigComponent::class),
      sprintf('%s is declared by its tag twig.component: remove its #[AsTwigComponent] attribute.', $class),
    );
  }

  /**
   * @param class-string $class
   */
  #[DataProvider('components')]
  public function testTheTemplateOfEveryComponentExists(string $class): void
  {
    $template = self::loadExtension()->getDefinition($class)->getTag('twig.component')[0]['template'] ?? '';
    self::assertIsString($template);
    self::assertStringStartsWith('@AustralDesign/', $template);

    self::assertFileExists(self::TEMPLATES.substr($template, \strlen('@AustralDesign/')));
  }

  public function testTheServicesArePrivate(): void
  {
    foreach (self::loadExtension()->getDefinitions() as $id => $definition)
    {
      if (str_starts_with($id, 'Austral\\DesignBundle\\'))
      {
        self::assertFalse($definition->isPublic(), sprintf('The service "%s" must be private.', $id));
      }
    }
  }

  public function testThePictosOfTheBundleAreFoundByDefault(): void
  {
    $picto = self::loadExtension()->getParameter('austral_design.picto');
    self::assertIsArray($picto);
    self::assertSame([\dirname(__DIR__, 2).'/assets/svg'], $picto['path'] ?? null);
    self::assertSame(['svg'], $picto['formats'] ?? null);
    self::assertSame('austral-picto/circle-help', $picto['default'] ?? null);
    self::assertFileExists($picto['path'][0].'/'.$picto['default'].'.svg');
  }

  public function testTheFoldersOfTheProjectAreSearchedBeforeThePictosOfTheBundle(): void
  {
    $picto = self::loadExtension([['picto' => ['paths' => ['/project/assets/svg', '/project/pictos'], 'default' => 'project/logo']]])
      ->getParameter('austral_design.picto');
    self::assertIsArray($picto);

    // the pictos of the bundle are always searched, last
    self::assertSame(['/project/assets/svg', '/project/pictos', \dirname(__DIR__, 2).'/assets/svg'], $picto['path'] ?? null);
    self::assertSame('project/logo', $picto['default'] ?? null);
  }

  /**
   * @return iterable<string, array{string, string}>
   */
  public static function pictosOfTheBundle(): iterable
  {
    $root = \dirname(__DIR__, 2);
    $files = [
      ...glob($root.'/templates/*/*.html.twig') ?: [],
      ...glob($root.'/templates/*/*/*.html.twig') ?: [],
      ...glob($root.'/templates/*/*/*/*.html.twig') ?: [],
      $root.'/src/Twig/Components/Pagination/Pagination.php',
    ];
    foreach ($files as $file)
    {
      $content = (string) file_get_contents($file);
      preg_match_all('#<twig:Austral:Picto\b[^>]*?\bname="([^"{]+)"#', $content, $names);
      preg_match_all("#'picto' => '([^']+)'#", $content, $values);
      // a file can use the same picto several times: one data set by picto
      foreach (array_unique([...$names[1], ...$values[1]]) as $name)
      {
        yield substr($file, \strlen($root) + 1).' '.$name => [substr($file, \strlen($root) + 1), $name];
      }
    }
  }

  #[DataProvider('pictosOfTheBundle')]
  public function testThePictosUsedByTheBundleExist(string $file, string $name): void
  {
    self::assertStringContainsString('/', $name, sprintf('%s: a picto is named with its folder (austral-picto/%s).', $file, $name));
    self::assertFileExists(\dirname(__DIR__, 2).'/assets/svg/'.$name.'.svg', sprintf('%s uses the picto "%s".', $file, $name));
  }

  public function testTheDefaultValuesOfTheComponentsAreDeclared(): void
  {
    $defaults = self::loadExtension()->getParameter('austral_design.component_default_value');
    self::assertIsArray($defaults);

    foreach (['image', 'button', 'spacer', 'text'] as $component)
    {
      self::assertArrayHasKey($component, $defaults);
    }
    self::assertSame(['solid', 'outline', 'soft', 'ghost', 'link'], $defaults['button']['options']['themes'] ?? null);
  }

  public function testTheXmlNamespace(): void
  {
    self::assertSame('https://austral.dev/schema/dic/austral_design', new AustralDesignExtension()->getNamespace());
  }

  /**
   * @return list<class-string>
   */
  private static function componentClasses(): array
  {
    $classes = [];
    foreach (array_keys(self::loadExtension()->getDefinitions()) as $id)
    {
      if (str_starts_with($id, self::COMPONENT_NAMESPACE) && class_exists($id))
      {
        $classes[] = $id;
      }
    }
    sort($classes);

    return $classes;
  }

  /**
   * The services that the components need from the application (the translator) are added as minimal definitions.
   *
   * @param list<array<string, mixed>> $configs
   */
  private static function loadExtension(array $configs = []): ContainerBuilder
  {
    $container = new ContainerBuilder();
    $container->setParameter('kernel.project_dir', sys_get_temp_dir());
    $container->setDefinition('translator', new Definition(IdentityTranslator::class));
    new AustralDesignExtension()->load($configs, $container);

    return $container;
  }
}
