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
   * Icons by extension of the files that are not pictures (public/, path of the asset once installed).
   */
  public const string MIME_TYPE_ICONS = 'bundles/australdesign/mime-type-files';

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
   * Asset shown in the preview: the picture, else the icon of the extension of the file.
   */
  public ?string $previewPath = null;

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
    $this->file = is_array($widget['file'] ?? null) ? $widget['file'] : null;
    $this->typeFile = $widget['type_file'] ?? match ($this->fieldname)
    {
      'image' => self::TYPE_PICTURE,
      'file' => self::TYPE_FILE,
      default => null,
    };
    $this->previewPath = $this->file['path']['view'] ?? $this->mimeTypeIcon($this->file['infos']['extension'] ?? null);
    $this->uploadOptions = [
      'max-size' => $widget['max_size'] ?? null,
      'mime-types' => $widget['mime_types'] ?? [],
      'image-sizes' => $widget['image_sizes'] ?? [],
      'type-file' => $this->typeFile,
      'input-file' => "#{$this->id}",
      'fieldname' => $this->fieldname,
      'cropper' => $widget['cropper'] ?? [],
      'file-path' => $this->previewPath,
      'mime-type-icons' => '/'.self::MIME_TYPE_ICONS,
      'delete-field-element' => "#{$this->id}DeleteFile",
    ];

    return $data;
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
