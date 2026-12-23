<?php

declare(strict_types=1);

namespace Drupal\pdfpreview\Hook;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\pdfpreview\PDFPreviewGenerator;

/**
 * Hook implementations for pdfpreview.
 */
class PdfpreviewHooks {

  public function __construct(
    protected readonly PDFPreviewGenerator $pdfPreviewGenerator,
  ) {}

  /**
   * Implements hook_theme().
   */
  #[Hook('theme')]
  public function theme($existing, $type, $theme, $path): array {
    return [
      'pdfpreview_formatter' => [
        'render element' => 'element',
        'initial preprocess' => static::class . ':preprocessPdfpreviewFormatter',
      ],
    ];
  }

  /**
   * Implements hook_ENTITY_TYPE_update().
   */
  #[Hook('file_update')]
  public function fileUpdate(EntityInterface $file): void {
    $this->pdfPreviewGenerator->updatePDFPreview($file);
  }

  /**
   * Implements hook_ENTITY_TYPE_delete().
   */
  #[Hook('file_delete')]
  public function fileDelete(EntityInterface $file): void {
    $this->pdfPreviewGenerator->deletePDFPreview($file);
  }

  /**
   * Prepares variables for pdfpreview_formatter element templates.
   *
   * Default template: pdfpreview-formatter.html.twig.
   *
   * @param array $variables
   *   An associative array containing:
   *   - element: An associative array containing the properties of the
   *     element.
   */
  public function preprocessPdfpreviewFormatter(array &$variables): void {
    $settings = $variables['element']['#settings'];
    $variables['tag'] = $settings['tag'];
    $variables['fid'] = $variables['element']['#fid'];
    $variables['description'] = $settings['show_description'] ? $variables['element']['#description'] : '';
  }

}
