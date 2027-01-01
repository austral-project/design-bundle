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

namespace Austral\DesignBundle\Twig\Components\Picto;

use Austral\DesignBundle\Picto\PictoProviderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Symfony\UX\TwigComponent\Attribute\PreMount;

final class Picto
{
  public ?string $name = null;
  public string $format = 'svg';
  public ?string $value = null;
  public ?string $size = 'md';
  public ?string $theme = 'stroke';

  /**
   * @var array{path: list<string>, formats: list<string>, default: string}
   */
  private array $componentPictoParameters;

  /**
   * Providers of the pictos that are not files (tag austral.design.picto_provider), asked after the files.
   *
   * @var iterable<PictoProviderInterface>
   */
  private iterable $providers;

  /**
   * @param array{path: list<string>, formats: list<string>, default: string} $componentPictoParameters
   * @param iterable<PictoProviderInterface>                                  $providers
   */
  public function __construct(array $componentPictoParameters, iterable $providers = [])
  {
    $this->componentPictoParameters = $componentPictoParameters;
    $this->providers = $providers;
  }

  /**
   * @param array<string, mixed> $data
   *
   * @return array<string, mixed>
   */
  #[PreMount]
  public function preMount(array $data): array
  {
    $resolver = new OptionsResolver();
    $resolver->setIgnoreUndefined(true);

    $resolver->setDefault('name', null)
      ->addAllowedTypes('name', ['null', 'string']);

    $resolver->setDefault('theme', 'stroke')
      ->addAllowedTypes('theme', ['string'])
      ->setAllowedValues('theme', ['stroke', 'fill', 'all']);

    $resolver->setDefault('format', 'svg')
      ->setAllowedValues('format', $this->componentPictoParameters['formats'])
      ->addAllowedTypes('format', ['string']);

    $resolver->setDefault('size', 'md')
      ->setAllowedValues('size', ['sm', 'md', 'lg'])
      ->addAllowedTypes('size', ['string']);

    return $resolver->resolve($data) + $data;
  }

  /**
   * postMount
   * The value of the picto (when it is not given): its file in the folders of austral_design.picto (the first folder
   * that has it wins), else the markup of the first provider that has it, else the file of the default picto.
   *
   * A picto is decorative: hidden from the screen readers (aria-hidden), and without the title of its SVG, which the
   * browser would show on hover ("arrow-left") in place of the title of the button or of the link around it. A picto that
   * has a meaning by itself has its name: aria-label, aria-labelledby or role. A given value is kept as it is.
   *
   * @param array<string, mixed> $data
   *
   * @return array<string, mixed>
   */
  #[PostMount]
  public function postMount(array $data): array
  {
    if (null !== $this->name && str_contains($this->name, 'austral-picto'))
    {
      $this->theme = 'fill';
    }
    if (!$this->value)
    {
      if (!$this->name)
      {
        $this->name = $this->componentPictoParameters['default'];
      }
      $this->value = $this->readFile($this->name) ?? $this->provide($this->name);
      if (!$this->value && $this->name !== $this->componentPictoParameters['default'])
      {
        $this->value = $this->readFile($this->componentPictoParameters['default']);
      }
      if ($this->value)
      {
        $this->value = preg_replace('#<title\b[^>]*>.*?</title>\s*#is', '', $this->value) ?? $this->value;
      }
    }
    if (!array_intersect_key($data, ['aria-hidden' => true, 'aria-label' => true, 'aria-labelledby' => true, 'role' => true]))
    {
      $data['aria-hidden'] = 'true';
    }

    return $data;
  }

  /**
   * readFile
   * The content of the file of the picto in the first folder of austral_design.picto that has it.
   *
   * @param string $name
   *
   * @return string|null
   */
  private function readFile(string $name): ?string
  {
    foreach ($this->componentPictoParameters['path'] as $path)
    {
      $filepath = $path.'/'.$name.'.'.$this->format;
      if ($this->isInFolder($filepath, $path))
      {
        $content = file_get_contents($filepath);
        if (false !== $content && '' !== $content)
        {
          return $content;
        }
      }
    }

    return null;
  }

  /**
   * provide
   * The markup of the picto given by the first provider that has it.
   *
   * @param string $name
   *
   * @return string|null
   */
  private function provide(string $name): ?string
  {
    if (str_contains($name, "\0"))
    {
      return null;
    }
    foreach ($this->providers as $provider)
    {
      $markup = $provider->find($name);
      if (null !== $markup && '' !== $markup)
      {
        return $markup;
      }
    }

    return null;
  }

  /**
   * isInFolder
   *
   * Checks that the file of the picto is in its folder: a name with "../" cannot read a file outside the folders of
   * the pictos.
   *
   * @param string $filepath
   * @param string $folder
   *
   * @return bool
   */
  private function isInFolder(string $filepath, string $folder): bool
  {
    if (str_contains($filepath, "\0"))
    {
      return false;
    }
    $realFolder = realpath($folder);
    $realFile = realpath($filepath);

    return false !== $realFolder && false !== $realFile && str_starts_with($realFile, $realFolder.\DIRECTORY_SEPARATOR);
  }
}
