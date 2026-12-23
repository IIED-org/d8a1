<?php

namespace Drupal\geocoder_geofield\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Plugin implementation of the "Geocode GeoJson" formatter for File fields.
 */
#[FieldFormatter(
  id: 'geocoder_geocode_formatter_geojsonfile',
  label: new TranslatableMarkup('Geocode GeoJson'),
  description: new TranslatableMarkup('Renders valid GeoJson data from the file content in the chosen format'),
  field_types: [
    'file',
  ],
)]
class GeoJsonFileGeocodeFormatter extends GeoPhpGeocodeFormatter {

  /**
   * Unique Geocoder Plugin used by this formatter.
   *
   * @var string
   */
  protected $formatterPlugin = 'geojsonfile';

}
