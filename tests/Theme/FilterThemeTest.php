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
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormView;
use Twig\Environment;
use Twig\Markup;

/**
 * The filter theme of the design system (@AustralDesign/filter/austral-filter.html.twig) renders a view of the shape
 * built by FilterViewBuilder of austral/filter-bundle (contract in its README), here written by hand: design-bundle
 * does not depend on filter-bundle.
 */
final class FilterThemeTest extends KernelTestCase
{
  protected static function getKernelClass(): string
  {
    return DesignKernel::class;
  }

  /**
   * FrameworkBundle registers the ErrorHandler of Symfony (exception handler) when the kernel boots: it is removed
   * after the test, otherwise PHPUnit marks it as risky ("did not remove its own exception handlers").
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

  public function testTheFormOfTheFilters(): void
  {
    $xpath = $this->render(self::view(['form' => self::form(), 'preserved' => [['name' => 'sort', 'value' => 'title']]]));

    self::assertSame('austral-filter', $this->attribute($xpath, '//div[@id="pages-filter-default"]', 'class'));
    $open = '//div[@id="pages-filter-default"]/div[@class="austral-filter-bar"]/button[contains(@class, "austral-filter-open")]';
    self::assertSame('pages-filter-default-modal', $this->attribute($xpath, $open, 'data-modal-open'), 'The button opens the modal of the form.');
    self::assertSame('filter.title', trim($xpath->evaluate('string('.$open.'//span[@class="entitled"])')), 'No active value: no count.');
    $modal = '//div[@id="pages-filter-default"]/div[@id="pages-filter-default-modal"]';
    self::assertStringContainsString('modal-area right austral-filter-modal', (string) $this->attribute($xpath, $modal, 'class'));
    $form = $modal.'//form[@class="austral-filter-form"]';
    self::assertSame('/pages', $this->attribute($xpath, $form, 'action'));
    self::assertSame('get', strtolower((string) $this->attribute($xpath, $form, 'method')));
    self::assertSame('filter.title', trim($xpath->evaluate('string('.$form.'//h2)')), 'The title of the modal.');
    self::assertSame('title', $this->attribute($xpath, $form.'/input[@type="hidden"][@name="sort"]', 'value'));
    self::assertSame(1, $xpath->query($form.'//input[@name="filters[default][search]"]')->length, 'The fields are those of the FormView.');
    self::assertSame('submit', $this->attribute($xpath, $form.'//button[contains(@class, "austral-filter-submit")]', 'type'));
    self::assertSame(0, $xpath->query('//*[contains(@class, "austral-filter-clear")]')->length, 'No value: nothing to clear.');
    self::assertSame(0, $xpath->query('//ul[@class="austral-filter-active"]')->length);
  }

  public function testTheActiveValuesAreChips(): void
  {
    $xpath = $this->render(self::view([
      'form' => self::form(),
      'has_values' => true,
      'active' => [
        self::active('search', 'filter.search.label', 'hello', '/pages?remove=search'),
        self::active('status', false, ['draft', 'published'], '/pages?remove=status', true),
      ],
    ]));

    self::assertSame('/pages?clear', $this->attribute($xpath, '//a[contains(@class, "austral-filter-clear")]', 'href'));
    self::assertSame('filter.title (2)', trim($xpath->evaluate('string(//button[contains(@class, "austral-filter-open")]//span[@class="entitled"])')), 'The number of active values.');
    $item = '//div[@class="austral-filter-bar"]/ul[@class="austral-filter-active"]/li[contains(@class, "austral-filter-active-item--search")]';
    self::assertSame('filter.search.label', trim($xpath->evaluate('string('.$item.'/span[@class="austral-filter-active-label"])')));
    self::assertSame('hello', trim($xpath->evaluate('string('.$item.'/span[@class="austral-filter-active-value"])')));
    self::assertSame('/pages?remove=search', $this->attribute($xpath, $item.'/a[contains(@class, "austral-filter-active-remove")]', 'href'));

    $item = '//div[@class="austral-filter-bar"]/ul[@class="austral-filter-active"]/li[contains(@class, "austral-filter-active-item--status")]';
    self::assertSame(0, $xpath->query($item.'/span[@class="austral-filter-active-label"]')->length, 'No label.');
    self::assertSame('draft, published', trim($xpath->evaluate('string('.$item.'/span[@class="austral-filter-active-value"])')));
  }

  public function testTheValuesAreEscaped(): void
  {
    $html = self::twig()->render('@AustralDesign/filter/austral-filter.html.twig', ['filter' => self::view([
      'has_values' => true,
      'preserved' => [['name' => 'sort', 'value' => '"><script>alert(1)</script>']],
      'active' => [self::active('search', false, '<script>alert(2)</script>', '/pages?remove=search')],
    ])]);

    self::assertStringNotContainsString('<script>', $html);
  }

  public function testWithoutFormTheFieldsAreHtml(): void
  {
    // The block "fields" of Austral:Filter: HTML (a Markup, as a block captured by the component)
    $xpath = $this->render(self::view(), ['fields_html' => new Markup('<input type="search" name="filters[default][search]">', 'UTF-8')]);

    $form = '//div[@id="pages-filter-default-modal"]//form[@class="austral-filter-form"]';
    self::assertSame('get', $this->attribute($xpath, $form, 'method'));
    self::assertSame(1, $xpath->query($form.'/input[@name="filters[default][search]"]')->length);
  }

  public function testTheFormWithoutItsTitle(): void
  {
    // A page that renders the form under its own title (the column of the filters of the admin list)
    $html = self::twig()->createTemplate("{{ block('austral_filter_form', '@AustralDesign/filter/austral-filter.html.twig') }}")
      ->render(['filter' => self::view(['form' => self::form()]), 'title' => 'filter.title', 'domain' => null, 'filter_show_title' => false]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);
    $xpath = new \DOMXPath($document);

    self::assertSame(1, $xpath->query('//form[@class="austral-filter-form"]//input[@name="filters[default][search]"]')->length);
    self::assertSame(0, $xpath->query('//*[contains(@class, "austral-filter-title")]')->length, 'No title.');
    self::assertSame(0, $xpath->query('//*[contains(@class, "modal-area")]')->length, 'The form only, without modal.');
  }

  public function testTheComponentRendersTheTheme(): void
  {
    $html = self::twig()->createTemplate('<twig:Austral:Filter filter="{{ filter }}"><twig:block name="fields"><input type="search" name="q"></twig:block></twig:Austral:Filter>')
      ->render(['filter' => self::view()]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);
    $xpath = new \DOMXPath($document);

    self::assertSame(1, $xpath->query('//div[@id="pages-filter-default-modal"]//form[@class="austral-filter-form"]/input[@name="q"]')->length);
  }

  /**
   * @param array<string, mixed> $view
   * @param array<string, mixed> $context
   */
  private function render(array $view, array $context = []): \DOMXPath
  {
    $html = self::twig()->render('@AustralDesign/filter/austral-filter.html.twig', ['filter' => $view] + $context);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

    return new \DOMXPath($document);
  }

  private function attribute(\DOMXPath $xpath, string $query, string $name): ?string
  {
    $node = $xpath->query($query)->item(0);
    self::assertInstanceOf(\DOMElement::class, $node, "No element {$query}.");

    return $node->hasAttribute($name) ? $node->getAttribute($name) : null;
  }

  private static function twig(): Environment
  {
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);

    return $twig;
  }

  /**
   * The form of a group of filters, as filter-bundle builds it: a form "filters" with the group "default".
   */
  private static function form(): FormView
  {
    $factory = self::getContainer()->get('form.factory');
    self::assertInstanceOf(FormFactoryInterface::class, $factory);

    $form = $factory->createNamedBuilder('filters', FormType::class)
      ->add($factory->createNamedBuilder('default', FormType::class)->add('search', TextType::class, ['required' => false]))
      ->getForm();

    return $form->createView()['default'];
  }

  /**
   * @param array<string, mixed> $view
   *
   * @return array<string, mixed>
   */
  private static function view(array $view = []): array
  {
    return $view + [
      'name' => 'default',
      'id' => 'pages-filter-default',
      'label' => 'filter.title',
      'translation_domain' => null,
      'form' => null,
      'action' => '/pages',
      'preserved' => [],
      'active' => [],
      'has_values' => false,
      'clear_url' => '/pages?clear',
    ];
  }

  /**
   * @return array<string, mixed>
   */
  private static function active(string $filter, string|false $label, mixed $value, string $removeUrl, bool $translateValue = false): array
  {
    return [
      'filter' => $filter,
      'fields' => [$filter],
      'label' => $label,
      'label_parameters' => [],
      'value' => $value,
      'translate_value' => $translateValue,
      'remove_url' => $removeUrl,
    ];
  }
}
