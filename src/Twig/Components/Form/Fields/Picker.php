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
 * Austral Picker.
 *
 * A value chosen elsewhere (a modal, a library...): the hidden input of the value, a preview of the value (block
 * preview, rendered when there is a value) and the buttons "choose" and "clear". The component has no behaviour: the
 * bundle that uses it brings its script, found by the data hooks data-picker-input, data-picker-preview,
 * data-picker-choose and data-picker-clear. The other attributes (data-*, class...) are on the container.
 *
 *   <twig:Austral:Form:Fields:Picker id="form_picto" name="form[picto]" value="{{ keyname }}" data-my-picker="">
 *     <twig:block name="preview"><twig:Austral:Picto name="{{ keyname }}"/></twig:block>
 *   </twig:Austral:Form:Fields:Picker>
 *
 * Two appearances: "box" (default, as in 3.1: a box, the preview large and centred; without value, an illustration
 * and the label "choose"; the whole box is the button "choose", with a value a veil and the label "edit" on hover and
 * focus; no button "clear", the bundle brings it in its choice) and "inline" (the preview and the buttons on one
 * line). The field of a picto (Austral:Form:Fields:Picto) is a picker in its appearance box.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class Picker
{
  public const string APPEARANCE_INLINE = 'inline';
  public const string APPEARANCE_BOX = 'box';
  public const array APPEARANCES = [self::APPEARANCE_INLINE, self::APPEARANCE_BOX];

  /**
   * Id of the hidden input.
   */
  public string $id = '';

  /**
   * Name of the hidden input.
   */
  public string $name = '';

  /**
   * Value of the hidden input, null without value (no preview, button "clear" hidden).
   */
  public ?string $value = null;

  /**
   * The input and the buttons are disabled.
   */
  public bool $disabled = false;

  /**
   * Only the button "choose" is disabled (e.g. the user can not open the choice).
   */
  public bool $chooseDisabled = false;

  /**
   * Label of the button "choose", null for the default one (form.picker.choose, domain austral).
   */
  public ?string $chooseLabel = null;

  /**
   * Label of the button "clear" (icon-only, appearance inline), null for the default one (form.picker.clear, domain
   * austral).
   */
  public ?string $clearLabel = null;

  /**
   * Label "edit" of the box with a value (appearance box), null for the default one (form.picker.edit, domain austral).
   */
  public ?string $editLabel = null;

  /**
   * Appearance: box (default, as in 3.1, the whole box is the button "choose") or inline (the preview and the
   * buttons on one line).
   */
  public string $appearance = self::APPEARANCE_BOX;

  /**
   * Attributes of the hidden input (attr of the form type: autocomplete...).
   *
   * @var array<string, scalar|null>
   */
  public array $inputAttr = [];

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
      ->setAllowedTypes('value', ['null', 'string', 'int'])
      ->setNormalizer('value', static fn (Options $options, string|int|null $value): ?string => null === $value || '' === $value ? null : (string) $value);
    $resolver->setDefault('disabled', false)
      ->setAllowedTypes('disabled', ['bool']);
    $resolver->setDefault('chooseDisabled', false)
      ->setAllowedTypes('chooseDisabled', ['bool']);
    $resolver->setDefault('chooseLabel', null)
      ->setAllowedTypes('chooseLabel', ['null', 'string']);
    $resolver->setDefault('clearLabel', null)
      ->setAllowedTypes('clearLabel', ['null', 'string']);
    $resolver->setDefault('editLabel', null)
      ->setAllowedTypes('editLabel', ['null', 'string']);
    $resolver->setDefault('appearance', self::APPEARANCE_BOX)
      ->setAllowedTypes('appearance', ['string'])
      ->setAllowedValues('appearance', self::APPEARANCES);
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
    return self::optionsResolver(new OptionsResolver())->resolve($data) + $data;
  }

  /**
   * hasValue
   *
   * @return bool
   */
  public function hasValue(): bool
  {
    return null !== $this->value;
  }
}
