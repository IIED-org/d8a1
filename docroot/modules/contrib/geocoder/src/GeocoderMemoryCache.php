<?php

declare(strict_types=1);

namespace Drupal\geocoder;

/**
 * Stores Geocoder values for the length of the current request.
 *
 * Uses the core "cache.memory" bin where it exists, and falls back to
 * drupal_static() on the older core versions that lack it, where
 * drupal_static() is not deprecated yet.
 *
 * @internal
 */
final class GeocoderMemoryCache {

  /**
   * Gets a value from the request memory cache.
   *
   * @param string $cid
   *   The cache ID.
   * @param mixed $default
   *   The value to return when nothing is stored for the cache ID.
   *
   * @return mixed
   *   The stored value, or the default value.
   */
  public static function get(string $cid, mixed $default = NULL): mixed {
    if (\Drupal::hasService('cache.memory')) {
      $cache = \Drupal::service('cache.memory')->get($cid);
      return $cache ? $cache->data : $default;
    }
    $value = &drupal_static($cid, $default);
    return $value;
  }

  /**
   * Sets a value in the request memory cache.
   *
   * @param string $cid
   *   The cache ID.
   * @param mixed $value
   *   The value to store.
   */
  public static function set(string $cid, mixed $value): void {
    if (\Drupal::hasService('cache.memory')) {
      \Drupal::service('cache.memory')->set($cid, $value);
      return;
    }
    $static = &drupal_static($cid);
    $static = $value;
  }

}
