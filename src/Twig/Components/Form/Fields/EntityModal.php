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

use Austral\DesignBundle\EntityModal\EntityModalTracker;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Austral Entity Modal.
 *
 * The modal of the selects of an entity (EntityField of form-bundle: data-entity-create, data-entity-edit on the
 * select), shared by every select of a page: a <template data-entity-modal-template> with an Austral:Modal "full",
 * empty, and the template of the button "edit" of a value of a multiple select. Rendered once by request
 * (EntityModalTracker): the form theme places it after each select that has its buttons, only the first one renders
 * it. The script assets/components/form/fields/select/entity-modal.js clones the modal for each level of nested modals
 * (an id by clone: <modalId>-<n>), adds it to the body and loads the form of the URL in it.
 *
 *   <twig:Austral:Form:Fields:EntityModal/>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class EntityModal
{
  /**
   * Prefix of the ids of the modals cloned.
   */
  public string $modalId = 'entity-modal';

  /**
   * The component renders the template (the first one of the request), computed.
   */
  private bool $template = false;

  /**
   * EntityModal constructor
   *
   * @param EntityModalTracker $tracker
   */
  public function __construct(private readonly EntityModalTracker $tracker)
  {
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
    // The template is computed, not a prop
    unset($data['template']);
    $resolver = new OptionsResolver();
    $resolver->setIgnoreUndefined(true);
    $resolver->setDefault('modalId', 'entity-modal')
      ->setAllowedTypes('modalId', ['string']);

    return $resolver->resolve($data) + $data;
  }

  /**
   * postMount
   * The first component of the request renders the template.
   *
   * @param array<string, mixed> $data
   *
   * @return array<string, mixed>
   */
  #[PostMount]
  public function postMount(array $data): array
  {
    $this->template = $this->tracker->claim();

    return $data;
  }

  /**
   * hasTemplate
   *
   * @return bool
   */
  public function hasTemplate(): bool
  {
    return $this->template;
  }
}
