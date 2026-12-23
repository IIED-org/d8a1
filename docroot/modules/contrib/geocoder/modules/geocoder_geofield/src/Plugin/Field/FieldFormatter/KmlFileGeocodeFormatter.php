<?php

namespace Drupal\geocoder_geofield\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Plugin implementation of the "Geocode KML" formatter for File fields.
 */
#[FieldFormatter(
  id: 'geocoder_geocode_formatter_kmlfile',
  label: new TranslatableMarkup('Geocode KML'),
  description: new TranslatableMarkup('Renders valid KML data from the file content in the chosen format'),
  field_types: [
    'file',
  ],
)]
class KmlFileGeocodeFormatter extends GeoPhpGeocodeFormatter {

  /**
   * Unique Geocoder Plugin used by this formatter.
   *
   * @var string
   */
  protected $formatterPlugin = 'kmlfile';

}
