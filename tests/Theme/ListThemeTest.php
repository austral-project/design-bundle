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
use Twig\Environment;

/**
 * The list theme of the design system (@AustralDesign/list/austral-list.html.twig) renders a view of the shape built
 * by ListViewBuilder of austral/list-bundle (contract in its README), here written by hand: design-bundle does not
 * depend on list-bundle.
 */
final class ListThemeTest extends KernelTestCase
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

  public function testTheTableLayout(): void
  {
    $xpath = $this->render(self::view([
      'headers' => [self::header('title', ['size' => 'col--6', 'align' => 'right', 'attr' => ['scope' => 'col']]), self::header('date', ['label' => false])],
      'rows' => [self::row('1', [self::cell('title', 'Hello', ['size' => 'col--6', 'align' => 'right', 'class' => 'strong']), self::cell('date', '25/11/2026', ['widget' => 'date', 'vars' => ['datetime' => '2026-11-25']])], [
        'url' => '/edit/1',
        'actions' => [self::action('edit', ['url' => '/edit/1', 'picto' => 'austral-picto/edit'])],
      ])],
      'actions' => [self::action('create', ['url' => '/create', 'picto' => 'austral-picto/plus']), self::action('export', ['url' => '/export'])],
      'has_row_actions' => true,
    ]));

    self::assertSame('austral-list austral-list--table', $this->attribute($xpath, '//div[@id="articles"]', 'class'));
    self::assertSame(1, $xpath->query('//div[@class="austral-list-table-container"]/table[@class="austral-list-table"]')->length);
    self::assertSame('fields.title.entitled', trim($xpath->evaluate('string(//thead/tr/th[1])')));
    self::assertSame('austral-list-header austral-list-header--title col--6 col--align-right', $this->attribute($xpath, '//thead/tr/th[1]', 'class'));
    self::assertSame('col', $this->attribute($xpath, '//thead/tr/th[1]', 'scope'));
    self::assertSame('', trim($xpath->evaluate('string(//thead/tr/th[2])')));
    self::assertSame('list.actions', trim($xpath->evaluate('string(//thead/tr/th[3]/span[@class="visually-hidden"])')), 'The column of the actions is named for the screen readers.');

    $row = '//tbody/tr[@id="articles-row-1"]';
    self::assertSame('austral-list-row austral-list-row--depth-0 has-link', $this->attribute($xpath, $row, 'class'));
    self::assertSame('', $this->attribute($xpath, $row, 'data-reload-trigger'), 'The row opens its URL with the ReloadTrigger module.');
    self::assertSame('{"pathUrl":"\\/edit\\/1"}', $this->attribute($xpath, $row, 'data-reload-trigger-options'));
    self::assertSame('austral-list-cell austral-list-cell--value col--6 col--align-right strong', $this->attribute($xpath, '//td[@id="articles-title-1"]', 'class'));
    self::assertSame('Hello', trim($xpath->evaluate('string(//td[@id="articles-title-1"])')));
    self::assertSame('2026-11-25', $this->attribute($xpath, '//td[@id="articles-date-1"]/time', 'datetime'));
  }

  public function testTheActionsAreButtonsOfTheDesignSystem(): void
  {
    $xpath = $this->render(self::view([
      'rows' => [self::row('1', [self::cell('title', 'Hello')], ['actions' => [
        self::action('edit', ['url' => '/edit/1', 'picto' => 'austral-picto/edit']),
        self::action('more', ['url' => null, 'tag' => 'button', 'actions' => [self::action('delete', ['url' => '/delete/1'])]]),
      ]])],
      'actions' => [self::action('create', ['url' => '/create', 'picto' => 'austral-picto/plus']), self::action('export', ['url' => '/export'])],
      'has_row_actions' => true,
    ]));

    self::assertSame(0, $xpath->query('//a[@href="/create"] | //a[@href="/export"]')->length, 'The list does not render the actions of the list.');

    // The actions of the list, rendered by the page with the block austral_list_actions: an Austral:Buttons
    $html = self::twig()->createTemplate("{{ block('austral_list_actions', '@AustralDesign/list/austral-list.html.twig') }}")->render([
      'actions' => [self::action('create', ['url' => '/create', 'picto' => 'austral-picto/plus']), self::action('export', ['url' => '/export'])],
      'place' => 'toolbar',
      'list' => self::view([]),
      'domain' => null,
    ]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);
    $toolbar = '//body/div[contains(@class, "buttons-area")]/div[@class="buttons-content"]';
    $toolbarXpath = new \DOMXPath($document);
    self::assertStringContainsString('theme-solid', $this->attribute($toolbarXpath, $toolbar.'/a[@href="/create"]', 'class'), 'The first action is solid.');
    self::assertStringContainsString('theme-outline', $this->attribute($toolbarXpath, $toolbar.'/a[@href="/export"]', 'class'));
    self::assertSame(1, $toolbarXpath->query($toolbar.'/a[@href="/create"]//span[contains(@class, "picto")]/svg')->length, 'The picto of the action (austral-picto/plus).');
    self::assertStringContainsString('color-primary', $this->attribute($toolbarXpath, $toolbar.'/a[@href="/create"]', 'class'), 'The primary color without color of the action.');

    // The actions of a row: one button and its toast, whatever the number of actions
    $actions = '//tr[@id="articles-row-1"]/td[@class="austral-list-actions"]/div[contains(@class, "buttons-area")]/div[@class="buttons-content"]';
    self::assertSame(1, $xpath->query($actions.'/*')->length, 'One element on the row: the group.');
    $group = $actions.'/div[@class="austral-list-action-group"]';
    self::assertSame('#articles-row-1-actions', $this->attribute($xpath, $group.'/button', 'data-toast-container'));
    self::assertStringContainsString('hide-entitled', $this->attribute($xpath, $group.'/button', 'class'), 'The picto, the label for the screen readers.');
    self::assertSame('list.actions', trim($xpath->evaluate('string('.$group.'/button//span[@class="entitled"])')));
    self::assertSame('list.actions', $this->attribute($xpath, $group.'/button', 'aria-label'), 'The picto only: the label as aria-label.');
    $menu = $group.'/div[@id="articles-row-1-actions"][contains(@class, "toast-container")]/div[contains(@class, "buttons-area")][contains(@class, "columns")]/div[@class="buttons-content"]';
    $edit = $menu.'/a[@href="/edit/1"]';
    self::assertStringContainsString('austral-list-action--edit', $this->attribute($xpath, $edit, 'class'), 'The actions of the row are in the menu, in a column.');
    self::assertStringNotContainsString('hide-entitled', $this->attribute($xpath, $edit, 'class'), 'In the menu: the label.');
    self::assertSame('#articles-row-1-more', $this->attribute($xpath, $menu.'/div[@class="austral-list-action-group"]/button', 'data-toast-container'), 'A group of the row stays a group, in the menu.');
    self::assertSame(1, $xpath->query($menu.'//div[@id="articles-row-1-more"]//a[@href="/delete/1"]')->length);
    self::assertSame(0, $xpath->query($actions.'//a[@id] | '.$actions.'//button[@id]')->length, 'No id generated by Austral:Button on the rows.');
  }

  public function testTheThemeAndTheColorOfAnAction(): void
  {
    $html = self::twig()->createTemplate("{{ block('austral_list_actions', '@AustralDesign/list/austral-list.html.twig') }}")->render([
      'actions' => [
        self::action('create', ['url' => '/create', 'theme' => 'ghost', 'color' => 'tertiary']),
        self::action('export', ['url' => '/export', 'theme' => 'solid']),
      ],
      'place' => 'toolbar',
      'list' => self::view([]),
      'domain' => null,
    ]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);
    $xpath = new \DOMXPath($document);
    $toolbar = '//body/div[contains(@class, "buttons-area")]/div[@class="buttons-content"]';

    $create = (string) $this->attribute($xpath, $toolbar.'/a[@href="/create"]', 'class');
    self::assertStringContainsString('theme-ghost', $create, 'The theme of the action wins over the theme of its place.');
    self::assertStringContainsString('color-tertiary', $create);
    self::assertStringContainsString('theme-solid', (string) $this->attribute($xpath, $toolbar.'/a[@href="/export"]', 'class'), 'Not outline as the second action of the toolbar.');
  }

  public function testAnInternalLinkIsLoadedByTheReloadTriggerAndOnlyTargetBlankOpensInANewTab(): void
  {
    $html = self::twig()->createTemplate("{{ block('austral_list_actions', '@AustralDesign/list/austral-list.html.twig') }}")->render([
      'actions' => [
        self::action('create', ['url' => '/create']),
        self::action('website', ['url' => 'https://austral.dev', 'is_internal' => false]),
        self::action('preview', ['url' => '/preview/1', 'target' => '_blank']),
        self::action('forced', ['url' => '/preview/2', 'is_internal' => true, 'target' => '_blank']),
        self::action('docs', ['url' => 'https://docs.austral.dev', 'is_internal' => false, 'target' => 'austral-docs']),
      ],
      'place' => 'toolbar',
      'list' => self::view([]),
      'domain' => null,
    ]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);
    $xpath = new \DOMXPath($document);

    self::assertSame(1, $xpath->query('//a[@href="/create"][@data-reload-trigger]')->length, 'Internal by default: loaded by the ReloadTrigger module.');
    self::assertSame(0, $xpath->query('//a[@href="/create"][@target]')->length);
    self::assertSame(1, $xpath->query('//a[@href="https://austral.dev"][not(@target)][not(@data-reload-trigger)]')->length, 'is_internal false: a normal link, in the same tab.');
    self::assertSame(1, $xpath->query('//a[@href="/preview/1"][@target="_blank"][not(@data-reload-trigger)]')->length, 'A target: a normal link with its target.');
    self::assertSame(1, $xpath->query('//a[@href="/preview/2"][@target="_blank"][not(@data-reload-trigger)]')->length, 'Target _blank wins over is_internal true.');
    self::assertSame(1, $xpath->query('//a[@href="https://docs.austral.dev"][@target="austral-docs"][not(@data-reload-trigger)]')->length, 'is_internal false keeps another target.');

    // A new window is said to the screen readers: aria-label and title "label (new window)", the visible label unchanged
    self::assertSame('actions.preview (new window)', $this->attribute($xpath, '//a[@href="/preview/1"]', 'aria-label'));
    self::assertSame('actions.preview (new window)', $this->attribute($xpath, '//a[@href="/preview/1"]', 'title'));
    self::assertSame('actions.preview', trim($xpath->evaluate('string(//a[@href="/preview/1"]//span[@class="entitled"])')));
    self::assertSame('noopener', $this->attribute($xpath, '//a[@href="/preview/1"]', 'rel'));
    self::assertNull($this->attribute($xpath, '//a[@href="/create"]', 'aria-label'), 'A link in the same window: its label, no aria-label.');
    self::assertSame('actions.create', $this->attribute($xpath, '//a[@href="/create"]', 'title'));
    self::assertNull($this->attribute($xpath, '//a[@href="https://docs.austral.dev"]', 'aria-label'), 'Another target is not a new window.');
  }

  public function testTheSwitchAndTheChoices(): void
  {
    $xpath = $this->render(self::view([
      'rows' => [self::row('1', [
        self::cell('enabled', 1, ['widget' => 'switch', 'vars' => [
          'checked' => true, 'on_url' => '/enabled/1/1', 'off_url' => '/enabled/1/0', 'on_label' => 'switch.value.1', 'off_label' => 'switch.value.0',
          'show_label' => false, 'title' => null, 'style' => '--form-toggle-indicator-color-checked: green;',
        ]]),
        self::cell('status', 'published', ['widget' => 'choices', 'vars' => ['granted' => true, 'current_label' => 'Published', 'choices' => [
          ['value' => 'draft', 'label' => 'Draft', 'picto' => null, 'class' => null, 'style' => null, 'url' => '/status/1/draft', 'current' => false],
          ['value' => 'published', 'label' => 'Published', 'picto' => 'austral-picto/check', 'class' => null, 'style' => null, 'url' => '/status/1/published', 'current' => true],
        ]]]),
      ])],
    ]));

    // The switch: the component Austral:Form:Fields:Toggle, role switch, the URL of the other value for list-switch.js
    $switch = '//td[@id="articles-enabled-1"]/div[@class="austral-list-toggle"]';
    self::assertSame(1, $xpath->query($switch)->length);
    $toggle = $switch.'/div[contains(@class, "field-toggle")][@data-field-toggle]';
    self::assertSame('--form-toggle-indicator-color-checked: green;', $this->attribute($xpath, $toggle, 'style'), 'The colors of the SwitchColumn.');
    self::assertSame(1, $xpath->query($toggle.'/div[@class="toggle-button-content"]/span[@class="toggle-button"]/span[@class="indicator"]')->length, 'The toggle of the forms.');
    $input = $toggle.'/input[@type="checkbox"][@id="articles-enabled-1-switch"]';
    self::assertSame('switch', $this->attribute($xpath, $input, 'role'));
    self::assertSame('checked', $this->attribute($xpath, $input, 'checked'), 'Checked: the value of the row.');
    self::assertNull($this->attribute($xpath, $input, 'disabled'));
    self::assertSame('/enabled/1/0', $this->attribute($xpath, $input, 'data-list-switch'), 'The URL of the other value.');
    self::assertSame('switch.value.1', $xpath->evaluate('string('.$switch.'/label[@for="articles-enabled-1-switch"][@class="visually-hidden"])'), 'Its label, visually hidden.');

    // The choices: Austral:Buttons, the current one in the current state of the button
    $link = '//td[@id="articles-status-1"]//li[@class="austral-list-choice"]/a';
    self::assertSame('/status/1/draft', $this->attribute($xpath, $link, 'href'));
    self::assertStringContainsString('theme-link', (string) $this->attribute($xpath, $link, 'class'));
    self::assertSame('', $this->attribute($xpath, $link, 'data-reload-trigger'), 'An internal link: loaded by the ReloadTrigger module.');
    self::assertSame('Draft', trim($xpath->evaluate('string('.$link.'//span[@class="entitled"])')));
    $current = '//td[@id="articles-status-1"]//li[@class="austral-list-choice is-current"]/span[@aria-current="true"]';
    self::assertSame(1, $xpath->query($current.'[contains(concat(" ", @class, " "), " current ")][contains(@class, "theme-link")]')->length, 'The current state of Austral:Button.');
    self::assertNull($this->attribute($xpath, $current, 'data-reload-trigger'));
    self::assertSame('Published', trim($xpath->evaluate('string('.$current.'//span[@class="entitled"])')));
    self::assertSame(1, $xpath->query($current.'//span[contains(@class, "picto")]/svg')->length, 'The picto of the choice (austral-picto/check).');
    self::assertSame(0, $xpath->query($link.'//span[contains(@class, "picto")]')->length, 'No picto: none rendered.');
  }

  public function testASwitchWithoutUrlIsDisabledAndAChoiceWithoutUrlToo(): void
  {
    $xpath = $this->render(self::view([
      'rows' => [self::row('1', [
        self::cell('enabled', 0, ['widget' => 'switch', 'vars' => [
          'checked' => false, 'on_url' => null, 'off_url' => '/enabled/1/0', 'on_label' => 'switch.value.1', 'off_label' => 'switch.value.0',
          'show_label' => true, 'title' => 'Enabled', 'style' => null,
        ]]),
        self::cell('status', 'published', ['widget' => 'choices', 'vars' => ['granted' => true, 'current_label' => 'Published', 'choices' => [
          ['value' => 'draft', 'label' => 'Draft', 'picto' => null, 'class' => null, 'style' => null, 'url' => '/status/1/draft', 'current' => false],
          ['value' => 'archived', 'label' => 'Archived', 'picto' => null, 'class' => null, 'style' => null, 'url' => null, 'current' => false],
        ]]]),
      ])],
    ]));

    $switch = '//td[@id="articles-enabled-1"]/div[@class="austral-list-toggle is-disabled"]';
    self::assertSame('Enabled', $this->attribute($xpath, $switch, 'title'));
    $input = $switch.'//input[@id="articles-enabled-1-switch"]';
    self::assertNull($this->attribute($xpath, $input, 'checked'));
    self::assertNotNull($this->attribute($xpath, $input, 'disabled'), 'No URL: disabled.');
    self::assertNull($this->attribute($xpath, $input, 'data-list-switch'));
    self::assertNull($this->attribute($xpath, $switch.'/div[contains(@class, "field-toggle")]', 'style'));
    self::assertSame('switch.value.0', $xpath->evaluate('string('.$switch.'/label[@for="articles-enabled-1-switch"][@class="austral-list-switch-label"])'), 'Its label, shown.');

    $disabled = '//td[@id="articles-status-1"]//li[@class="austral-list-choice"]/span[contains(@class, "button")]';
    self::assertSame('true', $this->attribute($xpath, $disabled, 'aria-disabled'), 'A choice without URL: a disabled span.');
    self::assertSame('Archived', trim($xpath->evaluate('string('.$disabled.'//span[@class="entitled"])')));
  }

  public function testTheListLayoutWithChildren(): void
  {
    $child = self::row('2', [self::cell('title', 'Child', ['id' => 'articles-title-2'])], ['depth' => 1]);
    $xpath = $this->render(self::view([
      'layout' => 'list',
      'rows' => [self::row('1', [self::cell('title', 'Parent')], ['children' => [$child]])],
    ]));

    self::assertSame('austral-list austral-list--list', $this->attribute($xpath, '//div[@id="articles"]', 'class'));
    self::assertSame('austral-list-row austral-list-row--depth-0 has-children', $this->attribute($xpath, '//ol[@class="austral-list-items"]/li[@id="articles-row-1"]', 'class'));
    self::assertSame('Child', trim($xpath->evaluate('string(//li[@id="articles-row-1"]/ol[@class="austral-list-children"]/li[@id="articles-row-2"]//div[@id="articles-title-2"])')));
  }

  public function testTheAttributesOfTheElementOfTheRows(): void
  {
    $attr = ['data-sortable' => '', 'data-sortable-handle' => '.handle', 'data-sortable-form' => '#sort'];
    $xpath = $this->render(self::view(['body_attr' => $attr, 'rows' => [self::row('1', [self::cell('title', 'Hello')])]]));
    self::assertSame('.handle', $this->attribute($xpath, '//table/tbody[@data-sortable=""]', 'data-sortable-handle'), 'On the <tbody>: its rows are sortable.');
    self::assertSame('#sort', $this->attribute($xpath, '//table/tbody', 'data-sortable-form'));

    $xpath = $this->render(self::view(['layout' => 'list', 'body_attr' => $attr, 'rows' => [self::row('1', [self::cell('title', 'Hello')])]]));
    self::assertSame('.handle', $this->attribute($xpath, '//ol[@class="austral-list-items"][@data-sortable=""]', 'data-sortable-handle'), 'On the <ol> of the layout list.');

    $xpath = $this->render(self::view(['rows' => [self::row('1', [self::cell('title', 'Hello')])]]));
    self::assertSame(0, $xpath->query('//tbody[@data-sortable]')->length, 'Nothing without body_attr.');
  }

  public function testTheEmptyState(): void
  {
    $xpath = $this->render(self::view(['rows' => []]));

    self::assertSame(1, $xpath->query('//div[@class="austral-list-empty"]/span[contains(@class, "picto")]/svg')->length);
    self::assertStringContainsString('list.empty', $xpath->evaluate('string(//div[@class="austral-list-empty"])'));
    self::assertSame(0, $xpath->query('//table')->length);
    self::assertSame(0, $this->render(self::view(['rows' => [], 'empty_message' => false]))->query('//div[@class="austral-list-empty"]')->length);
  }

  public function testThePaginationIsAustralPagination(): void
  {
    $pages = array_map(static fn (int $page): array => ['number' => $page, 'url' => "/list?p={$page}", 'current' => 1 === $page], [1, 2, 3]);
    $xpath = $this->render(self::view([
      'rows' => [self::row('1', [self::cell('title', 'Hello')])],
      'pagination' => ['page' => 1, 'per_page' => 1, 'total' => 3, 'nb_pages' => 3, 'first_url' => null, 'previous_url' => null, 'next_url' => '/list?p=2', 'last_url' => '/list?p=3', 'pages' => $pages],
    ]));

    $nav = '//nav[contains(@class, "pager-container")]';
    self::assertSame(1, $xpath->query($nav.'//li[@class="page-choice"][1]/span[@aria-disabled]')->length, 'No previous page: a disabled span.');
    self::assertSame(1, $xpath->query($nav.'//a[@href="/list?p=2"]')->length, 'The next page: the URL of the view.');
    self::assertSame('["\/list?p=1","\/list?p=2","\/list?p=3"]', $this->attribute($xpath, $nav.'//select', 'data-pagination-urls'), 'The select goes to the URL of the chosen page.');
    self::assertSame('articles-pagination-bottom', $this->attribute($xpath, $nav.'//select', 'id'));
  }

  public function testTheAttributesAreEscaped(): void
  {
    $xpath = $this->render(self::view([
      'rows' => [self::row('1', [self::cell('title', '<b>Hello</b>')], ['attr' => [
        'data-title' => '"quoted" <tag>',
        'data-json' => ['a' => 1],
        'hidden' => true,
        'data-none' => null,
        'data-off' => false,
      ]])],
    ]));

    $row = '//tr[@id="articles-row-1"]';
    self::assertSame('"quoted" <tag>', $this->attribute($xpath, $row, 'data-title'));
    self::assertSame('{"a":1}', $this->attribute($xpath, $row, 'data-json'));
    self::assertSame('', $this->attribute($xpath, $row, 'hidden'), 'true: the name only (null when the attribute is absent).');
    self::assertNull($xpath->query($row)->item(0)?->attributes?->getNamedItem('data-none'));
    self::assertNull($xpath->query($row)->item(0)?->attributes?->getNamedItem('data-off'));
    self::assertSame('<b>Hello</b>', trim($xpath->evaluate('string(//td[@id="articles-title-1"])')), 'The values are escaped.');
  }

  public function testTheComponentRendersTheTheme(): void
  {
    $html = self::twig()->createTemplate("{{ component('Austral:List', {list: view}) }}")->render(['view' => self::view(['rows' => []])]);

    self::assertStringContainsString('<div id="articles" class="austral-list austral-list--table"', $html);
  }

  /**
   * @param array<string, mixed> $view
   */
  private function render(array $view): \DOMXPath
  {
    $html = self::twig()->render('@AustralDesign/list/austral-list.html.twig', ['list' => $view]);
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
   * @param array<string, mixed> $view
   *
   * @return array<string, mixed>
   */
  private static function view(array $view): array
  {
    return $view + [
      'name' => 'articles',
      'layout' => 'table',
      'translation_domain' => null,
      'attr' => [],
      'body_attr' => [],
      'empty_message' => 'list.empty',
      'headers' => [self::header('title')],
      'rows' => [],
      'actions' => [],
      'has_row_actions' => false,
      'pagination' => null,
    ];
  }

  /**
   * @param array<string, mixed> $header
   *
   * @return array<string, mixed>
   */
  private static function header(string $name, array $header = []): array
  {
    return $header + ['name' => $name, 'widget' => 'value', 'label' => "fields.{$name}.entitled", 'label_parameters' => [], 'size' => null, 'align' => null, 'class' => null, 'attr' => []];
  }

  /**
   * @param list<array<string, mixed>> $cells
   * @param array<string, mixed>       $row
   *
   * @return array<string, mixed>
   */
  private static function row(string $key, array $cells, array $row = []): array
  {
    return $row + ['key' => $key, 'id' => "articles-row-{$key}", 'item' => ['id' => $key], 'depth' => 0, 'class' => null, 'attr' => [], 'url' => null, 'cells' => $cells, 'actions' => [], 'children' => []];
  }

  /**
   * @param array<string, mixed> $cell
   *
   * @return array<string, mixed>
   */
  private static function cell(string $name, mixed $value, array $cell = []): array
  {
    return $cell + ['name' => $name, 'widget' => 'value', 'id' => "articles-{$name}-1", 'value' => $value, 'translate_value' => false, 'class' => null, 'size' => null, 'align' => null, 'attr' => [], 'template' => null, 'template_vars' => [], 'vars' => []];
  }

  /**
   * @param array<string, mixed> $action
   *
   * @return array<string, mixed>
   */
  private static function action(string $name, array $action = []): array
  {
    $action += ['url' => null, 'picto' => null];

    return $action + ['name' => $name, 'widget' => 'action', 'label' => "actions.{$name}", 'label_parameters' => [], 'translation_domain' => null, 'tag' => null === $action['url'] ? 'button' : 'a', 'class' => null, 'theme' => null, 'color' => null, 'is_internal' => true, 'target' => null, 'attr' => [], 'actions' => []];
  }
}
