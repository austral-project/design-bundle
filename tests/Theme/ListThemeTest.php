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
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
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

  public function testTheRowNamesItsSwitchesAndItsActions(): void
  {
    $switch = static fn (bool $showLabel): array => self::cell('enabled', 1, ['widget' => 'switch', 'vars' => [
      'checked' => true, 'on_url' => '/enabled/1/1', 'off_url' => '/enabled/1/0', 'on_label' => 'On', 'off_label' => 'Off', 'show_label' => $showLabel, 'title' => null, 'style' => null,
    ]]);
    $view = static fn (bool $showLabel): array => self::view([
      'label' => 'My <articles>',
      'headers' => [self::header('title'), self::header('enabled', ['label' => 'Published'])],
      'rows' => [self::row('1', [self::cell('title', 'Salt & pepper', ['row_header' => true]), $switch($showLabel)], ['actions' => [self::action('edit', ['url' => '/edit/1'])]])],
      'has_row_actions' => true,
    ]);

    $xpath = $this->render($view(false));
    self::assertSame('My <articles>', $this->attribute($xpath, '//table', 'aria-label'));
    self::assertSame(3, $xpath->query('//thead/tr/th[@scope="col"]')->length, 'Every header, the actions included.');
    self::assertSame('row', $this->attribute($xpath, '//tbody/tr/th[@id="articles-title-1"]', 'scope'), 'The cell that names the row is its header.');
    self::assertSame('austral-list-cell austral-list-cell--value', $this->attribute($xpath, '//th[@id="articles-title-1"]', 'class'));
    self::assertSame(1, $xpath->query('//tbody/tr/td[@id="articles-enabled-1"]')->length);
    self::assertSame('Published: Salt & pepper', trim($xpath->evaluate('string(//label[@for="articles-enabled-1-switch"])')), 'The same name in the two states.');
    self::assertSame('list.actions: Salt & pepper', $this->attribute($xpath, '//button[@data-toast-container="#articles-row-1-actions"]', 'aria-label'), 'Escaped once.');

    $label = $this->render($view(true))->query('//label[@for="articles-enabled-1-switch"]')->item(0);
    self::assertSame('On - Published: Salt & pepper', trim((string) $label?->textContent), 'A label shown is in the name.');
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
          ['value' => 'draft', 'label' => 'Draft', 'picto' => null, 'class' => null, 'style' => null, 'status' => null, 'confirm' => false, 'url' => '/status/1/draft', 'current' => false],
          ['value' => 'published', 'label' => 'Published', 'picto' => 'austral-picto/check', 'class' => null, 'style' => null, 'status' => 'success', 'confirm' => false, 'url' => '/status/1/published', 'current' => true],
          ['value' => 'archived', 'label' => 'Archived', 'picto' => null, 'class' => null, 'style' => null, 'status' => 'neutral', 'confirm' => true, 'url' => '/status/1/archived', 'current' => false],
        ]]]),
      ])],
    ]));

    // The switch: the component Austral:Form:Fields:Toggle, role switch, in a form that sends the URL of the other value in POST
    $switch = '//td[@id="articles-enabled-1"]/form[@class="austral-list-toggle"]';
    self::assertSame('post', $this->attribute($xpath, $switch, 'method'));
    self::assertSame('/enabled/1/0', $this->attribute($xpath, $switch, 'action'), 'The URL of the other value.');
    self::assertSame('', $this->attribute($xpath, $switch, 'data-reload-trigger'), 'Sent by the ReloadTrigger module.');
    $toggle = $switch.'/div[contains(@class, "field-toggle")][@data-field-toggle]';
    self::assertSame('--form-toggle-indicator-color-checked: green;', $this->attribute($xpath, $toggle, 'data-style'), 'The colors of the SwitchColumn, set by toggle.js.');
    self::assertNull($this->attribute($xpath, $toggle, 'style'), 'No attribute style: a strict Content Security Policy refuses it.');
    self::assertSame(1, $xpath->query($toggle.'/div[@class="toggle-button-content"]/span[@class="toggle-button"]/span[@class="indicator"]')->length, 'The toggle of the forms.');
    $input = $toggle.'/input[@type="checkbox"][@id="articles-enabled-1-switch"]';
    self::assertSame('switch', $this->attribute($xpath, $input, 'role'));
    self::assertSame('checked', $this->attribute($xpath, $input, 'checked'), 'Checked: the value of the row.');
    self::assertNull($this->attribute($xpath, $input, 'disabled'));
    self::assertSame('', $this->attribute($xpath, $input, 'data-list-switch'), 'For list-switch.js, no URL: it is the action of the form.');
    self::assertSame('switch.value.1', $xpath->evaluate('string('.$switch.'/label[@for="articles-enabled-1-switch"][@class="visually-hidden"])'), 'Its label, visually hidden.');

    // The choices: Austral:SelectStatus, its id from the id of the cell, the current one checked, a form by choice
    $select = '//td[@id="articles-status-1"]/div[@id="articles-status-1-status"][@data-select-status]';
    self::assertSame(1, $xpath->query($select)->length);
    self::assertSame('articles-status-1-status-menu', $this->attribute($xpath, $select.'//button[@data-select-status-toggle]', 'aria-controls'));
    self::assertSame('Published', trim($xpath->evaluate('string('.$select.'//button[@data-select-status-toggle]//*[contains(@class, "status-success")])')), 'The current value in the colors of its status.');
    $form = $select.'//form[@method="post"][@action="/status/1/draft"]';
    self::assertSame('', $this->attribute($xpath, $form, 'data-reload-trigger'), 'Sent by the ReloadTrigger module.');
    $draft = $form.'/button[@type="submit"][@role="menuitemradio"]';
    self::assertSame('false', $this->attribute($xpath, $draft, 'aria-checked'));
    self::assertSame('Draft', trim($xpath->evaluate('string('.$draft.')')), 'Its label, translated with the domain of the list.');
    self::assertSame(1, $xpath->query($draft.'//*[contains(@class, "status-neutral")]')->length, 'Neutral without status.');
    $current = $select.'//*[@role="menuitemradio"][@aria-checked="true"]';
    self::assertSame('true', $this->attribute($xpath, $current, 'aria-disabled'));
    self::assertSame('span', $xpath->evaluate('name('.$current.')'), 'The current choice sends nothing.');
    self::assertSame(1, $xpath->query($current.'//span[contains(@class, "select-status-picto")]/svg')->length, 'The picto of the choice (austral-picto/check).');
    self::assertSame(0, $xpath->query($draft.'//span[contains(@class, "select-status-picto")]')->length, 'No picto: none rendered.');
    self::assertSame(1, $xpath->query($select.'//li[contains(@class, "is-current")]')->length);
    self::assertSame(1, $xpath->query($select.'//form[@method="post"][@action="/status/1/archived"]/button[@type="button"][@data-confirm]')->length, 'A choice with confirm: the confirmation modal first.');
    self::assertSame(3, $xpath->query('//form')->length, 'The switch and the two other choices.');
    self::assertSame(0, $xpath->query('//td//a | //*[@data-select-status-url]')->length, 'Nothing is changed in GET.');
    self::assertSame(0, $xpath->query('//input[@name="_token"]')->length, 'The CSRF protection is not enabled: no token.');
  }

  public function testTheSwitchAndTheChoicesSendTheCsrfToken(): void
  {
    $session = self::bootWithCsrfProtection();
    $xpath = $this->render(self::editableView());

    foreach (['/enabled/1/0', '/status/1/draft', '/status/1/archived'] as $url)
    {
      $token = $this->attribute($xpath, '//form[@action="'.$url.'"]/input[@type="hidden"][@name="_token"]', 'value');
      self::assertTrue(self::csrfTokenManager()->isTokenValid(new CsrfToken('austral_list', $token)), "The token of {$url} is the one of the lists.");
    }
    self::assertSame(3, $xpath->query('//input[@name="_token"]')->length);
    self::assertTrue($session->isStarted(), 'Reading the token starts the session.');
  }

  /**
   * @return iterable<string, array{array<string, mixed>}>
   */
  public static function cellsThatChangeNothing(): iterable
  {
    yield 'switch without URL' => [self::switchCell(['off_url' => null])];
    yield 'choices without URL' => [self::choicesCell(['choices' => [self::choice('draft', null), self::choice('published', null, ['current' => true])]])];
    yield 'only the current choice has a URL' => [self::choicesCell(['choices' => [self::choice('draft', null), self::choice('published', '/status/1/published', ['current' => true])]])];
    yield 'choices not granted' => [self::choicesCell(['granted' => false])];
  }

  /**
   * The token starts the session: a list that changes nothing must not read it.
   *
   * @param array<string, mixed> $cell
   */
  #[DataProvider('cellsThatChangeNothing')]
  public function testNoTokenIsReadForACellThatChangesNothing(array $cell): void
  {
    $session = self::bootWithCsrfProtection();
    $xpath = $this->render(self::view(['rows' => [self::row('1', [$cell])]]));

    self::assertSame(1, $xpath->query('//td[@id="'.$cell['id'].'"]/*')->length, 'The cell is rendered.');
    self::assertSame(0, $xpath->query('//form | //input[@name="_token"]')->length);
    self::assertFalse($session->isStarted(), 'No token: the session is not started.');
  }

  public function testAThemeGivesItsOwnTokens(): void
  {
    $session = self::bootWithCsrfProtection();
    $xpath = $this->renderChildTheme("{select_status_token: 'token-of-the-choices', list_switch_token: 'token-of-the-switch'}");

    self::assertSame('token-of-the-switch', $this->attribute($xpath, '//form[@action="/enabled/1/0"]/input[@name="_token"]', 'value'));
    self::assertSame('token-of-the-choices', $this->attribute($xpath, '//form[@action="/status/1/draft"]/input[@name="_token"]', 'value'));
    self::assertSame('token-of-the-choices', $this->attribute($xpath, '//form[@action="/status/1/archived"]/input[@name="_token"]', 'value'));
    self::assertFalse($session->isStarted(), 'The token of the lists is not read.');
  }

  public function testAThemeCanSendNoToken(): void
  {
    $session = self::bootWithCsrfProtection();
    $xpath = $this->renderChildTheme('{select_status_token: null, list_switch_token: null}');

    self::assertSame(3, $xpath->query('//form[@method="post"]')->length);
    self::assertSame(0, $xpath->query('//input[@name="_token"]')->length);
    self::assertFalse($session->isStarted());
  }

  public function testAThemeCanKeepTheChoicesInGet(): void
  {
    $session = self::bootWithCsrfProtection();
    $xpath = $this->renderChildTheme("{select_status_method: 'get', list_switch_token: 'token-of-the-switch'}");

    $select = '//div[@id="articles-status-1-status"]';
    self::assertSame(0, $xpath->query($select.'//form')->length);
    self::assertSame('', $this->attribute($xpath, $select.'//a[@role="menuitemradio"][@href="/status/1/draft"]', 'data-reload-trigger'));
    self::assertSame(1, $xpath->query($select.'//button[@data-confirm][@data-select-status-url="/status/1/archived"]')->length);
    self::assertFalse($session->isStarted(), 'Links: no token is read.');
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
    self::assertSame(0, $xpath->query('//td[@id="articles-enabled-1"]//form')->length, 'No URL: no form.');
    self::assertNull($this->attribute($xpath, $switch, 'action'));
    self::assertNull($this->attribute($xpath, $switch, 'data-reload-trigger'));
    $input = $switch.'//input[@id="articles-enabled-1-switch"]';
    self::assertNull($this->attribute($xpath, $input, 'checked'));
    self::assertNotNull($this->attribute($xpath, $input, 'disabled'), 'No URL: disabled.');
    self::assertNull($this->attribute($xpath, $input, 'data-list-switch'));
    self::assertNull($this->attribute($xpath, $switch.'/div[contains(@class, "field-toggle")]', 'data-style'));
    self::assertSame('switch.value.0', $xpath->evaluate('string('.$switch.'/label[@for="articles-enabled-1-switch"][@class="austral-list-switch-label"])'), 'Its label, shown.');

    $disabled = '//td[@id="articles-status-1"]//*[@role="menuitemradio"][normalize-space(.)="Archived"]';
    self::assertSame('true', $this->attribute($xpath, $disabled, 'aria-disabled'), 'A choice without URL: a disabled item.');
    self::assertSame('span', $xpath->evaluate('name('.$disabled.')'));
  }

  public function testTheChoicesWithoutRightShowTheCurrentValue(): void
  {
    $xpath = $this->render(self::view([
      'rows' => [self::row('1', [
        self::cell('status', 'published', ['widget' => 'choices', 'vars' => ['granted' => false, 'current_label' => 'Published', 'choices' => [
          ['value' => 'draft', 'label' => 'Draft', 'picto' => null, 'class' => null, 'style' => null, 'status' => 'warning', 'confirm' => false, 'url' => '/status/1/draft', 'current' => false],
          ['value' => 'published', 'label' => 'Published', 'picto' => null, 'class' => null, 'style' => null, 'status' => 'success', 'confirm' => false, 'url' => null, 'current' => true],
        ]]]),
        self::cell('category', 'other', ['widget' => 'choices', 'vars' => ['granted' => true, 'current_label' => null, 'choices' => [
          ['value' => 'news', 'label' => 'News', 'picto' => null, 'class' => null, 'style' => null, 'status' => null, 'confirm' => false, 'url' => null, 'current' => false],
        ]]]),
      ])],
    ]));

    $cell = '//td[@id="articles-status-1"]';
    self::assertSame(0, $xpath->query($cell.'//*[@data-select-status] | '.$cell.'//a | '.$cell.'//button')->length, 'Not granted: no menu, even with a URL.');
    self::assertSame('Published', trim($xpath->evaluate('string('.$cell.'//*[contains(@class, "status-success")])')), 'The current value in the colors of its status.');
    self::assertSame('', trim($xpath->evaluate('string(//td[@id="articles-category-1"])')), 'An unknown current value: nothing.');
  }

  /**
   * A row with actions: a right click opens the menu of its actions (data-context-menu, the toast of its group,
   * component context-menu), on the tr of the layout table and on the content of the row of the layout list; a row
   * without actions has none.
   */
  public function testARowWithActionsOpensThemInTheContextMenu(): void
  {
    $rows = [
      self::row('1', [self::cell('title', 'Hello')], ['actions' => [self::action('edit', ['url' => '/edit/1'])]]),
      self::row('2', [self::cell('title', 'Bye', ['id' => 'articles-title-2'])]),
    ];

    $xpath = $this->render(self::view(['rows' => $rows, 'has_row_actions' => true]));
    self::assertSame('#articles-row-1-actions', $this->attribute($xpath, '//tr[@id="articles-row-1"]', 'data-context-menu'));
    self::assertSame(1, $xpath->query('//tr[@id="articles-row-1"]//div[@id="articles-row-1-actions"]//a[@href="/edit/1"]')->length, 'The menu copied: the actions of the button of the row.');
    self::assertNull($this->attribute($xpath, '//tr[@id="articles-row-2"]', 'data-context-menu'), 'No action: no context menu.');
    self::assertSame(1, $xpath->query('//a[@href="/edit/1"]')->length, 'The actions are rendered once (the menu is copied by the component).');

    $xpath = $this->render(self::view(['layout' => 'list', 'rows' => $rows]));
    self::assertSame('#articles-row-1-actions', $this->attribute($xpath, '//li[@id="articles-row-1"]/div[@class="austral-list-row-content"]', 'data-context-menu'));
    self::assertNull($this->attribute($xpath, '//li[@id="articles-row-1"]', 'data-context-menu'), 'On the content of the row, not on the li of its children.');
    self::assertSame(1, $xpath->query('//li[@id="articles-row-1"]//div[@id="articles-row-1-actions"]')->length);
    self::assertNull($this->attribute($xpath, '//li[@id="articles-row-2"]/div[@class="austral-list-row-content"]', 'data-context-menu'));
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
    self::assertSame('Child', trim($xpath->evaluate('string(//li[@id="articles-row-1"]/ol[@class="austral-list-children toggle-element"]/li[@id="articles-row-2"]//div[@id="articles-title-2"])')));
  }

  /**
   * Layout list: the children of a row are closed (component toggle), opened by an Austral:Button at the left of the
   * content of the row; a row without children keeps the place of the button, a list without children has none.
   */
  public function testTheChildrenOfTheListLayoutAreClosedAndOpenedByAButton(): void
  {
    $child = self::row('2', [self::cell('title', 'Child', ['id' => 'articles-title-2'])], ['depth' => 1]);
    $xpath = $this->render(self::view([
      'layout' => 'list',
      'rows' => [
        self::row('1', [self::cell('title', 'Parent')], ['children' => [$child], 'url' => '/edit/1']),
        self::row('3', [self::cell('title', 'Alone', ['id' => 'articles-title-3'])]),
      ],
    ]));

    $children = '//li[@id="articles-row-1"]/ol[@id="articles-row-1-children"]';
    self::assertSame('austral-list-children toggle-element', $this->attribute($xpath, $children, 'class'), 'Closed: no class open.');
    self::assertSame('', $this->attribute($xpath, $children, 'data-toggle'));

    $button = '//li[@id="articles-row-1"]/div[contains(@class, "austral-list-row-content")]/div[@class="austral-list-row-toggle"]/button';
    self::assertSame('#articles-row-1-children', $this->attribute($xpath, $button, 'data-toggle-container'));
    self::assertSame('articles-row-1-children', $this->attribute($xpath, $button, 'aria-controls'));
    self::assertSame('false', $this->attribute($xpath, $button, 'aria-expanded'));
    self::assertSame('', $this->attribute($xpath, $button, 'data-reload-trigger-ignore'), 'A click on the button does not open the row.');
    $buttonClass = (string) $this->attribute($xpath, $button, 'class');
    self::assertStringContainsString('austral-list-children-toggle', $buttonClass);
    self::assertStringContainsString('hide-entitled', $buttonClass, 'The picto, the label for the screen readers.');
    self::assertSame('Show or hide the sub-elements', trim($xpath->evaluate('string('.$button.'//span[@class="entitled"])')));
    self::assertSame(1, $xpath->query($button.'//span[contains(@class, "picto")]/svg')->length, 'The picto simply-down.');
    self::assertSame(1, $xpath->query('//li[@id="articles-row-1"]/div[contains(@class, "austral-list-row-content")]/*[1][@class="austral-list-row-toggle"]')->length, 'At the left of the content.');

    $alone = '//li[@id="articles-row-3"]/div[contains(@class, "austral-list-row-content")]/div[@class="austral-list-row-toggle"]';
    self::assertSame(0, $xpath->query($alone.'/*')->length, 'A row without children keeps the place of the button, empty.');
    self::assertSame(0, $xpath->query('//li[@id="articles-row-3"]/ol')->length, 'No list of children out of a tree.');

    $xpath = $this->render(self::view(['layout' => 'list', 'rows' => [self::row('1', [self::cell('title', 'Hello')])]]));
    self::assertSame(0, $xpath->query('//div[@class="austral-list-row-toggle"]')->length, 'No place of the button without children in the list.');
  }

  /**
   * Layout list: the children of a row are sortable between siblings, with the attributes of the list.
   */
  public function testTheChildrenOfTheListLayoutGetTheAttributesOfTheList(): void
  {
    $attr = ['data-sortable' => '', 'data-sortable-handle' => '.handle', 'data-sortable-form' => '#sort'];
    $child = self::row('2', [self::cell('title', 'Child', ['id' => 'articles-title-2'])], ['depth' => 1]);
    $xpath = $this->render(self::view([
      'layout' => 'list',
      'body_attr' => $attr,
      'rows' => [self::row('1', [self::cell('title', 'Parent')], ['children' => [$child]])],
    ]));

    $children = '//ol[@id="articles-row-1-children"]';
    self::assertSame('.handle', $this->attribute($xpath, $children, 'data-sortable-handle'));
    self::assertSame('#sort', $this->attribute($xpath, $children, 'data-sortable-form'));
    self::assertNull($this->attribute($xpath, $children, 'data-sortable-form-values'), 'Not a tree: sorted between siblings only.');
    self::assertSame(0, $xpath->query('//ol[@id="articles-row-2-children"]')->length, 'No empty list out of a tree.');
  }

  /**
   * Layout list, a tree (data-sortable-group): every row renders the list of its children, even empty (it receives an
   * element dropped into the middle of the row), with the attributes of the list and the parent of a drop
   * (data-sortable-form-values: the key of the row); its lists have data-sortable-drop-into, not a list without group.
   */
  public function testATreeRendersAListOfChildrenInEveryRow(): void
  {
    $attr = ['data-sortable' => '', 'data-sortable-handle' => '.handle', 'data-sortable-form' => '#sort', 'data-sortable-group' => 'pages', 'data-sortable-form-values' => ['parent' => '10']];
    $child = self::row('2', [self::cell('title', 'Child', ['id' => 'articles-title-2'])], ['depth' => 1]);
    $xpath = $this->render(self::view([
      'layout' => 'list',
      'body_attr' => $attr,
      'rows' => [
        self::row('1', [self::cell('title', 'Parent')], ['children' => [$child]]),
        self::row('3', [self::cell('title', 'Alone', ['id' => 'articles-title-3'])]),
      ],
    ]));

    self::assertSame('{"parent":"10"}', $this->attribute($xpath, '//ol[@class="austral-list-items"]', 'data-sortable-form-values'), 'The values of the list given.');
    self::assertSame('', $this->attribute($xpath, '//ol[@class="austral-list-items"]', 'data-sortable-drop-into'), 'A tree: drop into a row.');

    $children = '//li[@id="articles-row-1"]/ol[@id="articles-row-1-children"]';
    self::assertSame('austral-list-children toggle-element', $this->attribute($xpath, $children, 'class'));
    self::assertSame('pages', $this->attribute($xpath, $children, 'data-sortable-group'));
    self::assertSame('#sort', $this->attribute($xpath, $children, 'data-sortable-form'));
    self::assertSame('{"parent":"1"}', $this->attribute($xpath, $children, 'data-sortable-form-values'), 'The parent of a drop: the key of the row.');
    self::assertSame('', $this->attribute($xpath, $children, 'data-sortable-drop-into'));

    $empty = '//li[@id="articles-row-3"]/ol[@id="articles-row-3-children"]';
    self::assertSame('austral-list-children', $this->attribute($xpath, $empty, 'class'), 'Empty: no toggle.');
    self::assertSame('', $this->attribute($xpath, $empty, 'data-sortable'));
    self::assertSame('pages', $this->attribute($xpath, $empty, 'data-sortable-group'));
    self::assertSame('{"parent":"3"}', $this->attribute($xpath, $empty, 'data-sortable-form-values'));
    self::assertSame('', $this->attribute($xpath, $empty, 'data-sortable-drop-into'));
    $emptyNode = $xpath->query($empty)->item(0);
    self::assertInstanceOf(\DOMElement::class, $emptyNode);
    self::assertSame(0, $emptyNode->childNodes->length, 'Empty (CSS :empty): no height until an element is dropped into its row.');

    self::assertSame('{"parent":"2"}', $this->attribute($xpath, '//li[@id="articles-row-2"]/ol[@id="articles-row-2-children"]', 'data-sortable-form-values'), 'A child too.');
    self::assertSame(0, $xpath->query('//li[@id="articles-row-3"]//button')->length, 'No button without children.');
    self::assertSame(1, $xpath->query('//li[@id="articles-row-3"]/div[contains(@class, "austral-list-row-content")]/div[@class="austral-list-row-toggle"]')->length, 'The place of the button, empty.');

    $xpath = $this->render(self::view(['layout' => 'list', 'body_attr' => $attr, 'rows' => [self::row('1', [self::cell('title', 'Home')])]]));
    self::assertSame(1, $xpath->query('//li[@id="articles-row-1"]/div[contains(@class, "austral-list-row-content")]/div[@class="austral-list-row-toggle"]')->length, 'A tree without children keeps the place of the button: the sections are aligned.');

    $xpath = $this->render(self::view(['layout' => 'list', 'body_attr' => ['data-sortable' => ''], 'rows' => [self::row('1', [self::cell('title', 'Home')])]]));
    self::assertNull($this->attribute($xpath, '//ol[@class="austral-list-items"]', 'data-sortable-drop-into'), 'Not a tree: no drop into a row.');
  }

  /**
   * Layout list: a confirmation of a drop coming from another list (data-sortable-confirm) gets the default title and
   * buttons; those given by the list are kept.
   */
  public function testTheConfirmationOfADropGetsDefaultTexts(): void
  {
    $attr = ['data-sortable' => '', 'data-sortable-group' => 'pages', 'data-sortable-confirm' => 'The URLs change.'];
    $xpath = $this->render(self::view(['layout' => 'list', 'body_attr' => $attr, 'rows' => [self::row('1', [self::cell('title', 'Hello')])]]));
    $list = '//ol[@class="austral-list-items"]';
    self::assertSame('The URLs change.', $this->attribute($xpath, $list, 'data-sortable-confirm'));
    self::assertSame('Move this element?', $this->attribute($xpath, $list, 'data-sortable-confirm-title'));
    self::assertSame('Confirm', $this->attribute($xpath, $list, 'data-sortable-confirm-yes'));
    self::assertSame('Cancel', $this->attribute($xpath, $list, 'data-sortable-confirm-no'));
    self::assertSame('Move this element?', $this->attribute($xpath, '//ol[@id="articles-row-1-children"]', 'data-sortable-confirm-title'), 'The lists of children too.');

    $xpath = $this->render(self::view(['layout' => 'list', 'body_attr' => $attr + ['data-sortable-confirm-title' => 'Move the page?'], 'rows' => [self::row('1', [self::cell('title', 'Hello')])]]));
    self::assertSame('Move the page?', $this->attribute($xpath, '//ol[@class="austral-list-items"]', 'data-sortable-confirm-title'), 'The title of the list is kept.');

    $xpath = $this->render(self::view(['layout' => 'list', 'body_attr' => ['data-sortable' => '', 'data-sortable-confirm' => true], 'rows' => [self::row('1', [self::cell('title', 'Hello')])]]));
    self::assertSame('Moving this element changes its parent.', $this->attribute($xpath, '//ol[@class="austral-list-items"]', 'data-sortable-confirm'), 'true: the default text.');
    $xpath = $this->render(self::view(['layout' => 'list', 'body_attr' => ['data-sortable' => '', 'data-sortable-confirm' => ''], 'rows' => [self::row('1', [self::cell('title', 'Hello')])]]));
    self::assertSame('Moving this element changes its parent.', $this->attribute($xpath, '//ol[@class="austral-list-items"]', 'data-sortable-confirm'), 'Empty: the default text.');

    $xpath = $this->render(self::view(['layout' => 'list', 'body_attr' => ['data-sortable' => ''], 'rows' => [self::row('1', [self::cell('title', 'Hello')])]]));
    self::assertNull($this->attribute($xpath, '//ol[@class="austral-list-items"]', 'data-sortable-confirm-title'), 'Nothing without confirmation.');
  }

  /**
   * Layout list: the content of a row (not its li, which holds its children) opens its URL with the ReloadTrigger
   * module, as the tr of the layout table; a cell of the size col--auto keeps its class.
   */
  public function testTheListLayoutOpensTheUrlOfARow(): void
  {
    $xpath = $this->render(self::view([
      'layout' => 'list',
      'rows' => [
        self::row('1', [self::cell('picto', 'P', ['size' => 'col--auto'])], ['url' => '/edit/1']),
        self::row('2', [self::cell('title', 'Without URL', ['id' => 'articles-title-2'])]),
      ],
    ]));

    $content = '//li[@id="articles-row-1"]/div[contains(@class, "austral-list-row-content")]';
    self::assertSame('', $this->attribute($xpath, $content, 'data-reload-trigger'));
    self::assertSame('{"pathUrl":"\\/edit\\/1"}', $this->attribute($xpath, $content, 'data-reload-trigger-options'));
    self::assertSame(0, $xpath->query('//li[@data-reload-trigger] | //li[@data-url]')->length, 'Not on the li: a click on a child would open the parent.');
    self::assertSame(0, $xpath->query('//li[@id="articles-row-2"]/div[@data-reload-trigger]')->length, 'A row without URL.');
    self::assertSame(1, $xpath->query('//div[@id="articles-picto-1"][contains(concat(" ", normalize-space(@class), " "), " col--auto ")]')->length);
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
    return self::xpath(self::twig()->render('@AustralDesign/list/austral-list.html.twig', ['list' => $view]));
  }

  /**
   * The editable view, rendered by a theme that gives variables to the switches and the choices with parent().
   *
   * @param string $variables Twig hash
   */
  private function renderChildTheme(string $variables): \DOMXPath
  {
    $template = "{% extends '@AustralDesign/list/austral-list.html.twig' %}";
    foreach (['austral_list_cell_switch', 'austral_list_cell_choices'] as $block)
    {
      $template .= "{% block {$block} %}{% with {$variables} %}{{ parent() }}{% endwith %}{% endblock %}";
    }

    return self::xpath(self::twig()->createTemplate($template)->render(['list' => self::editableView()]));
  }

  private static function xpath(string $html): \DOMXPath
  {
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

  /**
   * Boots the application with the CSRF protection, in a request with a session.
   */
  private static function bootWithCsrfProtection(): Session
  {
    self::bootKernel(['environment' => DesignKernel::ENVIRONMENT_CSRF]);
    $session = new Session(new MockArraySessionStorage());
    $request = Request::create('/');
    $request->setSession($session);
    $requestStack = self::getContainer()->get('request_stack');
    self::assertInstanceOf(RequestStack::class, $requestStack);
    $requestStack->push($request);

    return $session;
  }

  private static function csrfTokenManager(): CsrfTokenManagerInterface
  {
    $manager = self::getContainer()->get('security.csrf.token_manager');
    self::assertInstanceOf(CsrfTokenManagerInterface::class, $manager);

    return $manager;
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
   * A list with a switch and choices that can be changed.
   *
   * @return array<string, mixed>
   */
  private static function editableView(): array
  {
    return self::view(['rows' => [self::row('1', [self::switchCell(), self::choicesCell()])]]);
  }

  /**
   * @param array<string, mixed> $vars
   *
   * @return array<string, mixed>
   */
  private static function switchCell(array $vars = []): array
  {
    return self::cell('enabled', 1, ['widget' => 'switch', 'vars' => $vars + [
      'checked' => true, 'on_url' => '/enabled/1/1', 'off_url' => '/enabled/1/0', 'on_label' => 'switch.value.1', 'off_label' => 'switch.value.0',
      'show_label' => false, 'title' => null, 'style' => null,
    ]]);
  }

  /**
   * @param array<string, mixed> $vars
   *
   * @return array<string, mixed>
   */
  private static function choicesCell(array $vars = []): array
  {
    return self::cell('status', 'published', ['widget' => 'choices', 'vars' => $vars + ['granted' => true, 'current_label' => 'Published', 'choices' => [
      self::choice('draft', '/status/1/draft'),
      self::choice('published', '/status/1/published', ['current' => true]),
      self::choice('archived', '/status/1/archived', ['confirm' => true]),
    ]]]);
  }

  /**
   * @param array<string, mixed> $choice
   *
   * @return array<string, mixed>
   */
  private static function choice(string $value, ?string $url, array $choice = []): array
  {
    return $choice + ['value' => $value, 'label' => ucfirst($value), 'picto' => null, 'class' => null, 'style' => null, 'status' => null, 'confirm' => false, 'url' => $url, 'current' => false];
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
