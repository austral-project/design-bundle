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

namespace Austral\DesignBundle\Twig\Components\Headband;

use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Austral Headband.
 *
 * The top bar of a page: the title (escaped), its subtitle, a picto or an image and the actions of the page (block
 * "actions"), a line under it (block "bottom": the languages...). With "sticky", the bar stays at the top
 * of the window when the page is scrolled and is reduced to its main line (components/sticky).
 *
 *   <twig:Austral:Headband title="Pages" subTitle="Content">
 *     <twig:block name="actions">…</twig:block>
 *   </twig:Austral:Headband>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class Headband
{
  /**
   * @var string
   */
  public string $htmlTag = 'h1';

  /**
   * @var string
   */
  public string $title = '';

  /**
   * @var string|null
   */
  public ?string $subTitle = null;

  /**
   * @var string|null
   */
  public ?string $picto = null;

  /**
   * @var string|null
   */
  public ?string $image = null;

  /**
   * @var bool
   */
  public bool $sticky = true;

  /**
   * @param OptionsResolver $resolver
   *
   * @return OptionsResolver
   */
  public static function optionsResolver(OptionsResolver $resolver): OptionsResolver
  {
    $resolver->setIgnoreUndefined(true);

    $resolver->setDefault('htmlTag', 'h1')
      ->setAllowedTypes('htmlTag', ['string'])
      ->setAllowedValues('htmlTag', ['h1', 'h2', 'h3', 'h4', 'h5', 'h6']);

    $resolver->setDefault('title', '')
      ->setAllowedTypes('title', ['string']);

    $resolver->setDefault('subTitle', null)
      ->setAllowedTypes('subTitle', ['null', 'string']);

    $resolver->setDefault('picto', null)
      ->setAllowedTypes('picto', ['null', 'string']);

    $resolver->setDefault('image', null)
      ->setAllowedTypes('image', ['null', 'string']);

    $resolver->setDefault('sticky', true)
      ->setAllowedTypes('sticky', ['bool']);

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
}
