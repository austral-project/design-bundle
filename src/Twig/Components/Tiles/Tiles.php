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
 * A tile: entitled (required), url (a tile of links without url is a tile of information, neither a link nor a button,
 * e.g. a value the user cannot open), keyname (class tile--<keyname>), translate (entitled is a translation key of
 * translationDomain), picto, image, color (1 to 6, its position by default), attributes (of the link or the button),
 * value (a number or a short text shown big above the title, as the values of the dashboard of 3.1: "15 Urls"), text (a
 * short description under the title, translated as entitled; the titles of the tiles are then aligned under their picto).
 *
 * htmlTag: "a" (links, loaded by the ReloadTrigger module), "button" (tiles that are choices handled by a script,
 * e.g. the types of an add panel: <button type="button">, no url, their attributes such as data-* or draggable).
 *
 *   <twig:Austral:Tiles htmlTag="button" tiles="{{ [{entitled: 'Text', picto: 'austral-picto/text', attributes: {'data-type': 'text'}}] }}"/>
 *
 * size: "sm", "md" (default) or "lg", the width of the tiles, their spacing, pictos, images and title; "xs": small
 * square tiles of a picto only (e.g. a library of pictos), many by row, the picto or the image centred, the title
 * visually hidden (read by the screen readers) and in the attribute title of the tile.
 * theme: "soft" (default, the color of their position) or "outline" (neutral background, a border and a radius, the
 * picto of the design system in a neutral color).
 * pictoBackground: true (default) a picto of the design system on a coloured square with its shadow; false the picto
 * alone, in the color of the titles (e.g. a library of pictos).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class Tiles
{
  public const int COLORS = 6;
  public const string ILLUSTRATIONS = 'bundles/australdesign/images/tile-picto';
  public const string DEFAULT_PICTO = 'folder';
  public const array HTML_TAGS = ['a', 'button'];
  public const array SIZES = ['xs', 'sm', 'md', 'lg'];
  public const array THEMES = ['soft', 'outline'];

  /**
   * Tiles normalized: the options of a tile, its color and its illustration (path of the asset, null for an image or a
   * picto of the design system).
   *
   * @var list<array<string, mixed>>
   */
  public array $tiles = [];

  public string $translationDomain = 'austral';

  /**
   * Element of a tile: a link (a) or a button.
   */
  public string $htmlTag = 'a';

  /**
   * Size of the tiles (xs, sm, md, lg): their width, spacing, pictos, images and title (xs: picto only, the title
   * visually hidden).
   */
  public string $size = 'md';

  /**
   * Theme of the tiles: soft (the color of their position) or outline (neutral, a border and a radius).
   */
  public string $theme = 'soft';

  /**
   * A picto of the design system on a coloured square (true) or alone (false).
   */
  public bool $pictoBackground = true;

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
    $resolver->setDefault('htmlTag', 'a')
      ->setAllowedTypes('htmlTag', ['string'])
      ->setAllowedValues('htmlTag', self::HTML_TAGS);
    $resolver->setDefault('size', 'md')
      ->setAllowedTypes('size', ['string'])
      ->setAllowedValues('size', self::SIZES);
    $resolver->setDefault('theme', 'soft')
      ->setAllowedTypes('theme', ['string'])
      ->setAllowedValues('theme', self::THEMES);
    $resolver->setDefault('pictoBackground', true)
      ->setAllowedTypes('pictoBackground', ['bool']);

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
        'url' => null,
        'translate' => false,
        'picto' => null,
        'image' => null,
        'color' => null,
        'attributes' => [],
        'value' => null,
        'text' => null,
      ])
      ->setAllowedTypes('keyname', ['null', 'string'])
      ->setAllowedTypes('url', ['null', 'string'])
      ->setAllowedTypes('translate', ['bool'])
      ->setAllowedTypes('picto', ['null', 'string'])
      ->setAllowedTypes('image', ['null', 'string'])
      ->setAllowedTypes('color', ['null', 'int'])
      ->setAllowedValues('color', static fn (?int $color): bool => null === $color || ($color >= 1 && $color <= self::COLORS))
      ->setAllowedTypes('attributes', ['array'])
      ->setAllowedTypes('value', ['null', 'int', 'string'])
      ->setAllowedTypes('text', ['null', 'string']);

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
