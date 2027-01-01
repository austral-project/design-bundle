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
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormRenderer;
use Twig\Environment;

/**
 * The challenge of the antispam protection of form-bundle (block austral_antispam_challenge of the form theme), from its
 * view contract given here: design-bundle does not depend on form-bundle. The texts are those of form-bundle (domain
 * austral, form.antispam.*): without it, their keys.
 */
final class AntispamThemeTest extends KernelTestCase
{
  /**
   * {@inheritDoc}
   */
  protected static function getKernelClass(): string
  {
    return DesignKernel::class;
  }

  /**
   * FrameworkBundle registers the ErrorHandler of Symfony when the kernel boots: it is removed after the test, as in
   * FormThemeTest.
   *
   * @return void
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

  /**
   * What the script of form-bundle reads, and nothing shown.
   *
   * @return void
   */
  public function testInvisible(): void
  {
    $xpath = $this->render(['display' => 'invisible']);

    $element = $this->element($xpath, '//austral-antispam');
    self::assertSame('contact_antispam', $element->getAttribute('id'));
    self::assertSame('idle', $element->getAttribute('data-state'));
    self::assertSame('invisible', $element->getAttribute('data-display'));
    self::assertSame('/challenge', $element->getAttribute('data-challenge-url'));
    self::assertSame('signed', $element->getAttribute('data-token'));

    $solution = $this->element($xpath, '//austral-antispam//input[@data-antispam-solution]');
    self::assertSame('hidden', $solution->getAttribute('type'));
    self::assertSame('contact[_antispam_solution]', $solution->getAttribute('name'));
    self::assertSame('', $solution->getAttribute('value'));

    self::assertSame(1, $xpath->query('//input')->length, 'No checkbox; the token and the honeypot are rendered by form-bundle.');
    self::assertStringContainsString('form.antispam.noscript', $this->element($xpath, '//noscript')->textContent);
  }

  /**
   * One message for each state, hidden until the script shows it, in the zone read by the screen readers. The attribute
   * hidden is not on the Austral:Status, whose display would show it.
   *
   * @return void
   */
  public function testTheMessages(): void
  {
    $xpath = $this->render(['display' => 'invisible']);

    $status = $this->element($xpath, '//austral-antispam//*[@data-antispam-status]');
    self::assertSame('status', $status->getAttribute('role'));
    self::assertSame('polite', $status->getAttribute('aria-live'));
    self::assertFalse($status->hasAttribute('hidden'));

    self::assertSame(4, $xpath->query('//*[@data-antispam-message]')->length);
    foreach (['running' => 'info', 'verified' => 'success', 'error' => 'error', 'required' => 'error'] as $message => $color)
    {
      $query = "//*[@data-antispam-status]/*[@data-antispam-message=\"{$message}\"][@hidden]";
      $badge = $this->element($xpath, $query."/*[contains(concat(' ', @class, ' '), ' status-{$color} ')]");
      self::assertFalse($badge->hasAttribute('hidden'));
      self::assertStringContainsString("form.antispam.{$message}", $badge->textContent);
      self::assertSame(1, $xpath->query($query.'//*[@aria-hidden="true"]//svg')->length, 'Its picto, not read.');
    }
  }

  /**
   * The checkbox of the design system, in a row out of a list: not submitted, described by the message of the moment.
   *
   * @return void
   */
  public function testCheckbox(): void
  {
    $xpath = $this->render(['display' => 'checkbox']);

    self::assertSame('checkbox', $this->element($xpath, '//austral-antispam')->getAttribute('data-display'));
    $checkbox = $this->element($xpath, '//div[contains(concat(" ", @class, " "), " field-row-checkbox ")]//div[contains(concat(" ", @class, " "), " field-checkbox ")]/input[@type="checkbox"][@data-antispam-checkbox]');
    self::assertSame('', $checkbox->getAttribute('name'), 'Not submitted.');
    self::assertFalse($checkbox->hasAttribute('checked'));
    self::assertFalse($checkbox->hasAttribute('autocomplete'), 'Not valid on a checkbox.');
    self::assertSame('form.antispam.checkbox', trim($xpath->evaluate("string(//label[@for=\"{$checkbox->getAttribute('id')}\"])")));
    self::assertSame($this->element($xpath, '//*[@role="status"]')->getAttribute('id'), $checkbox->getAttribute('aria-describedby'));
    self::assertSame(0, $xpath->query('//li')->length, 'Rendered by form_rest, out of the lists of rows.');

    $ids = [];
    foreach ($xpath->query('//@id') as $id)
    {
      $ids[] = $id->nodeValue;
    }
    self::assertSame(array_unique($ids), $ids);
  }

  /**
   * The name of a form can come from the application.
   *
   * @return void
   */
  public function testTheValuesAreEscaped(): void
  {
    $hostile = '"><script>alert(1)</script>';
    $xpath = $this->render([
      'display' => 'checkbox',
      'token' => ['id' => 'token', 'name' => 'token', 'value' => $hostile],
      'solution' => ['id' => $hostile, 'name' => $hostile],
      'provider' => ['challenge_url' => $hostile],
    ], $hostile);

    self::assertSame(0, $xpath->query('//script')->length);
    $element = $this->element($xpath, '//austral-antispam');
    self::assertSame($hostile, $element->getAttribute('id'));
    self::assertSame($hostile, $element->getAttribute('data-token'));
    self::assertSame($hostile, $element->getAttribute('data-challenge-url'));
    self::assertSame($hostile, $this->element($xpath, '//input[@data-antispam-solution]')->getAttribute('name'));
  }

  /**
   * The block rendered as the widget of form-bundle does, on its child view "antispam".
   *
   * @param array<string, mixed> $antispam
   * @param string               $id
   *
   * @return \DOMXPath
   */
  private function render(array $antispam, string $id = 'contact_antispam'): \DOMXPath
  {
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);
    $view = $factory->createNamed('antispam', FormType::class, null, ['block_prefix' => 'austral_antispam', 'compound' => false])->createView();
    $view->vars['id'] = $id;
    $view->vars['antispam'] = $antispam + [
      'token' => ['id' => 'contact_antispam_antispam_token', 'name' => 'contact[_antispam_token]', 'value' => 'signed'],
      'honeypot' => ['id' => 'contact_antispam_website_url', 'name' => 'contact[website_url]'],
      'solution' => ['id' => 'contact_antispam_antispam_solution', 'name' => 'contact[_antispam_solution]'],
      'provider' => ['challenge_url' => '/challenge'],
    ];

    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    $renderer = $twig->getRuntime(FormRenderer::class);
    $renderer->setTheme($view, ['@AustralDesign/form/austral-layout.html.twig']);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$renderer->searchAndRenderBlock($view, 'challenge').'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

    return new \DOMXPath($document);
  }

  /**
   * The only element of the query.
   *
   * @param \DOMXPath $xpath
   * @param string    $query
   *
   * @return \DOMElement
   */
  private function element(\DOMXPath $xpath, string $query): \DOMElement
  {
    $nodes = $xpath->query($query);
    self::assertSame(1, $nodes->length, $query);
    $element = $nodes->item(0);
    self::assertInstanceOf(\DOMElement::class, $element);

    return $element;
  }
}
