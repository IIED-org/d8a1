<?php

declare(strict_types=1);

namespace Drupal\Tests\pdfpreview\Kernel;

use Drupal\entity_test\Entity\EntityTest;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\file\Entity\File;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the PDF Preview field formatter.
 */
#[Group('pdfpreview')]
#[RunTestsInSeparateProcesses]
final class PdfPreviewFormatterTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'entity_test',
    'field',
    'file',
    'file_mdm',
    'image',
    'imagemagick',
    'pdfpreview',
    'sophron',
    'system',
    'user',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['pdfpreview']);
    $this->installEntitySchema('entity_test');
    $this->installEntitySchema('file');
    $this->installEntitySchema('user');
    $this->installSchema('file', ['file_usage']);

    FieldStorageConfig::create([
      'entity_type' => 'entity_test',
      'field_name' => 'field_file',
      'type' => 'file',
    ])->save();
    FieldConfig::create([
      'entity_type' => 'entity_test',
      'bundle' => 'entity_test',
      'field_name' => 'field_file',
      'settings' => ['description_field' => TRUE],
    ])->save();
  }

  /**
   * Tests the wrapper markup around a file that is not a PDF.
   */
  public function testWrapper(): void {
    file_put_contents('public://example.txt', 'Example');
    $file = File::create(['uri' => 'public://example.txt']);
    $file->save();
    $entity = EntityTest::create([
      'field_file' => [
        'target_id' => $file->id(),
        'description' => 'Example description',
      ],
    ]);
    $entity->save();

    $build = $entity->get('field_file')->view([
      'type' => 'pdfpreview',
      'settings' => [
        'show_description' => TRUE,
        'tag' => 'div',
      ],
    ]);
    $this->render($build);

    $wrapper = $this->cssSelect('div.pdfpreview#pdfpreview-' . $file->id());
    $this->assertCount(1, $wrapper);
    $this->assertCount(1, $wrapper[0]->xpath('div[@class="pdfpreview-image-wrapper"]'));
    $this->assertStringContainsString('Example description', (string) $wrapper[0]->asXML());
  }

}
