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

namespace Austral\DesignBundle\Twig\Components\Status;

use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Austral Status.
 *
 * A badge of status: its text (escaped) in the colors of the status (success, warning, error, info, neutral).
 * Styles: assets/components/status.
 *
 *   <twig:Austral:Status status="success" value="Enabled"/>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class Status
{
  public const array STATUSES = ['success', 'warning', 'error', 'info', 'neutral'];

  public string $status = 'neutral';

  public string $value = '';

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
    $resolver->setDefault('status', 'neutral')
      ->setAllowedTypes('status', ['string'])
      ->setAllowedValues('status', self::STATUSES);
    $resolver->setDefault('value', '')
      ->setAllowedTypes('value', ['string']);

    return $resolver->resolve($data) + $data;
  }
}
