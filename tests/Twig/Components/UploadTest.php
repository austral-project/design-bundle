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

use Austral\DesignBundle\Twig\Components\Form\Fields\Upload;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The preview of Austral:Form:Fields:Upload, from the path "view" of the file: none without it, the picture itself,
 * the icon of the extension for a file that is not a picture.
 */
final class UploadTest extends TestCase
{
  /**
   * @return iterable<string, array{array<string, mixed>|null, string|null}>
   */
  public static function files(): iterable
  {
    yield 'no file' => [null, null];
    yield 'no file, the keys of the option "file" of an UploadField' => [['reel_filename' => null, 'path' => ['view' => null, 'original' => null, 'download' => null, 'absolute' => null], 'infos' => ['extension' => null, 'mime_type' => null]], null];
    yield 'no path view' => [['path' => ['view' => null, 'download' => '/download/doc.pdf'], 'infos' => ['extension' => 'pdf', 'mime_type' => 'application/pdf']], null];
    yield 'a picture' => [['path' => ['view' => '/images/photo.jpg'], 'infos' => ['extension' => 'jpg', 'mime_type' => 'image/jpeg']], '/images/photo.jpg'];
    yield 'a picture by its extension' => [['path' => ['view' => '/images/photo.webp?v=2'], 'infos' => []], '/images/photo.webp?v=2'];
    yield 'not a picture' => [['path' => ['view' => '/files/doc.pdf'], 'infos' => ['extension' => 'pdf', 'mime_type' => 'application/pdf']], '/bundles/australdesign/mime-type-files/pdf.png'];
    yield 'not a picture, extension of the path' => [['path' => ['view' => '/files/archive.zip'], 'infos' => []], '/bundles/australdesign/mime-type-files/zip.png'];
    yield 'unknown extension' => [['path' => ['view' => '/files/data.xyz'], 'infos' => ['mime_type' => 'application/octet-stream']], '/bundles/australdesign/mime-type-files/default.png'];
  }

  /**
   * @param array<string, mixed>|null $file
   * @param string|null               $previewPath
   */
  #[DataProvider('files')]
  public function testThePreview(?array $file, ?string $previewPath): void
  {
    $upload = new Upload();
    $upload->id = 'document';
    $upload->field = ['widget' => ['file' => $file]];
    $data = $upload->postMount([]);

    self::assertSame($previewPath, $upload->previewPath);
    self::assertSame($previewPath, $upload->uploadOptions['file-path'], 'The preview of upload.js too.');
    self::assertArrayNotHasKey('file-path', $data);
  }

  public function testNoFileIsNotInEdition(): void
  {
    $upload = new Upload();
    $upload->id = 'document';
    $upload->field = ['widget' => ['file' => ['reel_filename' => null, 'path' => ['view' => null, 'original' => null, 'download' => null, 'absolute' => null], 'infos' => []]]];
    $upload->postMount([]);

    self::assertNull($upload->file, 'No file: the field is not in edition (class edit, button of edition), the drop and the click add one.');

    $upload = new Upload();
    $upload->id = 'document';
    $upload->field = ['widget' => ['file' => ['reel_filename' => 'doc.pdf', 'path' => ['view' => null, 'download' => '/download/doc.pdf'], 'infos' => []]]];
    $upload->postMount([]);
    self::assertSame('doc.pdf', $upload->file['reel_filename'] ?? null);
  }

  public function testTheInputOfDeletion(): void
  {
    // deletable: the form has its input of deletion <id>DeleteFile (entity-file-bundle), set to 1 by the delete button
    $upload = new Upload();
    $upload->id = 'form_logo';
    $upload->field = ['widget' => ['file' => null]];
    $upload->postMount([]);
    self::assertNull($upload->uploadOptions['delete-field-element'], 'Not deletable by default.');

    $upload = new Upload();
    $upload->id = 'form_logo';
    $upload->deletable = true;
    $upload->field = ['widget' => ['file' => null]];
    $upload->postMount([]);
    self::assertSame('#form_logoDeleteFile', $upload->uploadOptions['delete-field-element']);
    self::assertFalse(new Upload()->preMount([])['deletable']);
  }
}
