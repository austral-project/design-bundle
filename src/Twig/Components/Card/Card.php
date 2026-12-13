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

namespace Austral\DesignBundle\Twig\Components\Card;

use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Austral Card.
 *
 * A card: its header (the title or the block header, then the block actions) and its body (block content).
 * Collapsible: the title is the button of a disclosure (aria-expanded, aria-controls, keyboard of a button) of the
 * JavaScript component collapse ([data-collapse="<id>"], class is-open), the body hidden when closed; the actions
 * stay visible. All the texts are escaped. Styles: assets/components/card.
 *
 *   <twig:Austral:Card title="Settings" collapsible="{{ true }}" open="{{ false }}">
 *     <twig:block name="actions">…</twig:block>
 *     <twig:block name="content">…</twig:block>
 *   </twig:Austral:Card>
 *
 * Blocks: header (in place of the title: phrasing content only when collapsible, it is in the button), actions,
 * content. Other attributes (class, data-*) go to the card.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class Card
{
  public const array TITLE_TAGS = ['h2', 'h3', 'h4', 'h5', 'h6', 'span'];

  /**
   * Id of the card (generated for a collapsible card without id): the body is <id>-body.
   */
  public ?string $id = null;

  public ?string $title = null;

  public string $titleTag = 'h3';

  public bool $collapsible = false;

  /**
   * Open by default (a collapsible card).
   */
  public bool $open = true;

  /**
   * Label of the toggle button (a collapsible card), the translation of actions.toggle by default.
   */
  public ?string $toggleLabel = null;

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
    $resolver->setDefault('id', null)
      ->setAllowedTypes('id', ['null', 'string']);
    $resolver->setDefault('title', null)
      ->setAllowedTypes('title', ['null', 'string']);
    $resolver->setDefault('titleTag', 'h3')
      ->setAllowedTypes('titleTag', ['string'])
      ->setAllowedValues('titleTag', self::TITLE_TAGS);
    $resolver->setDefault('collapsible', false)
      ->setAllowedTypes('collapsible', ['bool']);
    $resolver->setDefault('open', true)
      ->setAllowedTypes('open', ['bool']);
    $resolver->setDefault('toggleLabel', null)
      ->setAllowedTypes('toggleLabel', ['null', 'string']);

    return $resolver->resolve($data) + $data;
  }

  /**
   * postMount
   * A collapsible card always has an id: the button of its title controls its body.
   *
   * @param array<string, mixed> $data
   *
   * @return array<string, mixed>
   */
  #[PostMount]
  public function postMount(array $data): array
  {
    if (null === $this->id || '' === $this->id)
    {
      $this->id = $this->collapsible ? 'card-'.bin2hex(random_bytes(6)) : null;
    }

    return $data;
  }
}
