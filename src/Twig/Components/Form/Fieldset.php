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

namespace Austral\DesignBundle\Twig\Components\Form;

use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Fieldset of a form (Fieldset of form-bundle): its title, folded by its title when it is collapsible, and its fields
 * (block content: the rows li.field-row and the groups li.groups-fields).
 *
 *   <twig:Austral:Form:Fieldset id="form-fieldset-main" name="main" label="Main" collapse="{{ true }}">
 *     <twig:block name="content">…</twig:block>
 *   </twig:Austral:Form:Fieldset>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class Fieldset
{
  /**
   * Unique id on the page, also the key of the collapse.
   */
  public string $id = '';

  /**
   * Name of the fieldset (class fieldset-<name>).
   */
  public string $name = '';

  /**
   * Title, already translated; null or empty: no title.
   */
  public ?string $label = null;

  /**
   * Position given by the admin (class fieldset-position-<position>): master, right, left, bottom, none.
   */
  public string $position = 'master';

  /**
   * Theme of the section of the fieldset (class section-theme-<theme>): primary or secondary.
   */
  public string $theme = 'secondary';

  /**
   * The fieldset is folded by its title (closed by default); without title, it is not collapsible.
   */
  public bool $collapse = false;

  /**
   * The collapsible fieldset is open.
   */
  public bool $open = false;

  /**
   * @param OptionsResolver $resolver
   *
   * @return OptionsResolver
   */
  public static function optionsResolver(OptionsResolver $resolver): OptionsResolver
  {
    $resolver->setIgnoreUndefined(true);
    $resolver->setRequired('id')
      ->setAllowedTypes('id', ['string']);
    $resolver->setDefault('name', '')
      ->setAllowedTypes('name', ['string']);
    $resolver->setDefault('label', null)
      ->setAllowedTypes('label', ['null', 'string']);
    $resolver->setDefault('position', 'master')
      ->setAllowedTypes('position', ['string']);
    $resolver->setDefault('theme', 'secondary')
      ->setAllowedValues('theme', ['primary', 'secondary']);
    $resolver->setDefault('collapse', false)
      ->setAllowedTypes('collapse', ['bool']);
    $resolver->setDefault('open', false)
      ->setAllowedTypes('open', ['bool']);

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
    return self::optionsResolver(new OptionsResolver())->resolve($data) + $data;
  }

  /**
   * @return bool the fieldset has a title
   */
  public function hasTitle(): bool
  {
    return null !== $this->label && '' !== $this->label;
  }

  /**
   * @return bool the fieldset is folded by its title
   */
  public function isCollapsible(): bool
  {
    return $this->collapse && $this->hasTitle();
  }
}
