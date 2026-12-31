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

namespace Austral\DesignBundle\Twig\Components\SelectStatus;

use Austral\DesignBundle\Twig\Components\Status\Status;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Austral Select Status.
 *
 * The current value among choices, in the colors of its status (Austral:Status, its picto before it), and a menu of the
 * choices to change it: a button (aria-haspopup menu) opens the list of the choices (role menu, menuitemradio), the
 * current one checked. A choice with a URL changes the value: a link (method get) or a form with the CSRF token
 * (method post), sent by the ReloadTrigger module; a choice with confirm opens the confirmation modal first
 * (component confirm), the value is changed when the user confirms. A choice without URL is disabled. Without a choice
 * that changes the value (or editable false), only the current value. Behaviour: assets/components/select-status
 * (keyboard, direction up or down, panel at the bottom on mobile); styles: the same folder.
 *
 *   <twig:Austral:SelectStatus id="page-12-status" method="post" token="{{ csrf_token('admin') }}" choices="{{ [
 *     {label: 'Published', value: 'published', status: 'success', url: '/pages/12/status/published'},
 *     {label: 'Draft', value: 'draft', status: 'warning', url: '/pages/12/status/draft', current: true},
 *     {label: 'Unpublished', value: 'unpublished', status: 'neutral', url: '/pages/12/status/unpublished', confirm: true},
 *   ] }}"/>
 *
 * A choice: label (required, escaped; translated with translationDomain when it is given), value (required), url,
 * picto (name of an Austral:Picto), status (success, warning, error, info, neutral: the statuses of Austral:Status,
 * neutral by default), confirm (false by default), current (false by default; also the choice whose value is
 * currentValue), class (added to the item of the choice).
 *
 * The current value can be a link (href, e.g. the page of the element in a language): the link holds the value, the
 * button the arrow only. text replaces the label of the current value (e.g. the code of a language in the colors of
 * the status of the element in this language), the label staying the title of the value and the label of the button;
 * without current choice, text is shown as a neutral value. hrefLabel: the accessible name of the link.
 * subject: the element whose status it is (e.g. the title of a page), in the names of the button and of the menu, so
 * that the buttons of a list can be told apart.
 *
 *   <twig:Austral:SelectStatus id="page-12-status-en" href="/pages/12/edit/en" text="EN" hrefLabel="English: edit"
 *     method="post" token="{{ csrf_token('admin') }}" choices="{{ choices }}"/>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class SelectStatus
{
  /**
   * Methods of the URLs of the choices: a link (get) or a form with the CSRF token (post).
   *
   * @var list<string>
   */
  public const array METHODS = ['get', 'post'];

  /**
   * Id of the component, unique in the page (the id of its menu is "<id>-menu").
   *
   * @var string
   */
  public string $id = '';

  /**
   * Choices normalized, in their order.
   *
   * @var list<array{label: string, value: string, url: ?string, picto: ?string, status: string, confirm: bool, current: bool, class: ?string}>
   */
  public array $choices = [];

  /**
   * Value of the current choice, when no choice has current.
   *
   * @var string|null
   */
  public ?string $currentValue = null;

  /**
   * The current choice (the first one with current), null when no choice is current.
   *
   * @var array{label: string, value: string, url: ?string, picto: ?string, status: string, confirm: bool, current: bool, class: ?string}|null
   */
  public ?array $current = null;

  /**
   * True when the value can be changed: given true and a choice that is not the current one has a URL.
   *
   * @var bool
   */
  public bool $editable = true;

  /**
   * Method of the URLs of the choices: get (links) or post (forms).
   *
   * @var string
   */
  public string $method = 'get';

  /**
   * CSRF token of the forms of the choices (field _token, method post).
   *
   * @var string|null
   */
  public ?string $token = null;

  /**
   * Translation domain of the labels of the choices, null when they are already translated.
   *
   * @var string|null
   */
  public ?string $translationDomain = null;

  /**
   * URL of the link of the current value, null: no link.
   *
   * @var string|null
   */
  public ?string $href = null;

  /**
   * Text of the current value in place of its label (escaped, not translated), null: its label.
   *
   * @var string|null
   */
  public ?string $text = null;

  /**
   * Accessible name of the link of the current value (aria-label), null: its text.
   *
   * @var string|null
   */
  public ?string $hrefLabel = null;

  /**
   * Element whose status it is, in the accessible names of the button and of the menu (escaped, not translated), null:
   * the status only.
   *
   * @var string|null
   */
  public ?string $subject = null;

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
    $resolver->setRequired('id')
      ->setAllowedTypes('id', ['string'])
      ->setAllowedValues('id', static fn (string $id): bool => '' !== $id);
    $resolver->setDefault('currentValue', null)
      ->setAllowedTypes('currentValue', ['null', 'string', 'int'])
      ->setNormalizer('currentValue', static fn (Options $options, string|int|null $value): ?string => null === $value ? null : (string) $value);
    $resolver->setDefault('choices', [])
      ->setAllowedTypes('choices', ['array'])
      ->setNormalizer('choices', static fn (Options $options, array $choices): array => self::normalize($choices, $options['currentValue']));
    $resolver->setDefault('editable', true)
      ->setAllowedTypes('editable', ['bool']);
    $resolver->setDefault('method', 'get')
      ->setAllowedTypes('method', ['string'])
      ->setAllowedValues('method', self::METHODS);
    $resolver->setDefault('token', null)
      ->setAllowedTypes('token', ['null', 'string']);
    $resolver->setDefault('translationDomain', null)
      ->setAllowedTypes('translationDomain', ['null', 'string']);
    foreach (['href', 'text', 'hrefLabel', 'subject'] as $option)
    {
      $resolver->setDefault($option, null)
        ->setAllowedTypes($option, ['null', 'string'])
        ->setNormalizer($option, static fn (Options $options, ?string $value): ?string => '' === $value ? null : $value);
    }

    $resolved = $resolver->resolve($data);
    $current = array_values(array_filter($resolved['choices'], static fn (array $choice): bool => $choice['current']))[0] ?? null;
    $resolved['current'] = $current;
    $resolved['editable'] = $resolved['editable'] && [] !== array_filter($resolved['choices'], static fn (array $choice): bool => null !== $choice['url'] && !$choice['current']);

    return $resolved + $data;
  }

  /**
   * normalize
   * The choices with all their keys: status neutral by default, current also for the choice whose value is the current
   * value.
   *
   * @param array<array-key, mixed> $choices
   * @param string|null             $currentValue
   *
   * @return list<array{label: string, value: string, url: ?string, picto: ?string, status: string, confirm: bool, current: bool, class: ?string}>
   */
  public static function normalize(array $choices, ?string $currentValue = null): array
  {
    $resolver = new OptionsResolver();
    $resolver->setRequired(['label', 'value'])
      ->setAllowedTypes('label', ['string'])
      ->setAllowedTypes('value', ['string', 'int'])
      ->setDefaults(['url' => null, 'picto' => null, 'status' => null, 'confirm' => false, 'current' => false, 'class' => null])
      ->setAllowedTypes('url', ['null', 'string'])
      ->setAllowedTypes('picto', ['null', 'string'])
      ->setAllowedTypes('status', ['null', 'string'])
      ->setAllowedValues('status', static fn (?string $status): bool => null === $status || \in_array($status, Status::STATUSES, true))
      ->setAllowedTypes('confirm', ['bool'])
      ->setAllowedTypes('current', ['bool'])
      ->setAllowedTypes('class', ['null', 'string']);

    $normalized = [];
    foreach ($choices as $choice)
    {
      $choice = $resolver->resolve(\is_array($choice) ? $choice : []);
      $choice['value'] = (string) $choice['value'];
      $choice['url'] = '' === $choice['url'] ? null : $choice['url'];
      $choice['status'] ??= 'neutral';
      $choice['current'] = $choice['current'] || (null !== $currentValue && $choice['value'] === $currentValue);
      $normalized[] = $choice;
    }

    return $normalized;
  }
}
