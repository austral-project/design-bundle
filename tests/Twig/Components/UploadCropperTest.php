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

use Austral\DesignBundle\Tests\Fixtures\DesignKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Twig\Environment;

/**
 * The cropping in the modal of Austral:Form:Fields:Upload: a zone with a tab by cropper when the field has croppers, in
 * the place of the preview while the file is a picture; none without cropper. Under the preview, a card by cropper
 * (thumbnail of its cropping, its name).
 */
final class UploadCropperTest extends KernelTestCase
{
  private const array CROPPERS = [
    'wide' => ['key' => 'wide', 'name' => 'Wide', 'ratio' => '16/9', 'picto' => 'austral-picto/monitor', 'aspect_ratio' => 16 / 9],
    'free' => ['key' => 'free', 'name' => 'Free', 'ratio' => null, 'picto' => null, 'aspect_ratio' => null],
  ];

  private const array PICTURE = [
    'reel_filename' => 'photo.jpg',
    'path' => ['view' => '/thumbnail/photo.jpg', 'original' => '/original/photo.jpg', 'download' => null, 'absolute' => null],
    'infos' => ['extension' => 'jpg', 'mime_type' => 'image/jpeg'],
  ];

  /**
   * {@inheritDoc}
   */
  protected static function getKernelClass(): string
  {
    return DesignKernel::class;
  }

  /**
   * FrameworkBundle registers the ErrorHandler of Symfony when the kernel boots: it is removed after the test, as in
   * ModalTest.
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
   * testAPictureIsCroppedInThePlaceOfItsPreview
   *
   * @return void
   */
  public function testAPictureIsCroppedInThePlaceOfItsPreview(): void
  {
    $xpath = $this->render(self::CROPPERS, self::PICTURE);

    $zone = $xpath->query('//*[@data-upload-cropper]')->item(0);
    self::assertInstanceOf(\DOMElement::class, $zone);
    self::assertFalse($zone->hasAttribute('hidden'));
    self::assertSame('/original/photo.jpg', $zone->getAttribute('data-upload-cropper-image'), 'The original, not the thumbnail.');
    self::assertSame(1, $xpath->query('//*[contains(concat(" ", @class, " "), " file-upload-modal-preview ")][@hidden]')->length, 'The preview is hidden.');
    self::assertSame(0, $xpath->query('//img[@src="" or not(@src)]')->length, 'The picture of the cropping is added by cropper.js.');
    self::assertSame(1, $xpath->query('//*[@data-upload-cropper-area][@data-upload-cropper-alt]')->length);
  }

  /**
   * testATabByCropper
   *
   * @return void
   */
  public function testATabByCropper(): void
  {
    $xpath = $this->render(self::CROPPERS, self::PICTURE);

    self::assertSame(1, $xpath->query('//*[@role="tablist"][@aria-label]')->length);
    $tabs = $xpath->query('//*[@role="tablist"]//*[@role="tab"]');
    self::assertSame(2, $tabs->length);
    $first = $tabs->item(0);
    $second = $tabs->item(1);
    self::assertInstanceOf(\DOMElement::class, $first);
    self::assertInstanceOf(\DOMElement::class, $second);
    self::assertSame(['wide', 'true', '0'], [$first->getAttribute('data-upload-cropper-tab'), $first->getAttribute('aria-selected'), $first->getAttribute('tabindex')]);
    self::assertSame(['free', 'false', '-1'], [$second->getAttribute('data-upload-cropper-tab'), $second->getAttribute('aria-selected'), $second->getAttribute('tabindex')]);
    self::assertEqualsWithDelta(16 / 9, (float) $first->getAttribute('data-upload-cropper-ratio'), 0.0001);
    self::assertSame('', $second->getAttribute('data-upload-cropper-ratio'), 'Free: no ratio.');
    self::assertStringContainsString('Wide', $first->textContent, 'The name of the cropper.');

    $panel = $xpath->query('//*[@role="tabpanel"]')->item(0);
    self::assertInstanceOf(\DOMElement::class, $panel);
    self::assertSame($panel->getAttribute('id'), $first->getAttribute('aria-controls'));
    self::assertSame($first->getAttribute('id'), $panel->getAttribute('aria-labelledby'));
  }

  /**
   * testTheToolsOfTheCropping
   *
   * @return void
   */
  public function testTheToolsOfTheCropping(): void
  {
    $xpath = $this->render(self::CROPPERS, self::PICTURE);

    self::assertSame(['zoom_out', 'zoom_in', 'reset'], $this->values($xpath, '//button[@data-upload-cropper-action]/@data-upload-cropper-action'));
    self::assertSame(['free', 'original', '1/1', '2/3', '3/4', '16/9'], $this->values($xpath, '//button[@data-upload-cropper-ratio-option]/@data-upload-cropper-ratio-option'));
    self::assertSame(['free'], $this->values($xpath, '//button[@data-upload-cropper-ratio-option][@aria-pressed="true"]/@data-upload-cropper-ratio-option'), 'Free by default.');
    self::assertSame(1, $xpath->query('//*[@data-upload-cropper-ratios][@hidden]')->length, 'The first cropper has a ratio: no proportions.');
    self::assertSame(1, $xpath->query('//*[@data-upload-cropper-area][@tabindex="0"][@aria-label]')->length, 'The zone is reached with the keyboard.');

    $xpath = $this->render(array_reverse(self::CROPPERS), self::PICTURE);
    self::assertSame(0, $xpath->query('//*[@data-upload-cropper-ratios][@hidden]')->length, 'The first cropper is free: its proportions.');
  }

  /**
   * testAFileThatIsNotAPictureKeepsItsPreview
   *
   * @return void
   */
  public function testAFileThatIsNotAPictureKeepsItsPreview(): void
  {
    $xpath = $this->render(self::CROPPERS, ['reel_filename' => 'doc.pdf', 'path' => ['view' => '/doc.pdf', 'original' => '/doc.pdf', 'download' => null, 'absolute' => null], 'infos' => ['extension' => 'pdf', 'mime_type' => 'application/pdf']]);

    self::assertSame(1, $xpath->query('//*[@data-upload-cropper][@hidden][@data-upload-cropper-image=""]')->length, 'Ready for a picture chosen, hidden.');
    self::assertSame(0, $xpath->query('//*[contains(concat(" ", @class, " "), " file-upload-modal-preview ")][@hidden]')->length);
  }

  /**
   * testNoCroppingWithoutCropper
   *
   * @return void
   */
  public function testNoCroppingWithoutCropper(): void
  {
    $xpath = $this->render([], self::PICTURE);

    self::assertSame(0, $xpath->query('//*[@data-upload-cropper]')->length);
    self::assertSame(0, $xpath->query('//*[@role="tablist"]')->length);
    self::assertSame(0, $xpath->query('//*[contains(concat(" ", @class, " "), " file-upload-modal-preview ")][@hidden]')->length);
  }

  /**
   * testACardByCropperUnderThePreview
   *
   * @return void
   */
  public function testACardByCropperUnderThePreview(): void
  {
    $xpath = $this->render(self::CROPPERS, self::PICTURE);

    self::assertSame(1, $xpath->query('//*[@data-upload-croppings][not(@hidden)][@aria-label]')->length);
    $cards = $xpath->query('//*[@data-upload-croppings]//button[@data-upload-cropping]');
    self::assertSame(2, $cards->length);
    self::assertSame(['wide', 'free'], $this->values($xpath, '//button[@data-upload-cropping]/@data-upload-cropping'));
    $card = $cards->item(0);
    self::assertInstanceOf(\DOMElement::class, $card);
    self::assertSame('form_image-upload-modal', $card->getAttribute('data-modal-open'), 'A click opens the modal of the field.');
    self::assertEqualsWithDelta(16 / 9, (float) $card->getAttribute('data-upload-cropping-ratio'), 0.0001, 'The ratio of the frame "Crop".');
    $second = $cards->item(1);
    self::assertInstanceOf(\DOMElement::class, $second);
    self::assertSame('', $second->getAttribute('data-upload-cropping-ratio'), 'Free: a square frame.');
    self::assertStringContainsString('Wide', $card->textContent, 'The name of the cropper under the thumbnail.');
    self::assertStringContainsString('Wide', $card->getAttribute('data-upload-cropping-label-cropped'));
    self::assertNotSame($card->getAttribute('data-upload-cropping-label-cropped'), $card->getAttribute('data-upload-cropping-label-not-cropped'));
    self::assertSame(0, $xpath->query('//*[@id="form_image-upload-modal"]//*[@data-upload-cropping]')->length, 'In the field, not in the modal.');
  }

  /**
   * testACardIsNotCroppedUntilCropperJsReadsTheCroppings
   *
   * @return void
   */
  public function testACardIsNotCroppedUntilCropperJsReadsTheCroppings(): void
  {
    $xpath = $this->render(self::CROPPERS, self::PICTURE);

    self::assertSame(2, $xpath->query('//button[@data-upload-cropping][@data-upload-cropping-cropped="false"]')->length, 'Read in the input cropperData by cropper.js.');
    self::assertSame(2, $xpath->query('//button[@data-upload-cropping][contains(@aria-label, "Wide") or contains(@aria-label, "Free")]')->length);
    self::assertSame(2, $xpath->query('//*[@data-upload-cropping-thumbnail][@hidden]')->length, 'No thumbnail before cropper.js: never a misleading one.');
    self::assertSame(2, $xpath->query('//*[@data-upload-cropping-empty][not(@hidden)]')->length, 'The frame "Crop".');
    self::assertSame(0, $xpath->query('//*[@data-upload-cropping-thumbnail][@style]')->length, 'No inline style: the variables are set by cropper.js.');
  }

  /**
   * testNoCardShownForAFileThatIsNotAPicture
   *
   * @return void
   */
  public function testNoCardShownForAFileThatIsNotAPicture(): void
  {
    $xpath = $this->render(self::CROPPERS, ['reel_filename' => 'doc.pdf', 'path' => ['view' => '/doc.pdf', 'original' => '/doc.pdf', 'download' => null, 'absolute' => null], 'infos' => ['extension' => 'pdf', 'mime_type' => 'application/pdf']]);

    self::assertSame(1, $xpath->query('//*[@data-upload-croppings][@hidden]')->length, 'Ready for a picture chosen, hidden.');
  }

  /**
   * testNoCardWithoutCropperOrWithTheModalOfTheAdmin
   *
   * @return void
   */
  public function testNoCardWithoutCropperOrWithTheModalOfTheAdmin(): void
  {
    self::assertSame(0, $this->render([], self::PICTURE)->query('//*[@data-upload-croppings]')->length);
    self::assertSame(0, $this->render(self::CROPPERS, self::PICTURE, 'editModalId="admin-modal"')->query('//*[@data-upload-croppings]')->length, 'No cropping in a modal of the admin.');
  }

  /**
   * render
   *
   * @param array<array-key, array<string, mixed>> $croppers
   * @param array<string, mixed>                   $file
   * @param string                                 $props
   *
   * @return \DOMXPath
   */
  private function render(array $croppers, array $file, string $props = ''): \DOMXPath
  {
    $twig = self::getContainer()->get(Environment::class);
    self::assertInstanceOf(Environment::class, $twig);
    $html = $twig->createTemplate("<twig:Austral:Form:Fields:Upload field=\"{{ field }}\" fieldname=\"image\" type=\"file\" id=\"form_image\" name=\"form[image]\" {$props}/>")
      ->render(['field' => ['widget' => ['type_file' => 'picture', 'cropper' => $croppers, 'file' => $file]]]);
    $document = new \DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING);

    return new \DOMXPath($document);
  }

  /**
   * values
   *
   * @param \DOMXPath $xpath
   * @param string    $query
   *
   * @return list<string>
   */
  private function values(\DOMXPath $xpath, string $query): array
  {
    $values = [];
    foreach ($xpath->query($query) as $node)
    {
      $values[] = (string) $node->nodeValue;
    }

    return $values;
  }
}
