<?php

namespace Drupal\geocoder_field\Attribute;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\geocoder\Attribute\GeocoderPluginBase;

/**
 * Defines a geocoder preprocessor attribute for plugin discovery.
 *
 * Plugin Namespace: Plugin\Geocoder\Preprocessor.
 *
 * @see plugin_api
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
class GeocoderPreprocessor extends GeocoderPluginBase {

  /**
   * Constructs a GeocoderPreprocessor attribute.
   *
   * @param string $id
   *   The plugin ID.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup|string $name
   *   The human-readable name of the geocoder preprocessor plugin.
   * @param string[] $field_types
   *   The field types where this plugin applies.
   * @param int $weight
   *   The weight of this preprocessor. Many preprocessors can be called to
   *   pre-process the same field, the weight sets the order they run in.
   * @param class-string|null $deriver
   *   (optional) The deriver class.
   */
  public function __construct(
    string $id,
    TranslatableMarkup|string $name,
    public readonly array $field_types = [],
    public readonly int $weight = 0,
    ?string $deriver = NULL,
  ) {
    parent::__construct($id, $name, $deriver);
  }

}
