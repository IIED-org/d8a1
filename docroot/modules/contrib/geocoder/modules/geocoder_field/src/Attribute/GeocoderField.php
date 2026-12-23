<?php

namespace Drupal\geocoder_field\Attribute;

use Drupal\Component\Plugin\Attribute\Plugin;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines a geocoder field attribute for plugin discovery.
 *
 * Plugin Namespace: Plugin\Geocoder\Field.
 *
 * @see plugin_api
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
class GeocoderField extends Plugin {

  /**
   * Constructs a GeocoderField attribute.
   *
   * @param string $id
   *   The plugin ID.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $label
   *   The human-readable name of the geocoder field plugin.
   * @param string[] $field_types
   *   A list of field types to be handled by this plugin.
   * @param class-string|null $deriver
   *   (optional) The deriver class.
   */
  public function __construct(
    public readonly string $id,
    public readonly TranslatableMarkup $label,
    public readonly array $field_types = [],
    public readonly ?string $deriver = NULL,
  ) {}

}
