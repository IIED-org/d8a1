<?php

namespace Drupal\geocoder_annotation_test_provider\Plugin\Geocoder\Provider;

use Drupal\geocoder\ProviderUsingHandlerBase;

/**
 * Provides an annotation based Mock geocoder provider plugin.
 *
 * Kept on purpose, to test the discovery of the annotation based plugins.
 *
 * @GeocoderProvider(
 *   id = "geocoder_annotation_based_test_provider",
 *   name = "Geocoder Test Provider (annotation based)",
 *   handler = "\Drupal\geocoder_test_provider\Geocoder\Provider\MockProvider",
 *   arguments = { }
 * )
 */
class AnnotationBasedMockProvider extends ProviderUsingHandlerBase {}
