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

use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Austral Status.
 *
 * A badge of status: its text (escaped) in the colors of the status (success, warning, error, info, neutral), and an
 * optional picto before it (block picto). Styles: assets/components/status.
 *
 *   <twig:Austral:Status status="success" value="Enabled"/>
 *
 * A badge that opens a page (href: a link) or does an action (htmlTag button, type button: a script or the attributes
 * of a component, e.g. data-confirm-url of the component confirm). The other attributes (aria-label, title, data-*)
 * are rendered as given. The URL is not checked: give a URL of the site.
 *
 *   <twig:Austral:Status href="/pages/12/edit/en" status="success" value="EN" aria-label="English: edit"/>
 *   <twig:Austral:Status htmlTag="button" value="FR" aria-label="French: create the translation">
 *     <twig:block name="picto"><twig:Austral:Picto name="austral-picto/plus" size="sm"/></twig:block>
 *   </twig:Austral:Status>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class Status
{
  public const array STATUSES = ['success', 'warning', 'error', 'info', 'neutral'];

  /**
   * Tags of the badge: span (default), a (with href), button.
   *
   * @var list<string>
   */
  public const array TAGS = ['span', 'a', 'button'];

  public string $status = 'neutral';

  public string $value = '';

  /**
   * Tag of the badge: "a" when href is given.
   *
   * @var string
   */
  public string $htmlTag = 'span';

  /**
   * URL of the link (null: no link).
   *
   * @var string|null
   */
  public ?string $href = null;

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
    $resolver->setDefault('href', null)
      ->setAllowedTypes('href', ['null', 'string'])
      ->setNormalizer('href', static fn (Options $options, ?string $href): ?string => '' === $href ? null : $href);
    $resolver->setDefault('htmlTag', 'span')
      ->setAllowedTypes('htmlTag', ['string'])
      ->setAllowedValues('htmlTag', self::TAGS)
      ->setNormalizer('htmlTag', static fn (Options $options, string $htmlTag): string => null !== $options['href'] ? 'a' : ('a' === $htmlTag ? 'span' : $htmlTag));

    return $resolver->resolve($data) + $data;
  }
}
