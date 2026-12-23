<?php

namespace Drupal\geocoder_geofield\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Plugin implementation of the "Geocode GPX" formatter for File fields.
 */
#[FieldFormatter(
  id: 'geocoder_geocode_formatter_gpxfile',
  label: new TranslatableMarkup('Geocode GPX'),
  description: new TranslatableMarkup('Renders valid GPX data from the file content in the chosen format'),
  field_types: [
    'file',
  ],
)]
class GpxFileGeocodeFormatter extends GeoPhpGeocodeFormatter {

  /**
   * Unique Geocoder Plugin used by this formatter.
   *
   * @var string
   */
  protected $formatterPlugin = 'gpxfile';

}
