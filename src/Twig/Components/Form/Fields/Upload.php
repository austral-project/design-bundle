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

namespace Austral\DesignBundle\Twig\Components\Form\Fields;

use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Upload field: zone of drop and preview of a file, built from form.vars.austral.widget of an UploadField
 * (form-bundle), the current file being filled by entity-file-bundle.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class Upload extends BaseField
{
  public const string TYPE_FILE = 'file';
  public const string TYPE_PICTURE = 'picture';

  /**
   * Part rendered: the field and its modal (default), the field alone or the modal alone (the form theme renders the
   * modal outside the container of the field, at the end of its row).
   */
  public const string PART_ALL = 'all';
  public const string PART_FIELD = 'field';
  public const string PART_MODAL = 'modal';

  /**
   * Icons by extension of the files that are not pictures (public/, path of the asset once installed).
   */
  public const string MIME_TYPE_ICONS = 'bundles/australdesign/mime-type-files';

  /**
   * Extensions of the pictures, when the MIME type of the file is not known.
   */
  public const array PICTURE_EXTENSIONS = ['avif', 'bmp', 'gif', 'jpeg', 'jpg', 'png', 'svg', 'webp'];

  /**
   * Extensions of the pictures that are not cropped (a vector picture has no natural size to crop).
   */
  public const array CROPPER_EXCLUDED_EXTENSIONS = ['svg'];

  /**
   * Options of the upload read by upload.js (data-upload-file-options).
   *
   * @var array<string, mixed>
   */
  public array $uploadOptions = [];

  /**
   * Current file of the object (reel_filename, path, infos), null when there is none.
   *
   * @var array<string, mixed>|null
   */
  public ?array $file = null;

  /**
   * Asset shown in the preview, from the path "view" of the file: the picture itself, the icon of its extension for a
   * file that is not a picture; null without path "view" (no preview).
   */
  public ?string $previewPath = null;

  /**
   * Croppers of the field (widget "cropper" of the UploadField), in their order: their tabs in the modal.
   *
   * @var list<array{key: string, name: string, picto: string|null, aspect_ratio: float|null}>
   */
  public array $croppers = [];

  /**
   * Picture cropped in the modal: the original of the current file, null when the field has no cropper or when the
   * file is not a picture that can be cropped.
   */
  public ?string $cropperImage = null;

  public string $uploadContainerId = '';

  public string $fieldname = '';

  /**
   * Type of the file (file, picture), null for a label by field name.
   */
  public ?string $typeFile = null;

  /**
   * Id of the modal opened by the edit button, managed by the admin; null renders the default modal of the field.
   */
  public ?string $editModalId = null;

  /**
   * The current file can be deleted: the form has its input of deletion, "<id>DeleteFile" (hidden field of
   * entity-file-bundle, set to 1 by the delete button of the modal).
   */
  public bool $deletable = false;

  /**
   * Part rendered: all (field and modal), field or modal (see PART_*).
   */
  public string $part = self::PART_ALL;

  /**
   * @param array<string, mixed> $data
   *
   * @return array<string, mixed>
   */
  #[PreMount]
  public function preMount(array $data): array
  {
    $data = parent::preMount($data);
    $resolver = new OptionsResolver();
    $resolver->setIgnoreUndefined(true);
    $resolver->setDefault('fieldname', '')
      ->addAllowedTypes('fieldname', ['string']);
    $resolver->setDefault('editModalId', null)
      ->addAllowedTypes('editModalId', ['null', 'string']);
    $resolver->setDefault('deletable', false)
      ->addAllowedTypes('deletable', ['bool']);
    $resolver->setDefault('part', self::PART_ALL)
      ->addAllowedValues('part', [self::PART_ALL, self::PART_FIELD, self::PART_MODAL]);

    return $resolver->resolve($data) + $data;
  }

  /**
   * @param array<string, mixed> $data
   *
   * @return array<string, mixed>
   */
  #[PostMount]
  public function postMount(array $data): array
  {
    $data = parent::postMount($data);
    $this->uploadContainerId = $this->id.'-upload-container';
    $widget = $this->field['widget'] ?? null;
    if (!is_array($widget))
    {
      return $data;
    }
    $this->file = $this->currentFile($widget['file'] ?? null);
    $this->typeFile = $widget['type_file'] ?? match ($this->fieldname)
    {
      'image' => self::TYPE_PICTURE,
      'file' => self::TYPE_FILE,
      default => null,
    };
    $this->previewPath = $this->previewPath();
    $this->croppers = $this->croppers($widget['cropper'] ?? []);
    $this->cropperImage = $this->cropperImage();
    $this->uploadOptions = [
      'max-size' => $widget['max_size'] ?? null,
      'mime-types' => $widget['mime_types'] ?? [],
      'image-sizes' => $widget['image_sizes'] ?? [],
      'type-file' => $this->typeFile,
      'input-file' => "#{$this->id}",
      'fieldname' => $this->fieldname,
      'cropper' => $widget['cropper'] ?? [],
      'cropper-image' => $this->cropperImage,
      'file-path' => $this->previewPath,
      'mime-type-icons' => '/'.self::MIME_TYPE_ICONS,
      'delete-field-element' => $this->deletable ? "#{$this->id}DeleteFile" : null,
    ];

    return $data;
  }

  /**
   * The current file, null when there is none: the option "file" of an UploadField always has its keys (null values)
   * when the object has no file; a file has a name or a path.
   *
   * @param mixed $file
   *
   * @return array<string, mixed>|null
   */
  private function currentFile(mixed $file): ?array
  {
    if (!\is_array($file))
    {
      return null;
    }
    $paths = \is_array($file['path'] ?? null) ? array_filter($file['path'], static fn (mixed $path): bool => \is_string($path) && '' !== $path) : [];
    $name = $file['reel_filename'] ?? null;

    return (\is_string($name) && '' !== $name) || $paths ? $file : null;
  }

  /**
   * The croppers of the field, in their order: those with a key (UploadField of form-bundle), the others ignored. The
   * name is a label or a key of translation (domain austral), the key by default.
   *
   * @param mixed $croppers
   *
   * @return list<array{key: string, name: string, picto: string|null, aspect_ratio: float|null}>
   */
  private function croppers(mixed $croppers): array
  {
    if (!\is_array($croppers))
    {
      return [];
    }
    $list = [];
    foreach ($croppers as $cropper)
    {
      if (!\is_array($cropper))
      {
        continue;
      }
      $key = $cropper['key'] ?? null;
      if (!\is_string($key) || '' === $key)
      {
        continue;
      }
      $name = $cropper['name'] ?? null;
      $picto = $cropper['picto'] ?? null;
      $aspectRatio = $cropper['aspect_ratio'] ?? null;
      $list[] = [
        'key' => $key,
        'name' => \is_string($name) && '' !== $name ? $name : $key,
        'picto' => \is_string($picto) && '' !== $picto ? $picto : null,
        'aspect_ratio' => is_numeric($aspectRatio) && (float) $aspectRatio > 0 ? (float) $aspectRatio : null,
      ];
    }

    return $list;
  }

  /**
   * Picture cropped in the modal: the path "original" of the current file (the path "view" is a thumbnail, and the
   * cropping is computed on the natural size of the picture shown), when the field has croppers and the file is a
   * picture that can be cropped; null otherwise.
   *
   * @return string|null
   */
  private function cropperImage(): ?string
  {
    $original = $this->file['path']['original'] ?? null;
    if (!$this->croppers || !\is_string($original) || '' === $original)
    {
      return null;
    }
    $extension = $this->file['infos']['extension'] ?? null;
    if (!\is_string($extension) || '' === $extension)
    {
      $extension = pathinfo((string) parse_url($original, \PHP_URL_PATH), \PATHINFO_EXTENSION);
    }
    $mimeType = $this->file['infos']['mime_type'] ?? null;
    if ('image/svg+xml' === $mimeType || \in_array(strtolower($extension), self::CROPPER_EXCLUDED_EXTENSIONS, true))
    {
      return null;
    }

    return $this->isPicture($extension) ? $original : null;
  }

  /**
   * Asset of the preview: null without path "view"; the path "view" for a picture; otherwise the icon of the extension
   * of the file (the one of its infos, else the one of the path).
   *
   * @return string|null
   */
  private function previewPath(): ?string
  {
    $view = $this->file['path']['view'] ?? null;
    if (!\is_string($view) || '' === $view)
    {
      return null;
    }
    $extension = $this->file['infos']['extension'] ?? null;
    if (!\is_string($extension) || '' === $extension)
    {
      $extension = pathinfo((string) parse_url($view, \PHP_URL_PATH), \PATHINFO_EXTENSION);
    }
    if ($this->isPicture($extension))
    {
      return $view;
    }

    return $this->mimeTypeIcon($extension);
  }

  /**
   * A picture: its MIME type image/*, else its extension.
   *
   * @param string|null $extension
   *
   * @return bool
   */
  private function isPicture(?string $extension): bool
  {
    $mimeType = $this->file['infos']['mime_type'] ?? null;
    if (\is_string($mimeType) && '' !== $mimeType)
    {
      return str_starts_with(strtolower($mimeType), 'image/');
    }

    return \in_array(strtolower((string) $extension), self::PICTURE_EXTENSIONS, true);
  }

  /**
   * Icon of an extension of file, the default one when the extension has none; null without file.
   *
   * @param string|null $extension
   *
   * @return string|null
   */
  private function mimeTypeIcon(?string $extension): ?string
  {
    if (null === $this->file)
    {
      return null;
    }
    $extension = strtolower((string) $extension);
    $icon = '' !== $extension && is_file(dirname(__DIR__, 5).'/public/mime-type-files/'.$extension.'.png') ? $extension : 'default';

    return '/'.self::MIME_TYPE_ICONS.'/'.$icon.'.png';
  }
}
