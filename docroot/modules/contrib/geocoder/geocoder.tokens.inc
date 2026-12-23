<?php

/**
 * @file
 * Token definitions for the Geocoder module.
 */

declare(strict_types=1);

use Drupal\Core\Hook\Attribute\LegacyHook;
use Drupal\Core\Render\BubbleableMetadata;
use Drupal\geocoder\Hook\GeocoderTokensHooks;

/**
 * Implements hook_token_info().
 */
#[LegacyHook]
function geocoder_token_info(): array {
  return \Drupal::service(GeocoderTokensHooks::class)->tokenInfo();
}

/**
 * Implements hook_tokens().
 */
#[LegacyHook]
function geocoder_tokens(string $type, array $tokens, array $data, array $options, BubbleableMetadata $bubbleable_metadata): array {
  return \Drupal::service(GeocoderTokensHooks::class)->tokens($type, $tokens, $data, $options, $bubbleable_metadata);
}
