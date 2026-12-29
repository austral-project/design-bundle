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

namespace Austral\DesignBundle\Tests\Email;

use Austral\DesignBundle\DependencyInjection\AustralDesignExtension;
use Austral\DesignBundle\Email\EmailBrand;
use Austral\DesignBundle\Email\EmailBrandProviderInterface;
use Austral\DesignBundle\Email\EmailBrands;
use Austral\DesignBundle\Email\EmailHtml;
use Austral\DesignBundle\Email\EmailLayouts;
use Austral\DesignBundle\Twig\EmailExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Component\Asset\Package;
use Symfony\Component\Asset\Packages;
use Symfony\Component\Asset\VersionStrategy\EmptyVersionStrategy;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\UrlHelper;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class EmailLayoutsTest extends TestCase
{
  /**
   * names
   *
   * @return iterable<string, array{string}>
   */
  public static function names(): iterable
  {
    foreach (array_keys(AustralDesignExtension::EMAIL_LAYOUTS) as $name)
    {
      yield $name => [$name];
    }
  }

  /**
   * testALayoutShowsTheBrandAndTheContent
   *
   * @param string $name
   *
   * @return void
   */
  #[DataProvider('names')]
  public function testALayoutShowsTheBrandAndTheContent(string $name): void
  {
    $brand = new EmailBrand('Site & co', 'https://www.austral.test/logo.png', null, 'https://www.austral.test');
    $html = $this->layouts()->render($name, '<p>Hello <b>Jane</b></p>', 'A <subject>', $brand, 'fr');

    self::assertStringStartsWith('<!DOCTYPE html>', trim($html));
    self::assertStringContainsString('lang="fr"', $html);
    self::assertStringContainsString('Hello <b>Jane</b>', $html);
    self::assertStringContainsString('src="https://www.austral.test/logo.png" alt="Site &amp; co"', $html);
    self::assertStringContainsString('A &lt;subject&gt;', $html);
    self::assertStringNotContainsString('<subject>', $html);
  }

  /**
   * testAnUnknownLayoutGivesTheDefaultOne
   *
   * @return void
   */
  public function testAnUnknownLayoutGivesTheDefaultOne(): void
  {
    $layouts = $this->layouts();
    $brand = new EmailBrand('Site');

    self::assertFalse($layouts->has('removed'));
    self::assertSame($layouts->render('framed', '<p>A</p>', 'S', $brand), $layouts->render('removed', '<p>A</p>', 'S', $brand));
  }

  /**
   * testTheBrandOfAProviderIsCompletedByTheConfiguration
   *
   * @return void
   */
  public function testTheBrandOfAProviderIsCompletedByTheConfiguration(): void
  {
    $default = $this->brands(null)->current();
    self::assertSame('Austral', $default->name);
    self::assertSame('https://www.austral.test/logo.png', $default->logo);

    $named = $this->brands(new EmailBrand('My site'))->current();
    self::assertSame('My site', $named->name);
    self::assertSame('https://www.austral.test/logo.png', $named->logo);
    self::assertSame('Austral', $named->logoAlt, 'The logo is not the one of the site.');

    $complete = $this->brands(new EmailBrand('My site', 'https://cdn.austral.test/a.png'))->current();
    self::assertSame('https://cdn.austral.test/a.png', $complete->logo);
    self::assertSame('My site', $complete->logoAlt);
  }

  /**
   * testTheApplicationAddsAndRemovesLayouts
   *
   * @return void
   */
  public function testTheApplicationAddsAndRemovesLayouts(): void
  {
    $container = new ContainerBuilder();
    new AustralDesignExtension()->load([['email' => ['default_layout' => 'news', 'layouts' => ['news' => ['template' => 'email/news.html.twig'], 'letter' => ['enabled' => false]]]]], $container);

    $layouts = $container->getParameter('austral_design.email.layouts');
    self::assertIsArray($layouts);
    self::assertSame(['news', 'framed', 'centered'], array_keys($layouts));
  }

  /**
   * testALayoutNeedsATemplate
   *
   * @return void
   */
  public function testALayoutNeedsATemplate(): void
  {
    $this->expectException(InvalidConfigurationException::class);

    new AustralDesignExtension()->load([['email' => ['layouts' => ['news' => ['label' => 'News']]]]], new ContainerBuilder());
  }

  /**
   * testTheDefaultLayoutMustExist
   *
   * @return void
   */
  public function testTheDefaultLayoutMustExist(): void
  {
    $this->expectException(\InvalidArgumentException::class);

    new AustralDesignExtension()->load([['email' => ['default_layout' => 'unknown']]], new ContainerBuilder());
  }

  /**
   * layouts
   *
   * @return EmailLayouts
   */
  private function layouts(): EmailLayouts
  {
    $loader = new FilesystemLoader();
    $loader->addPath(\dirname(__DIR__, 2).'/templates', 'AustralDesign');
    $twig = new Environment($loader, ['strict_variables' => true]);
    $twig->addExtension(new TranslationExtension());
    $twig->addExtension(new EmailExtension(new EmailHtml()));

    return new EmailLayouts($twig, AustralDesignExtension::EMAIL_LAYOUTS, 'framed');
  }

  /**
   * brands
   *
   * @param EmailBrand|null $brand of the provider
   *
   * @return EmailBrands
   */
  private function brands(?EmailBrand $brand): EmailBrands
  {
    $provider = $this->createStub(EmailBrandProviderInterface::class);
    $provider->method('emailBrand')->willReturn($brand);
    $requests = new RequestStack();
    $requests->push(Request::create('https://www.austral.test/admin'));

    return new EmailBrands([$provider], new Packages(new Package(new EmptyVersionStrategy())), new UrlHelper($requests), 'Austral', '/logo.png');
  }
}
