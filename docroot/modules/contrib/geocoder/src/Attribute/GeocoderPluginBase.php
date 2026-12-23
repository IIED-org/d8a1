<?php

namespace Drupal\geocoder\Attribute;

use Drupal\Component\Plugin\Attribute\Plugin;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines the base attribute for geocoder plugins.
 */
abstract class GeocoderPluginBase extends Plugin {

  /**
   * Constructs a GeocoderPluginBase attribute.
   *
   * @param string $id
   *   The plugin ID.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup|string $name
   *   The human-readable name of the geocoder plugin.
   * @param class-string|null $deriver
   *   (optional) The deriver class.
   */
  public function __construct(
    public readonly string $id,
    public readonly TranslatableMarkup|string $name,
    public readonly ?string $deriver = NULL,
  ) {}

  /**
   * {@inheritdoc}
   *
   * Optional properties left to NULL are removed from the definition, as the
   * annotation based discovery did, to keep the plugin definitions unchanged.
   */
  public function get(): array|object {
    return array_filter(parent::get(), static fn ($value) => $value !== NULL);
  }

}
