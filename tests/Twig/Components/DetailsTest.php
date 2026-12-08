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

namespace Austral\DesignBundle\Tests\Twig\Components;

use Austral\DesignBundle\Twig\Components\Details\Details;
use Austral\DesignBundle\Twig\Components\Status\Status;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

/**
 * The lines of Austral:Details (values always a list, the label of the status) and the statuses of Austral:Status.
 */
final class DetailsTest extends TestCase
{
  public function testTheValuesAreAList(): void
  {
    [$one, $list, $none, $number] = Details::normalize([
      ['label' => 'Command', 'value' => 'messenger:consume'],
      ['label' => 'MIME types', 'value' => ['image/png', '', null, 'image/jpeg']],
      ['label' => 'Status', 'status' => 'success'],
      ['label' => 'Title', 'value' => 70],
    ]);

    self::assertSame(['messenger:consume'], $one['values']);
    self::assertSame(['image/png', 'image/jpeg'], $list['values'], 'Without the empty values.');
    self::assertSame([], $none['values']);
    self::assertSame(['70'], $number['values']);
  }

  public function testTheLabelOfTheStatus(): void
  {
    [$byDefault, $given] = Details::normalize([
      ['label' => 'Status', 'status' => 'warning'],
      ['label' => 'Status', 'status' => 'success', 'statusLabel' => 'Enabled'],
    ]);

    self::assertSame('warning', $byDefault['statusLabel'], 'The status by default.');
    self::assertSame('Enabled', $given['statusLabel']);
  }

  public function testTheProps(): void
  {
    $data = new Details()->preMount(['title' => 'Messenger', 'items' => [['label' => 'Command']]]);

    self::assertSame('Messenger', $data['title']);
    self::assertSame('h3', $data['titleTag']);
    self::assertCount(1, $data['items']);
  }

  public function testALabelIsRequired(): void
  {
    $this->expectException(MissingOptionsException::class);
    Details::normalize([['value' => 'messenger:consume']]);
  }

  public function testAnUnknownStatusIsRefused(): void
  {
    $this->expectException(InvalidOptionsException::class);
    Details::normalize([['label' => 'Status', 'status' => 'ok']]);
  }

  public function testTheStatuses(): void
  {
    self::assertSame('neutral', new Status()->preMount([])['status']);
    self::assertSame('error', new Status()->preMount(['status' => 'error', 'value' => '0755'])['status']);

    $this->expectException(InvalidOptionsException::class);
    new Status()->preMount(['status' => 'danger']);
  }
}
