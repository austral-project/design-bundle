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

use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * Austral Picto Selector.
 *
 * The selector of the pictos shared by the fields Austral:Form:Fields:Picto of a page, rendered once by the first
 * field of the request (or placed once by the page): a <template data-picto-selector-template> with the static frame
 * (an Austral:Modal "full": on the left an Austral:Title, the list of the libraries and the button "Delete the picto";
 * on the right the search and the zone of the libraries) and the templates of the parts the script clones (the button
 * of a library, a library with its Austral:Title and its Austral:Tiles, a tile with a picto, a tile with an image, the
 * preview of a picto). The script of the field (assets/components/form/fields/picto) adds the modal to the body at the
 * first opening and fills it from the IconRegistry. Its options (data-picto-selector-template): the id of the modal,
 * the URLs of austral_design.picto.sources (JSON of other libraries, loaded at the first opening) and the labels of the
 * libraries of the bundle.
 *
 *   <twig:Austral:Form:Fields:PictoSelector/>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class PictoSelector
{
  /**
   * Id of the shared modal.
   */
  public string $modalId = 'picto-selector';

  /**
   * PictoSelector constructor
   *
   * @param list<string> $sources URLs of the JSON files of the other libraries (austral_design.picto.sources)
   */
  public function __construct(private readonly array $sources = [])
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
    $resolver = new OptionsResolver();
    $resolver->setIgnoreUndefined(true);
    $resolver->setDefault('modalId', 'picto-selector')
      ->setAllowedTypes('modalId', ['string']);

    return $resolver->resolve($data) + $data;
  }

  /**
   * getSources
   *
   * @return list<string> URLs of the JSON files of the other libraries
   */
  public function getSources(): array
  {
    return $this->sources;
  }
}
