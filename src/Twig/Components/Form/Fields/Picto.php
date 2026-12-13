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

use Austral\DesignBundle\Picto\PictoSelectorTracker;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Austral Picto field.
 *
 * The field of a picto: Austral:Form:Fields:Picker in its appearance box, the hidden input of the name of the picto
 * (<library>/<name>), the picto chosen in its preview (Austral:Picto, rendered on the server), the selector of the
 * pictos opened by the box. The selector (Austral:Form:Fields:PictoSelector, a modal in a <template>) is shared by
 * every field of the page: the first field rendered in the request renders it (PictoSelectorTracker). The script
 * assets/components/form/fields/picto (data-picto-field) fills it from the IconRegistry: austral-picto, then the
 * libraries of austral_design.picto.sources and the pictos registered in JavaScript; a choice writes the name in the
 * input and the picto in the preview, "Delete the picto" of the selector empties them.
 *
 *   <twig:Austral:Form:Fields:Picto id="form_picto" name="form[picto]" value="{{ keyname }}"/>
 *
 * The other attributes (class, data-*...) are on the container of the picker.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class Picto
{
  /**
   * Id of the hidden input.
   */
  public string $id = '';

  /**
   * Name of the hidden input.
   */
  public string $name = '';

  /**
   * Name of the picto chosen (<library>/<name>), null without picto.
   */
  public ?string $value = null;

  /**
   * The input and the box are disabled.
   */
  public bool $disabled = false;

  /**
   * Label of the box without picto, null for the default one (form.picto.choose, domain austral).
   */
  public ?string $chooseLabel = null;

  /**
   * Label "edit" of the box with a picto, null for the default one (form.picto.edit, domain austral).
   */
  public ?string $editLabel = null;

  /**
   * Attributes of the hidden input (attr of the form type: autocomplete...).
   *
   * @var array<string, scalar|null>
   */
  public array $inputAttr = [];

  /**
   * The field renders the shared selector (the first field of the request), computed.
   */
  private bool $selector = false;

  /**
   * Picto constructor
   *
   * @param PictoSelectorTracker $selectorTracker
   */
  public function __construct(private readonly PictoSelectorTracker $selectorTracker)
  {
  }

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
    $resolver->setRequired('id')
      ->setAllowedTypes('id', ['string']);
    $resolver->setDefault('name', '')
      ->setAllowedTypes('name', ['null', 'string'])
      ->setNormalizer('name', static fn (Options $options, ?string $name): string => $name ?? '');
    $resolver->setDefault('value', null)
      ->setAllowedTypes('value', ['null', 'string'])
      ->setNormalizer('value', static fn (Options $options, ?string $value): ?string => null === $value || '' === $value ? null : $value);
    $resolver->setDefault('disabled', false)
      ->setAllowedTypes('disabled', ['bool']);
    $resolver->setDefault('chooseLabel', null)
      ->setAllowedTypes('chooseLabel', ['null', 'string']);
    $resolver->setDefault('editLabel', null)
      ->setAllowedTypes('editLabel', ['null', 'string']);
    $resolver->setDefault('inputAttr', [])
      ->setAllowedTypes('inputAttr', ['array']);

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
    // The selector is computed, not a prop
    unset($data['selector']);

    return self::optionsResolver(new OptionsResolver())->resolve($data) + $data;
  }

  /**
   * postMount
   * The first field of the request renders the shared selector.
   *
   * @param array<string, mixed> $data
   *
   * @return array<string, mixed>
   */
  #[PostMount]
  public function postMount(array $data): array
  {
    $this->selector = $this->selectorTracker->claim();

    return $data;
  }

  /**
   * hasSelector
   *
   * @return bool
   */
  public function hasSelector(): bool
  {
    return $this->selector;
  }
}
