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
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Symfony\UX\TwigComponent\Attribute\PreMount;

final class Label extends Base
{
  public string $tag = 'label';
  public string $entitled = 'entitled';

  /**
   * The entitled written in the label: escaped, an entity already escaped by the caller (|e) is not escaped again.
   */
  public string $entitledValue = '';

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

    $resolver->setDefault('tag', 'label')
      ->addAllowedTypes('tag', ['null', 'string']);

    $resolver->setDefault('entitled', null)
      ->addAllowedTypes('entitled', ['null', 'string']);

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
    $this->entitledValue = htmlspecialchars($this->entitled, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8', false);

    return $data;
  }
}
