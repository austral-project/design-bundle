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

namespace Austral\DesignBundle\Twig\Components\Tag;

use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Austral Tag.
 *
 * A neutral tag (a type, a category, a keyword): its text (escaped) and an optional picto (block picto), in a size
 * and a color of the design system. A status has its own component (Austral:Status). Styles: assets/components/tag.
 *
 *   <twig:Austral:Tag value="Title" size="sm">
 *     <twig:block name="picto"><twig:Austral:Picto name="austral-picto/text"/></twig:block>
 *   </twig:Austral:Tag>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class Tag
{
  public const array SIZES = ['sm', 'md', 'lg'];
  public const array COLORS = ['neutral', 'primary', 'secondary'];

  public string $value = '';

  public string $size = 'md';

  public string $color = 'neutral';

  /**
   * preMount
   * Resolves the props.
   *
   * @param array<string, mixed> $data
   *
   * @return array<string, mixed>
   */
  #[PreMount]
  public function preMount(array $data): array
  {
    $resolver = new OptionsResolver();
    $resolver->setIgnoreUndefined(true);
    $resolver->setDefault('value', '')
      ->setAllowedTypes('value', ['string']);
    $resolver->setDefault('size', 'md')
      ->setAllowedTypes('size', ['string'])
      ->setAllowedValues('size', self::SIZES);
    $resolver->setDefault('color', 'neutral')
      ->setAllowedTypes('color', ['string'])
      ->setAllowedValues('color', self::COLORS);

    return $resolver->resolve($data) + $data;
  }
}
