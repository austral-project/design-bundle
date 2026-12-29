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

use Austral\DesignBundle\Email\EmailHtml;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Austral Email Twig Extension.
 *
 * austral_email_styles(styles): the content of an email with its styles written on its elements (EmailHtml), used by the
 * templates of the layouts. Its output is HTML: only the HTML of the content of an email is given to it.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class EmailExtension extends AbstractExtension
{
  /**
   * EmailExtension constructor
   *
   * @param EmailHtml $emailHtml
   */
  public function __construct(private readonly EmailHtml $emailHtml)
  {
  }

  /**
   * {@inheritDoc}
   */
  public function getFilters(): array
  {
    return [
      new TwigFilter('austral_email_styles', $this->emailHtml->withStyles(...), ['is_safe' => ['html']]),
    ];
  }
}
