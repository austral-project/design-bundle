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

namespace Austral\DesignBundle\Tests\Twig;

use Austral\DesignBundle\Twig\ListExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Security\Csrf\TokenStorage\SessionTokenStorage;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

/**
 * austral_list_csrf_token(): the CSRF token of the lists, null when the CSRF protection is not enabled.
 */
final class ListExtensionTest extends TestCase
{
  public function testTheTokenIsValidForTheIdOfTheLists(): void
  {
    $request = Request::create('/');
    $request->setSession(new Session(new MockArraySessionStorage()));
    $requestStack = new RequestStack();
    $requestStack->push($request);
    $manager = new CsrfTokenManager(null, new SessionTokenStorage($requestStack), '');

    $token = self::render(new ListExtension($manager), '{{ austral_list_csrf_token() }}');

    self::assertSame('austral_list', ListExtension::CSRF_TOKEN_ID);
    self::assertTrue($manager->isTokenValid(new CsrfToken('austral_list', $token)));
    self::assertFalse($manager->isTokenValid(new CsrfToken('another_id', $token)));
  }

  public function testTheTokenIsNullWithoutTheCsrfProtection(): void
  {
    self::assertSame('null', self::render(new ListExtension(), "{{ austral_list_csrf_token() is null ? 'null' : 'token' }}"));
  }

  private static function render(ListExtension $extension, string $template): string
  {
    $twig = new Environment(new ArrayLoader(['template' => $template]));
    $twig->addExtension($extension);

    return $twig->render('template');
  }
}
