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

namespace Austral\DesignBundle\Tests\Theme;

use Austral\DesignBundle\Tests\Fixtures\DesignKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Twig\Environment;

/**
 * The notifications of the page (@AustralDesign/components/notification/notifications.html.twig): one notification by
 * flash message, in the status of its type, with a translated close button; the stack is always rendered (it also
 * receives the notifications of the scripts).
 */
final class NotificationsTemplateTest extends KernelTestCase
{
  protected static function getKernelClass(): string
  {
    return DesignKernel::class;
  }

  /**
   * FrameworkBundle registers the ErrorHandler of Symfony when the kernel boots: it is removed after the test, as in
   * ConfirmModalTest.
   */
  protected function tearDown(): void
  {
    parent::tearDown();
    while (true)
    {
      $handler = set_exception_handler(null);
      restore_exception_handler();
      if (!\is_array($handler) || !$handler[0] instanceof ErrorHandler)
      {
        break;
      }
      restore_exception_handler();
    }
  }

  public function testOneNotificationByMessageInTheStatusOfItsType(): void
  {
    $xpath = $this->render(['flashes' => [
      'success' => ['Saved.', 'Sent.'],
      'notice' => ['Note.'],
      'danger' => ['Danger.'],
      'error' => ['Invalid.'],
      'custom' => ['Other.'],
    ]]);

    self::assertSame(1, $xpath->query('//div[@data-notifications]')->length);
    self::assertSame(2, $xpath->query('//div[@data-notification="success"][@role="status"]')->length);
    self::assertSame(2, $xpath->query('//div[@data-notification="info"][@role="status"]')->length, 'notice and an unknown type are info.');
    self::assertSame(2, $xpath->query('//div[@data-notification="error"][@role="alert"]')->length, 'danger is error.');
    self::assertSame('Saved.', trim($xpath->evaluate('string((//div[@data-notification]//p[contains(@class, "notification-text")])[1])')));
    self::assertSame(1, $xpath->query('//div[contains(@class, "notification-error")]//p[.="Invalid."]')->length);
  }

  public function testTheMessagesAreEscaped(): void
  {
    $xpath = $this->render(['flashes' => ['success' => ['<script>alert(1)</script>']]]);

    self::assertSame(0, $xpath->query('//div[@data-notification]//script')->length);
    self::assertSame('<script>alert(1)</script>', trim($xpath->evaluate('string(//p[contains(@class, "notification-text")])')));
  }

  public function testTheCloseButtonIsTranslated(): void
  {
    $xpath = $this->render(['flashes' => ['success' => ['Enregistré.']]], 'fr');

    self::assertSame('Fermer', $xpath->evaluate('string(//button[@data-notification-close]/@aria-label)'));
    self::assertSame('Fermer', $xpath->evaluate('string(//div[@data-notifications]/@data-notifications-close)'), 'Label of the notifications of the scripts.');
  }

  public function testWithoutMessageTheStackIsEmpty(): void
  {
    $xpath = $this->render([]);

    self::assertSame(1, $xpath->query('//div[@data-notifications]')->length);
    self::assertSame(0, $xpath->query('//div[@data-notification]')->length);
  }

  /**
   * @param array<string, mixed> $variables
   */
  private function render(array $variables, string $locale = 'en'): \DOMXPath
  {
    $container = self::getContainer();
    $translator = $container->get('translator');
    self::assertInstanceOf(LocaleAwareInterface::class, $translator);
    $translator->setLocale($locale);
    $twig = $container->get('twig');
    self::assertInstanceOf(Environment::class, $twig);

    $html = $twig->render('@AustralDesign/components/notification/notifications.html.twig', $variables);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

    return new \DOMXPath($document);
  }
}
