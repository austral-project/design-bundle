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

namespace Austral\DesignBundle\Twig;

use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Austral List Twig Extension.
 *
 * austral_list_csrf_token(): the CSRF token of the switches and the choices of the list theme
 * (@AustralDesign/list/austral-list.html.twig), sent in POST in the field _token. The controller checks it with
 * #[IsCsrfTokenValid(ListExtension::CSRF_TOKEN_ID)].
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class ListExtension extends AbstractExtension
{
  /**
   * Id of the CSRF token of the lists.
   *
   * @var string
   */
  public const string CSRF_TOKEN_ID = 'austral_list';

  /**
   * __construct
   *
   * @param CsrfTokenManagerInterface|null $csrfTokenManager null when the CSRF protection is not enabled
   */
  public function __construct(
    private readonly ?CsrfTokenManagerInterface $csrfTokenManager = null,
  ) {
  }

  /**
   * {@inheritDoc}
   */
  public function getFunctions(): array
  {
    return [
      new TwigFunction('austral_list_csrf_token', $this->csrfToken(...)),
    ];
  }

  /**
   * csrfToken
   * The CSRF token of the lists, null when the CSRF protection is not enabled. Reading it starts the session.
   *
   * @return string|null
   */
  public function csrfToken(): ?string
  {
    return $this->csrfTokenManager?->getToken(self::CSRF_TOKEN_ID)->getValue();
  }
}
