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

namespace Austral\DesignBundle\Tests;

use Austral\DesignBundle\AustralDesignBundle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Bundle\BundleInterface;

/**
 * The bundle can be loaded, and its path is the root of the package (modern structure): Symfony looks there for
 * templates/ (Twig namespace @AustralDesign), translations/ and public/ (assets:install).
 */
final class BundleTest extends TestCase
{
  public function testBundleCanBeInstantiated(): void
  {
    self::assertInstanceOf(BundleInterface::class, new AustralDesignBundle());
  }

  public function testThePathIsTheRootOfThePackage(): void
  {
    self::assertSame(\dirname(__DIR__), new AustralDesignBundle()->getPath());
  }

  /**
   * @return iterable<string, array{string}>
   */
  public static function resourceFolders(): iterable
  {
    foreach (['assets', 'config', 'public', 'templates', 'translations'] as $folder)
    {
      yield $folder => [$folder];
    }
  }

  #[DataProvider('resourceFolders')]
  public function testTheResourcesAreAtTheRootOfThePackage(string $folder): void
  {
    self::assertDirectoryExists(new AustralDesignBundle()->getPath().'/'.$folder);
  }

  public function testNoResourceIsLeftInTheOldStructure(): void
  {
    self::assertDirectoryDoesNotExist(\dirname(__DIR__).'/src/Resources');
  }
}
