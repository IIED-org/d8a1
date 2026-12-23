<?php

namespace Drupal\geocoder\Attribute;

use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines a geocoder provider attribute for plugin discovery.
 *
 * Plugin Namespace: Plugin\Geocoder\Provider.
 *
 * @see plugin_api
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
class GeocoderProvider extends GeocoderPluginBase {

  /**
   * Constructs a GeocoderProvider attribute.
   *
   * @param string $id
   *   The plugin ID.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup|string $name
   *   The human-readable name of the geocoder plugin.
   * @param class-string|null $handler
   *   The fully qualified class name of the plugin handler.
   * @param array $arguments
   *   The handler arguments names.
   *
   *   Each item in the array can be defined either as a key-value pair or as
   *   a simple array item. When the argument name is in the key, the
   *   value will contain the default value to be used if the plugin instance
   *   didn't provide a value.
   * @param array|null $throttle
   *   Handler throttle settings.
   *
   *   Associative array where "period" is in seconds and "limit" is the maximum
   *   number of requests allowed during the period.
   *   This property is optional and can be left out.
   * @param class-string|null $deriver
   *   (optional) The deriver class.
   */
  public function __construct(
    string $id,
    TranslatableMarkup|string $name,
    public readonly ?string $handler = NULL,
    public readonly array $arguments = [],
    public readonly ?array $throttle = NULL,
    ?string $deriver = NULL,
  ) {
    parent::__construct($id, $name, $deriver);
  }

}
