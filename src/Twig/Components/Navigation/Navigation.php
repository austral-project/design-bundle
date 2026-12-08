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

namespace Austral\DesignBundle\Twig\Components\Navigation;

use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Symfony\UX\TwigComponent\Attribute\PreMount;

final class Navigation
{
  public int $level = 1;

  public int $maxLevel = 2;

  /**
   * @var array<int|string, array<string, mixed>>
   */
  public array $items = [];

  /**
   * Navigation constructor
   */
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
    $resolver->setDefault('level', 1)
      ->addAllowedTypes('level', ['integer']);

    $resolver->setDefault('maxLevel', 2)
      ->addAllowedTypes('maxLevel', ['integer']);

    $resolver->setDefault('items', function (OptionsResolver $subResolver) {
      $subResolver->setPrototype(true);
      $subResolver->setIgnoreUndefined(true);

      // current: the item of the page (link .current, aria-current); open: its sub menu is open. Two states: the
      // parents of the current item are open, not current.
      $subResolver->setDefault('current', false)
        ->addAllowedTypes('current', ['null', 'boolean']);

      $subResolver->setDefault('open', false)
        ->addAllowedTypes('open', ['null', 'boolean']);

      $subResolver->setDefault('entitled', null)
        ->addAllowedTypes('entitled', ['null', 'string']);

      $subResolver->setDefault('keyname', null)
        ->addAllowedTypes('keyname', ['null', 'string']);

      $subResolver->setDefault('url', null)
        ->addAllowedTypes('url', ['null', 'string']);

      $subResolver->setDefault('picto', null)
        ->addAllowedTypes('picto', ['null', 'string']);

      $subResolver->setDefault('children', [])
        ->addAllowedTypes('children', ['null', 'array']);
    });

    return $resolver;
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
    $resolver = self::optionsResolver($resolver);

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
    return $data;
  }
}
