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

namespace Austral\DesignBundle\Twig\Components\Aside;

use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Austral Aside.
 *
 * The markup of the side panel of the JavaScript component aside (assets/components/aside: [data-aside], class open):
 * its header (title, block header, close button: an icon-only Austral:Button [data-aside-close]), its content and its
 * footer. Opened by the buttons [data-aside-container="#<id>"] or the event component::action.open. All the texts
 * are escaped. Styles: assets/components/aside.
 *
 *   <twig:Austral:Aside id="filters-aside" title="Filters" position="right">
 *     <twig:block name="content">…</twig:block>
 *   </twig:Austral:Aside>
 *
 * Docked (prop docked): from $breakpoints-aside-docked (1440px), the panel is a column of the page (sticky, always
 * visible, without close button nor role dialog), next to the content in a flex container; below, the panel above
 * the page, opened by its buttons.
 *
 * Blocks: header (after the title), content, footer. Other attributes (class, data-*, aria-*) go to the panel.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class Aside
{
  public const array POSITIONS = ['left', 'right'];
  public const array TITLE_TAGS = ['h2', 'h3', 'h4', 'h5', 'h6', 'span'];

  public string $id = '';

  public ?string $title = null;

  public string $titleTag = 'h2';

  public string $position = 'left';

  public bool $closable = true;

  /**
   * A column of the page from $breakpoints-aside-docked, the panel below.
   */
  public bool $docked = false;

  /**
   * Label of the close button, the translation of actions.close by default.
   */
  public ?string $closeLabel = null;

  /**
   * preMount
   * Resolves the props: the id is required (the buttons that open the panel point to it).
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
    $resolver->setRequired('id')
      ->setAllowedTypes('id', ['string'])
      ->setAllowedValues('id', static fn (string $id): bool => '' !== trim($id));
    $resolver->setDefault('title', null)
      ->setAllowedTypes('title', ['null', 'string']);
    $resolver->setDefault('titleTag', 'h2')
      ->setAllowedTypes('titleTag', ['string'])
      ->setAllowedValues('titleTag', self::TITLE_TAGS);
    $resolver->setDefault('position', 'left')
      ->setAllowedTypes('position', ['string'])
      ->setAllowedValues('position', self::POSITIONS);
    $resolver->setDefault('closable', true)
      ->setAllowedTypes('closable', ['bool']);
    $resolver->setDefault('docked', false)
      ->setAllowedTypes('docked', ['bool']);
    $resolver->setDefault('closeLabel', null)
      ->setAllowedTypes('closeLabel', ['null', 'string']);

    return $resolver->resolve($data) + $data;
  }
}
