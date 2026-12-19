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
 * Austral Collection.
 *
 * The entries of a collection (CollectionEmbedField of form-bundle), read by the script collection.js
 * (data-collection): the entries (block entries, Austral:Form:Fields:CollectionEntry), sortable with sortable.js, and
 * the buttons that add an entry above and below them, from a template of entry (templates: the HTML of a prototype by
 * name, its placeholder prototypeName replaced by a new key). Without template, no button "add". Embedded (a fixed
 * collection: no entry added, deleted nor sorted), its entries are part of the parent form, without box.
 *
 *   <twig:Austral:Form:Fields:Collection id="form_items" name="items" addLabel="Add an item" templates="{{ {items: prototype_html} }}" hasEntries="{{ true }}">
 *     <twig:block name="entries">…</twig:block>
 *   </twig:Austral:Form:Fields:Collection>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class Collection
{
  /**
   * Id of the collection (the container is <id>-content-embed).
   */
  public string $id = '';

  /**
   * Name of the collection: keyname of collection.js, its container of entries and its buttons "add".
   */
  public string $name = '';

  /**
   * The entries are sorted by drag and drop (sortable.js, handle .sortable-handle).
   */
  public bool $sortable = false;

  /**
   * Label of the buttons "add", null for the default one (form.collection.add, domain austral).
   */
  public ?string $addLabel = null;

  /**
   * Templates of entry by name (HTML already rendered, its root the element of the entry): the buttons "add" of the
   * collection add the template of its name.
   *
   * @var array<string, string>
   */
  public array $templates = [];

  /**
   * Placeholder of the key of an entry in the templates (data-replace-id).
   */
  public string $prototypeName = '__name__';

  /**
   * The collection has entries: the button "add" below them is shown (toggled by collection.js after).
   */
  public bool $hasEntries = false;

  /**
   * Prefix of the key of a new entry (followed by 16 lowercase letters and digits), null: a UUID.
   */
  public ?string $keyPrefix = null;

  /**
   * The most entries (the buttons "add" are disabled at the limit), 0: no limit.
   */
  public int $max = 0;

  /**
   * A fixed collection (no entry added, deleted nor sorted): its entries are rendered as part of the parent form,
   * without the box of the collection (class collection-embed-fields-embedded).
   */
  public bool $embedded = false;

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
    $resolver->setRequired(['id', 'name'])
      ->setAllowedTypes('id', ['string'])
      ->setAllowedTypes('name', ['string']);
    $resolver->setDefault('sortable', false)
      ->setAllowedTypes('sortable', ['bool']);
    $resolver->setDefault('addLabel', null)
      ->setAllowedTypes('addLabel', ['null', 'string']);
    $resolver->setDefault('templates', [])
      ->setAllowedTypes('templates', ['array']);
    $resolver->setDefault('prototypeName', '__name__')
      ->setAllowedTypes('prototypeName', ['null', 'string'])
      ->setNormalizer('prototypeName', static fn (Options $options, ?string $prototypeName): string => $prototypeName ?? '');
    $resolver->setDefault('hasEntries', false)
      ->setAllowedTypes('hasEntries', ['bool']);
    $resolver->setDefault('keyPrefix', null)
      ->setAllowedTypes('keyPrefix', ['null', 'string']);
    $resolver->setDefault('max', 0)
      ->setAllowedTypes('max', ['int']);
    $resolver->setDefault('embedded', false)
      ->setAllowedTypes('embedded', ['bool']);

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

  /**
   * Options of collection.js (data-collection): the keyname, the templates of entry, the prefix of a new key and the
   * maximum of entries.
   *
   * @return array{keyname: string, templates: array<string, string>, keyPrefix: string|null, max: int}
   */
  public function getOptions(): array
  {
    return ['keyname' => $this->name, 'templates' => $this->templates, 'keyPrefix' => $this->keyPrefix, 'max' => $this->max];
  }
}
