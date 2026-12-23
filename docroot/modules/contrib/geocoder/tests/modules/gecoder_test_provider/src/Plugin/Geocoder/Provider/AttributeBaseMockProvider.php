<?php

namespace Drupal\geocoder_test_provider\Plugin\Geocoder\Provider;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\geocoder\Attribute\GeocoderProvider;
use Drupal\geocoder\ProviderUsingHandlerBase;

/**
 * Provides an attribute based Mock geocoder provider plugin.
 */
#[GeocoderProvider(
  id: 'geocoder_attribute_based_test_provider',
  name: new TranslatableMarkup('Geocoder Test Provider (attribute based)'),
  handler: \Drupal\geocoder_test_provider\Geocoder\Provider\MockProvider::class,
  arguments: [],
)]
class AttributeBaseMockProvider extends ProviderUsingHandlerBase {}
