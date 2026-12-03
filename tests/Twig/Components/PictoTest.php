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

namespace Austral\DesignBundle\Tests\Twig\Components;

use Austral\DesignBundle\Twig\Components\Picto\Picto;
use PHPUnit\Framework\TestCase;

/**
 * Austral:Picto reads the SVG file named by its path in the folders of austral_design.picto: the first folder that
 * has it wins, so a picto of the project replaces the picto of the bundle with the same name.
 */
final class PictoTest extends TestCase
{
  private const string BUNDLE_PICTOS = __DIR__.'/../../../assets/svg';

  private string $projectPictos;

  private string $outsidePicto;

  protected function setUp(): void
  {
    $this->projectPictos = sys_get_temp_dir().'/austral-design-picto-'.bin2hex(random_bytes(4));
    mkdir($this->projectPictos.'/austral-picto', 0o777, true);
    mkdir($this->projectPictos.'/project', 0o777, true);
    file_put_contents($this->projectPictos.'/austral-picto/check.svg', '<svg id="project-check"/>');
    file_put_contents($this->projectPictos.'/project/logo.svg', '<svg id="project-logo"/>');
    $this->outsidePicto = 'outside-'.bin2hex(random_bytes(4));
  }

  protected function tearDown(): void
  {
    foreach (['austral-picto/check.svg', 'project/logo.svg'] as $file)
    {
      @unlink($this->projectPictos.'/'.$file);
    }
    @rmdir($this->projectPictos.'/austral-picto');
    @rmdir($this->projectPictos.'/project');
    @rmdir($this->projectPictos);
    @unlink(\dirname($this->projectPictos).'/'.$this->outsidePicto.'.svg');
  }

  public function testAPictoOfTheBundleIsReadByItsPath(): void
  {
    $picto = $this->picto([self::BUNDLE_PICTOS], 'austral-picto/trash');

    self::assertSame(file_get_contents(self::BUNDLE_PICTOS.'/austral-picto/trash.svg'), $picto->value);
  }

  public function testTheLoaderIsInItsOwnFolder(): void
  {
    $picto = $this->picto([self::BUNDLE_PICTOS], 'loader/spinner');

    self::assertSame(file_get_contents(self::BUNDLE_PICTOS.'/loader/spinner.svg'), $picto->value);
  }

  public function testAPictoOfTheProjectReplacesThePictoOfTheBundle(): void
  {
    $picto = $this->picto([$this->projectPictos, self::BUNDLE_PICTOS], 'austral-picto/check');

    self::assertSame('<svg id="project-check"/>', $picto->value);
  }

  public function testTheProjectAddsItsOwnPictos(): void
  {
    $picto = $this->picto([$this->projectPictos, self::BUNDLE_PICTOS], 'project/logo');

    self::assertSame('<svg id="project-logo"/>', $picto->value);
  }

  public function testThePictosOfTheBundleStayAvailableWithTheFoldersOfTheProject(): void
  {
    $picto = $this->picto([$this->projectPictos, self::BUNDLE_PICTOS], 'austral-picto/trash');

    self::assertSame(file_get_contents(self::BUNDLE_PICTOS.'/austral-picto/trash.svg'), $picto->value);
  }

  public function testThePictoWithoutNameIsTheDefaultOne(): void
  {
    $picto = $this->picto([self::BUNDLE_PICTOS], null);

    self::assertSame('austral-picto/circle-help', $picto->name);
    self::assertSame(file_get_contents(self::BUNDLE_PICTOS.'/austral-picto/circle-help.svg'), $picto->value);
  }

  public function testAnUnknownPictoRendersNothing(): void
  {
    self::assertNull($this->picto([self::BUNDLE_PICTOS], 'austral-picto/does-not-exist')->value);
  }

  public function testANameGoingUpDoesNotReadAFileOutsideTheFolders(): void
  {
    file_put_contents(\dirname($this->projectPictos).'/'.$this->outsidePicto.'.svg', '<svg id="outside"/>');

    self::assertNull($this->picto([$this->projectPictos], '../'.$this->outsidePicto)->value);
  }

  public function testANameWithANullByteReadsNothing(): void
  {
    self::assertNull($this->picto([$this->projectPictos, self::BUNDLE_PICTOS], "austral-picto/check\0")->value);
  }

  /**
   * picto
   * A component mounted with these folders and this name, as symfony/ux-twig-component mounts it.
   *
   * @param list<string> $paths
   * @param string|null  $name
   *
   * @return Picto
   */
  private function picto(array $paths, ?string $name): Picto
  {
    $picto = new Picto(['path' => $paths, 'formats' => ['svg'], 'default' => 'austral-picto/circle-help']);
    $data = $picto->preMount(['name' => $name]);
    $picto->name = $data['name'];
    $picto->postMount($data);

    return $picto;
  }
}
