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

namespace Austral\DesignBundle\Twig\Components\List;

use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Austral List.
 *
 * Renders the view of a list (array built by ListViewBuilder of austral/list-bundle) with a list theme: the theme of
 * the design system by default, or a theme that extends it.
 *
 *   <twig:Austral:List list="{{ view }}"/>
 *   <twig:Austral:List list="{{ view }}" theme="@AustralAdmin/list/austral-admin-list.html.twig"/>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class ListView
{
  public const string DEFAULT_THEME = '@AustralDesign/list/austral-list.html.twig';

  /**
   * @var array<string, mixed>
   */
  public array $list = [];

  /**
   * @var string
   */
  public string $theme = self::DEFAULT_THEME;

  /**
   * @param OptionsResolver $resolver
   *
   * @return OptionsResolver
   */
  public static function optionsResolver(OptionsResolver $resolver): OptionsResolver
  {
    $resolver->setIgnoreUndefined(true);

    $resolver->setRequired('list')
      ->setAllowedTypes('list', ['array'])
      ->setAllowedValues('list', static fn (array $list): bool => isset($list['name'], $list['layout']) && \array_key_exists('rows', $list));

    $resolver->setDefault('theme', self::DEFAULT_THEME)
      ->setAllowedTypes('theme', ['string']);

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
