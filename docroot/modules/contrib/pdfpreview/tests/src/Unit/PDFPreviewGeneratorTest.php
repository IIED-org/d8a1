<?php

namespace Drupal\Tests\pdfpreview\Unit;

use Drupal\Component\Transliteration\TransliterationInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\File\FileSystem;
use Drupal\Core\ImageToolkit\ImageToolkitManager;
use Drupal\Core\Language\Language;
use Drupal\Core\Language\LanguageManager;
use Drupal\file\Entity\File;
use Drupal\pdfpreview\PDFPreviewGenerator;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Prophecy\PhpUnit\ProphecyTrait;

/**
 * Tests the PDF Preview generator.
 */
#[CoversClass(PDFPreviewGenerator::class)]
#[Group('pdfpreview')]
class PDFPreviewGeneratorTest extends UnitTestCase {

  use ProphecyTrait;
  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface|\Prophecy\Prophecy\ProphecyInterface
   */
  protected $configFactory;

  /**
   * {@inheritdoc}
   */
  public function setUp(): void {
    parent::setUp();

    $this->configFactory = $this->prophesize(ConfigFactoryInterface::class);
  }

  /**
   * Tests the destination URI of a preview.
   *
   * @see \Drupal\pdfpreview\PDFPreviewGenerator::getDestinationURI()
   */
  public function testGetDestinationUri(): void {
    $filename = 'Test File.pdf';
    $id = '1234';
    $md5 = '117aa294817277a5c090bf18d515d885';

    $file = $this->getFileStub($filename, $id);
    $generator = $this->getPdfPreviewGenerator();

    $reflection = new \ReflectionClass(PDFPreviewGenerator::class);
    $method = $reflection->getMethod('getDestinationURI');

    $file_config = $this->prophesize(ImmutableConfig::class);
    $this->configFactory->get('system.file')->willReturn($file_config->reveal());
    $file_config->get('default_scheme')->willReturn('public');

    $config = $this->prophesize(ImmutableConfig::class);
    $this->configFactory->get('pdfpreview.settings')->willReturn($config->reveal());
    $config->get('path')->willReturn('pdfpreview');

    // MD5 filename, JPG.
    $config->get('filenames')->willReturn('md5');
    $config->get('type')->willReturn('jpg');
    $filename_md5_jpg = 'public://pdfpreview/' . $md5 . '.jpg';
    $this->assertEquals($filename_md5_jpg, $method->invoke($generator, $file));

    // MD5 filename, PNG.
    $config->get('type')->willReturn('png');
    $filename_md5_png = 'public://pdfpreview/' . $md5 . '.png';
    $this->assertEquals($filename_md5_png, $method->invoke($generator, $file));

    // Human filename, PNG.
    $config->get('filenames')->willReturn('human');
    $filename_human_png = 'public://pdfpreview/1234-test-file.png';
    $this->assertEquals($filename_human_png, $method->invoke($generator, $file));
  }

  /**
   * Gets a PDF Preview Generator for testing.
   *
   * @return \Drupal\pdfpreview\PDFPreviewGenerator
   *   PDF Preview Generator with stubbed dependencies.
   */
  protected function getPdfPreviewGenerator() {
    $file_system = $this->createStub(FileSystem::class);
    $file_system
      ->method('basename')
      ->willReturn('Test File');
    $transliteration = $this->createStub(TransliterationInterface::class);
    $transliteration
      ->method('transliterate')
      ->willReturn('test-file');

    $image_toolkit_manager = $this->createStub(ImageToolkitManager::class);

    $language = $this->createStub(Language::class);
    $language
      ->method('getId')
      ->willReturn('en');

    $language_manager = $this->createStub(LanguageManager::class);
    $language_manager
      ->method('getCurrentLanguage')
      ->willReturn($language);

    return new PDFPreviewGenerator(
      $this->configFactory->reveal(),
      $file_system,
      $transliteration,
      $image_toolkit_manager,
      $language_manager,
    );
  }

  /**
   * Gets a stubbed file for testing.
   *
   * @param string $filename
   *   The filename.
   * @param int $id
   *   The file id.
   *
   * @return \Drupal\file\FileInterface
   *   The stubbed file.
   */
  protected function getFileStub($filename, $id) {
    $file = $this->createStub(File::class);
    $file->method('id')->willReturn($id);
    $file->method('getFileUri')->willReturn('public://' . $filename);
    return $file;
  }

}
