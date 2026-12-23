<?php

namespace Drupal\geocoder\Attribute;

use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines a geocoder dumper attribute for plugin discovery.
 *
 * Plugin Namespace: Plugin\Geocoder\Dumper.
 *
 * @see plugin_api
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
class GeocoderDumper extends GeocoderPluginBase {

  /**
   * Constructs a GeocoderDumper attribute.
   *
   * @param string $id
   *   The plugin ID.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup|string $name
   *   The human-readable name of the geocoder plugin.
   * @param class-string|null $handler
   *   The fully qualified class name of the plugin handler.
   * @param class-string|null $deriver
   *   (optional) The deriver class.
   */
  public function __construct(
    string $id,
    TranslatableMarkup|string $name,
    public readonly ?string $handler = NULL,
    ?string $deriver = NULL,
  ) {
    parent::__construct($id, $name, $deriver);
  }

}
