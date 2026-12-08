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

namespace Austral\DesignBundle\Twig\Components\Tiles;

use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Austral Tiles.
 *
 * Squares linking to a page (the children of a module, the variants of a level, the modules of a dashboard), as in
 * 3.1: in the color of their position (color 1 to 6, then again), their image or the illustration of their picto
 * (public/images/tile-picto/color-<n>/austral-icon-<picto>.svg, "folder" without picto; a picto of the design system,
 * a path such as austral-picto/user, is shown as it is), the title at the bottom. Styles: assets/components/tiles.
 *
 *   <twig:Austral:Tiles tiles="{{ [{entitled: 'Redirections', url: '/seo/redirections', picto: 'link'}] }}"/>
 *
 * A tile: entitled (required), url, keyname (class tile--<keyname>), translate (entitled is a translation key of
 * translationDomain), picto, image, color (1 to 6, its position by default), attributes (of the link).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class Tiles
{
  public const int COLORS = 6;
  public const string ILLUSTRATIONS = 'bundles/australdesign/images/tile-picto';
  public const string DEFAULT_PICTO = 'folder';

  /**
   * Tiles normalized: the options of a tile, its color and its illustration (path of the asset, null for an image or a
   * picto of the design system).
   *
   * @var list<array<string, mixed>>
   */
  public array $tiles = [];

  public string $translationDomain = 'austral';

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
    $resolver->setDefault('tiles', [])
      ->setAllowedTypes('tiles', ['array'])
      ->setNormalizer('tiles', static fn ($options, array $tiles): array => self::normalize($tiles));
    $resolver->setDefault('translationDomain', 'austral')
      ->setAllowedTypes('translationDomain', ['string']);

    return $resolver->resolve($data) + $data;
  }

  /**
   * @param array<array-key, mixed> $tiles
   *
   * @return list<array<string, mixed>>
   */
  public static function normalize(array $tiles): array
  {
    $resolver = new OptionsResolver();
    $resolver->setRequired('entitled')
      ->setAllowedTypes('entitled', ['string'])
      ->setDefaults([
        'keyname' => null,
        'url' => '#',
        'translate' => false,
        'picto' => null,
        'image' => null,
        'color' => null,
        'attributes' => [],
      ])
      ->setAllowedTypes('keyname', ['null', 'string'])
      ->setAllowedTypes('url', ['string'])
      ->setAllowedTypes('translate', ['bool'])
      ->setAllowedTypes('picto', ['null', 'string'])
      ->setAllowedTypes('image', ['null', 'string'])
      ->setAllowedTypes('color', ['null', 'int'])
      ->setAllowedValues('color', static fn (?int $color): bool => null === $color || ($color >= 1 && $color <= self::COLORS))
      ->setAllowedTypes('attributes', ['array']);

    $normalized = [];
    foreach (array_values($tiles) as $position => $tile)
    {
      $tile = $resolver->resolve(\is_array($tile) ? array_filter($tile, static fn ($value): bool => null !== $value) : []);
      $tile['color'] ??= $position % self::COLORS + 1;
      $picto = $tile['picto'] ?: self::DEFAULT_PICTO;
      $tile['illustration'] = null === $tile['image'] && !str_contains($picto, '/')
        ? \sprintf('%s/color-%d/austral-icon-%s.svg', self::ILLUSTRATIONS, $tile['color'], $picto)
        : null;
      $normalized[] = $tile;
    }

    return $normalized;
  }
}
