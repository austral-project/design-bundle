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

namespace Austral\DesignBundle\Twig\Components\LabeledStatus;

use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Austral Labeled Status.
 *
 * A frame in two parts: a short label (escaped; a link with href, e.g. the code of a language that opens the form in
 * this language) and, next to it, the status of what the label names (block content: an Austral:Status, an
 * Austral:SelectStatus, a Status button that does an action). The other attributes (aria-label, role, data-*) go to
 * the frame: give role="group" and an aria-label to name the frame when several of them are side by side. Styles:
 * assets/components/labeled-status.
 *
 *   <twig:Austral:LabeledStatus label="EN" href="/pages/12/edit/en" hrefLabel="English: Published, edit" role="group" aria-label="English">
 *     <twig:Austral:SelectStatus id="page-12-status-en" method="post" token="{{ csrf_token('admin') }}" choices="{{ choices }}"/>
 *   </twig:Austral:LabeledStatus>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class LabeledStatus
{
  /**
   * Text of the label, escaped.
   *
   * @var string
   */
  public string $label = '';

  /**
   * URL of the link of the label, null: no link. Not checked: give a URL of the site.
   *
   * @var string|null
   */
  public ?string $href = null;

  /**
   * Accessible name of the link of the label (aria-label), null: its text.
   *
   * @var string|null
   */
  public ?string $hrefLabel = null;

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
    $resolver->setRequired('label')
      ->setAllowedTypes('label', ['string'])
      ->setAllowedValues('label', static fn (string $label): bool => '' !== $label);
    foreach (['href', 'hrefLabel'] as $option)
    {
      $resolver->setDefault($option, null)
        ->setAllowedTypes($option, ['null', 'string'])
        ->setNormalizer($option, static fn (Options $options, ?string $value): ?string => '' === $value ? null : $value);
    }

    return $resolver->resolve($data) + $data;
  }
}
