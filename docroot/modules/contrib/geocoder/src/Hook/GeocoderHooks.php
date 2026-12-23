<?php

declare(strict_types=1);

namespace Drupal\geocoder\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Hook implementations for geocoder.
 */
class GeocoderHooks {

  /**
   * Constructs a GeocoderHooks object.
   *
   * @param \Drupal\Core\Render\RendererInterface $renderer
   *   The renderer service.
   * @param object $classLoader
   *   The class loader service.
   */
  public function __construct(
    protected RendererInterface $renderer,
    #[Autowire(service: 'class_loader')]
    protected object $classLoader,
  ) {}

  /**
   * Implements hook_theme().
   */
  #[Hook('theme')]
  public function theme($existing, $type, $theme, $path): array {
    return [
      'geocoder_help' => [
        'template' => 'help',
        'variables' => [],
      ],
    ];
  }

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help($route_name, RouteMatchInterface $route_match) {
    switch ($route_name) {
      // Main module help for the geocoder module.
      case 'help.page.geocoder':
        $element = [
          '#theme' => 'geocoder_help',
        ];
        return $this->renderer->render($element);

      default:
        return '';
    }
  }

  /**
   * Implements hook_geocoder_provider_info_alter().
   */
  #[Hook('geocoder_provider_info_alter')]
  public function geocoderProviderInfoAlter(array &$plugins): void {
    // If composer is caching plugin locations remove them.
    // @see https://www.drupal.org/project/drupal/issues/3230708
    if (method_exists($this->classLoader, 'getApcuPrefix') &&
      function_exists('apcu_delete') &&
      ($apcu_prefix = $this->classLoader->getApcuPrefix()) !== NULL
    ) {
      $apcu_cache_keys = [];
      foreach ($plugins as $plugin) {
        if (!empty($plugin['handler'])) {
          $apcu_cache_keys[] = $apcu_prefix . $plugin['handler'];
        }
      }
      if ($apcu_cache_keys !== []) {
        apcu_delete($apcu_cache_keys);
      }
    }

    // Remove plugins for which the providers are not installed.
    $plugins = array_filter($plugins, function (array $plugin): bool {
      return empty($plugin['handler']) || class_exists($plugin['handler']);
    });
  }

  /**
   * Implements hook_geocode_country_code_alter().
   *
   * Geopunt only works for Belgium, but doesn't include the country in the API
   * response, which may result in unexpected behaviour e.g. Reverse geocoding
   * and saving the result in an address field, since a country is required for
   * address field to work.
   */
  #[Hook('geocode_country_code_alter')]
  public function geocodeCountryCodeAlter(string &$country_code, array $geojson_array): void {
    if (isset($geojson_array['properties']['providedBy']) && $geojson_array['properties']['providedBy'] === 'geopunt') {
      $country_code = 'BE';
    }
  }

}
