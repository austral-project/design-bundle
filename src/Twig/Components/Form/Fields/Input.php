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

namespace Austral\DesignBundle\Twig\Components\Form\Fields;

use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Symfony\UX\TwigComponent\Attribute\PreMount;

class Input extends BaseField
{
  /**
   * Types of an input without the attribute autocomplete: HTML does not allow it on them.
   */
  public const array TYPES_WITHOUT_AUTOCOMPLETE = ['checkbox', 'radio', 'file', 'hidden'];

  public string $type = 'text';

  /**
   * @param array<string, mixed> $data
   *
   * @return array<string, mixed>
   */
  #[PreMount]
  public function preMount(array $data): array
  {
    $data = parent::preMount($data);
    $resolver = new OptionsResolver();
    $resolver->setIgnoreUndefined(true);

    $resolver->setDefault('type', 'text')
      ->addAllowedTypes('type', ['null', 'string']);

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
    $data = parent::postMount($data);
    if (in_array($this->type, ['range', 'color']))
    {
      $data['required'] = false;
    }
    if (array_key_exists('checked', $data) && true === $data['checked'])
    {
      $data['checked'] = 'checked';
    }
    if (in_array($this->type, self::TYPES_WITHOUT_AUTOCOMPLETE, true))
    {
      unset($data['autocomplete']);
    }

    return $data;
  }
}
