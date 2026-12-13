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

use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Austral Collection Entry.
 *
 * An entry of Austral:Form:Fields:Collection (data-embed-id): its handle of sort (sortable), its button that deletes
 * it (deletable, data-delete, read by collection.js) and its fields (block content).
 *
 *   <twig:Austral:Form:Fields:CollectionEntry entryId="0" sortable="{{ true }}" deletable="{{ true }}">
 *     <twig:block name="content">{{ form_widget(entry) }}</twig:block>
 *   </twig:Austral:Form:Fields:CollectionEntry>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class CollectionEntry
{
  /**
   * Key of the entry in the collection (data-embed-id): the name of its form, the placeholder of a template.
   */
  public string $entryId = '';

  /**
   * The entry has a handle of sort.
   */
  public bool $sortable = false;

  /**
   * The entry has a button that deletes it.
   */
  public bool $deletable = false;

  /**
   * The entry has errors (class error).
   */
  public bool $error = false;

  /**
   * Classes added to the entry (init-form for a template).
   */
  public string $class = '';

  /**
   * Label of the button that deletes the entry, null for the default one (form.collection.delete, domain austral).
   */
  public ?string $deleteLabel = null;

  /**
   * Label of the handle of sort, null for the default one (form.collection.sortable, domain austral).
   */
  public ?string $sortableLabel = null;

  /**
   * optionsResolver
   *
   * @param OptionsResolver $resolver
   *
   * @return OptionsResolver
   */
  public static function optionsResolver(OptionsResolver $resolver): OptionsResolver
  {
    $resolver->setIgnoreUndefined(true);
    $resolver->setRequired('entryId')
      ->setAllowedTypes('entryId', ['string', 'int']);
    $resolver->setNormalizer('entryId', static fn (Options $options, string|int $entryId): string => (string) $entryId);
    $resolver->setDefault('sortable', false)
      ->setAllowedTypes('sortable', ['bool']);
    $resolver->setDefault('deletable', false)
      ->setAllowedTypes('deletable', ['bool']);
    $resolver->setDefault('error', false)
      ->setAllowedTypes('error', ['bool']);
    $resolver->setDefault('class', '')
      ->setAllowedTypes('class', ['null', 'string']);
    $resolver->setNormalizer('class', static fn (Options $options, ?string $class): string => $class ?? '');
    $resolver->setDefault('deleteLabel', null)
      ->setAllowedTypes('deleteLabel', ['null', 'string']);
    $resolver->setDefault('sortableLabel', null)
      ->setAllowedTypes('sortableLabel', ['null', 'string']);

    return $resolver;
  }

  /**
   * preMount
   *
   * @param array<string, mixed> $data
   *
   * @return array<string, mixed>
   */
  #[PreMount]
  public function preMount(array $data): array
  {
    return self::optionsResolver(new OptionsResolver())->resolve($data) + $data;
  }
}
