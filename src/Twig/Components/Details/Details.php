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

namespace Austral\DesignBundle\Twig\Components\Details;

use Austral\DesignBundle\Twig\Components\Status\Status;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Austral Details.
 *
 * A card of lines label / value (read only: a configuration, the detail of an element), with an optional title above
 * it (Austral:Title, size 3xs, in small capitals). A line: its label and description on the left; on the right its status (Austral:Status) and its value, or its
 * values one by line. All the texts are escaped. Styles: assets/components/details.
 *
 *   <twig:Austral:Details title="Messenger" items="{{ [
 *     {label: 'Command', value: 'messenger:consume'},
 *     {label: 'Status', status: 'success', statusLabel: 'Enabled'},
 *   ] }}"/>
 *
 * A line: label (required), description, value (a string or a list of strings), status (success, warning, error,
 * info, neutral), statusLabel (text of the badge, the status by default).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class Details
{
  public ?string $title = null;

  public string $titleTag = 'h3';

  /**
   * Lines normalized: values is always a list.
   *
   * @var list<array<string, mixed>>
   */
  public array $items = [];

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
    $resolver->setDefault('title', null)
      ->setAllowedTypes('title', ['null', 'string']);
    $resolver->setDefault('titleTag', 'h3')
      ->setAllowedTypes('titleTag', ['string'])
      ->setAllowedValues('titleTag', ['h2', 'h3', 'h4', 'h5', 'h6', 'span']);
    $resolver->setDefault('items', [])
      ->setAllowedTypes('items', ['array'])
      ->setNormalizer('items', static fn ($options, array $items): array => self::normalize($items));

    return $resolver->resolve($data) + $data;
  }

  /**
   * @param array<array-key, mixed> $items
   *
   * @return list<array<string, mixed>>
   */
  public static function normalize(array $items): array
  {
    $resolver = new OptionsResolver();
    $resolver->setRequired('label')
      ->setAllowedTypes('label', ['string'])
      ->setDefaults(['description' => null, 'value' => null, 'status' => null, 'statusLabel' => null])
      ->setAllowedTypes('description', ['null', 'string'])
      ->setAllowedTypes('value', ['null', 'string', 'int', 'float', 'array'])
      ->setAllowedTypes('status', ['null', 'string'])
      ->setAllowedValues('status', static fn (?string $status): bool => null === $status || \in_array($status, Status::STATUSES, true))
      ->setAllowedTypes('statusLabel', ['null', 'string']);

    $normalized = [];
    foreach ($items as $item)
    {
      $item = $resolver->resolve(\is_array($item) ? $item : []);
      $values = \is_array($item['value']) ? $item['value'] : [$item['value']];
      $item['values'] = array_values(array_map(strval(...), array_filter($values, static fn (mixed $value): bool => null !== $value && '' !== $value)));
      $item['statusLabel'] ??= $item['status'];
      $normalized[] = $item;
    }

    return $normalized;
  }
}
