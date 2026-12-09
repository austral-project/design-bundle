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

namespace Austral\DesignBundle\Twig\Components\Avatar;

use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Symfony\UX\TwigComponent\Attribute\PreMount;

final class Avatar
{
  public string $name = '';
  public ?string $initial = '';
  public ?string $image = null;

  public function __construct()
  {
  }

  /**
   * optionsResolver
   *
   * @param OptionsResolver $resolver
   *
   * @return OptionsResolver
   */
  public static function optionsResolver(OptionsResolver $resolver): OptionsResolver
  {
    $resolver->setIgnoreUndefined(true);
    $resolver->setDefault('name', '')
      ->addAllowedTypes('name', ['string']);

    $resolver->setDefault('theme', 'light')
      ->setAllowedValues('theme', ['light', 'dark'])
      ->addAllowedTypes('theme', ['string']);

    $resolver->setDefault('size', 'md')
      ->setAllowedValues('size', ['lg', 'md', 'sm', 'xs'])
      ->addAllowedTypes('size', ['string']);

    $resolver->setDefault('initial', '')
      ->addAllowedTypes('initial', ['null', 'string']);

    $resolver->setDefault('image', null)
      ->addAllowedTypes('image', ['null', 'string']);

    $resolver->setDefault('backgroundColor', null)
      ->addAllowedTypes('backgroundColor', ['null', 'string']);

    return $resolver;
  }

  /**
   * preMount
   *
   * @param array<string, mixed> $data
   *
   * @return array<string, mixed>
   */
  #[PreMount]
  public function preMount(array $data): array
  {
    $resolver = new OptionsResolver();
    $resolver = self::optionsResolver($resolver);

    return $resolver->resolve($data) + $data;
  }

  /**
   * postMount
   *
   * @param array<string, mixed> $data
   *
   * @return array<string, mixed>
   */
  #[PostMount]
  public function postMount(array $data): array
  {
    return $data;
  }
}
