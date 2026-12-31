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
use Austral\DesignBundle\Twig\Components\Form\Form;
use Austral\DesignBundle\Twig\Components\Form\Label;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Twig\Environment;

/**
 * Austral Form Component Test.
 *
 * Austral:Form: the label of its button is translated. Austral:Form:Label: its text is escaped, once.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(Form::class)]
#[CoversClass(Label::class)]
final class FormComponentTest extends KernelTestCase
{
  /**
   * {@inheritDoc}
   */
  protected static function getKernelClass(): string
  {
    return DesignKernel::class;
  }

  /**
   * tearDown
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
   * testTheDefaultLabelOfTheButtonIsTranslated
   *
   * @return void
   */
  public function testTheDefaultLabelOfTheButtonIsTranslated(): void
  {
    self::assertStringContainsString('<span class="entitled">Save</span>', $this->renderForm('<twig:Austral:Form form="{{ form }}"/>', 'en'));
    self::assertStringContainsString('<span class="entitled">Enregistrer</span>', $this->renderForm('<twig:Austral:Form form="{{ form }}"/>', 'fr'));
    self::assertStringContainsString('<span class="entitled">Send</span>', $this->renderForm('<twig:Austral:Form form="{{ form }}" buttonEntitled="Send"/>', 'en'), 'The label given.');
  }

  /**
   * testTheTextOfALabelIsEscapedOnce
   *
   * @return void
   */
  public function testTheTextOfALabelIsEscapedOnce(): void
  {
    $label = '<label for="title">&lt;b&gt;Salt &amp; pepper&lt;/b&gt;</label>';

    self::assertSame($label, $this->renderLabel('<twig:Austral:Form:Label entitled="{{ text }}" for="title"/>'));
    self::assertSame($label, $this->renderLabel('<twig:Austral:Form:Label entitled="{{ text|e }}" for="title"/>'), 'A text already escaped is not escaped again.');
    self::assertStringContainsString($label, str_replace(' id="title"', '', $this->renderLabel('<twig:Austral:Form:Fields:ChoiceList type="checkbox" choices="{{ [{id: \'title\', name: \'title\', value: \'1\', label: text, disabled: false}] }}"/>')), 'The label of a choice.');
  }

  /**
   * testTheLabelsOfTheChoicesNameTheirInputs
   *
   * @return void
   */
  public function testTheLabelsOfTheChoicesNameTheirInputs(): void
  {
    foreach (['Switcher' => 'theme="solid"', 'ChoiceList' => 'type="radio"'] as $component => $attribute)
    {
      $html = $this->renderLabel('<twig:Austral:Form:Fields:'.$component.' '.$attribute.' choices="{{ [{id: \'theme-auto\', name: \'theme\', value: \'auto\', label: text, disabled: false}, {id: \'theme-dark\', name: \'theme\', value: \'dark\', label: text, disabled: false}] }}"/>');

      foreach (['theme-auto', 'theme-dark'] as $id)
      {
        self::assertSame(1, substr_count($html, "<label for=\"{$id}\">"), "{$component}: the label of {$id}.");
        self::assertSame(1, substr_count($html, " id=\"{$id}\""), "{$component}: the id {$id} once, on the input.");
      }
    }
  }

  /**
   * renderForm
   *
   * @param string $template
   * @param string $locale
   *
   * @return string
   */
  private function renderForm(string $template, string $locale): string
  {
    $translator = self::getContainer()->get('translator');
    self::assertInstanceOf(LocaleAwareInterface::class, $translator);
    $translator->setLocale($locale);
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);

    return $this->twig()->createTemplate($template)->render(['form' => $factory->create()->createView()]);
  }

  /**
   * renderLabel
   *
   * @param string $template
   *
   * @return string
   */
  private function renderLabel(string $template): string
  {
    return trim((string) preg_replace('/\s+/', ' ', $this->twig()->createTemplate($template)->render(['text' => '<b>Salt & pepper</b>'])));
  }

  /**
   * twig
   *
   * @return Environment
   */
  private function twig(): Environment
  {
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);

    return $twig;
  }
}
