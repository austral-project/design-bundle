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

namespace Austral\DesignBundle\Twig\Components\Filter;

use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Austral Filter.
 *
 * Renders the view of a group of filters (array built by FilterViewBuilder of austral/filter-bundle) with a filter
 * theme: the theme of the design system by default, or a theme that extends it. The fields are the FormView "form" of
 * the view; without it (a demo), the block "fields".
 *
 *   <twig:Austral:Filter filter="{{ views.default }}"/>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class FilterView
{
  public const string DEFAULT_THEME = '@AustralDesign/filter/austral-filter.html.twig';

  /**
   * @var array<string, mixed>
   */
  public array $filter = [];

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

    $resolver->setRequired('filter')
      ->setAllowedTypes('filter', ['array'])
      ->setAllowedValues('filter', static fn (array $filter): bool => isset($filter['id'], $filter['action']) && \array_key_exists('active', $filter));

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
