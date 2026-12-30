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

use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Austral Avatar.
 *
 * The background color is the attribute fill of a circle: a hexadecimal color only (#rgb or #rrggbb), any
 * other value is left out. It is a public property: the template reads the value checked by preMount(), not the one given.
 * The initials are written in black or in white on this color, whatever the theme: the one with the best contrast.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class Avatar
{
  /**
   * Colors accepted for the background.
   */
  public const string BACKGROUND_COLOR_PATTERN = '/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/iD';

  public string $name = '';
  public ?string $initial = '';
  public ?string $image = null;

  /**
   * @var string|null A hexadecimal color, null for the color of the theme
   */
  public ?string $backgroundColor = null;

  public function __construct()
  {
  }

  /**
   * isDarkBackground
   * The white has a better contrast than the black on the background color (relative luminance of the WCAG).
   *
   * @return bool False without background color
   */
  public function isDarkBackground(): bool
  {
    if (null === $this->backgroundColor || 1 !== preg_match(self::BACKGROUND_COLOR_PATTERN, $this->backgroundColor))
    {
      return false;
    }
    $color = substr($this->backgroundColor, 1);
    $channels = 3 === \strlen($color) ? array_map(static fn (string $channel): string => $channel.$channel, str_split($color)) : str_split($color, 2);
    [$red, $green, $blue] = array_map(static function (string $channel): float {
      $value = hexdec($channel) / 255;

      return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    }, $channels);

    return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue < 0.179;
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
      ->addAllowedTypes('backgroundColor', ['null', 'string'])
      ->setNormalizer('backgroundColor', static fn (Options $options, ?string $color): ?string => null !== $color && 1 === preg_match(self::BACKGROUND_COLOR_PATTERN, $color) ? $color : null);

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
