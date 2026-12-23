<?php

declare(strict_types=1);

namespace Drupal\geocoder\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Render\BubbleableMetadata;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Token hook implementations for geocoder.
 */
class GeocoderTokensHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_token_info().
   */
  #[Hook('token_info')]
  public function tokenInfo(): array {
    return [
      'types' => [
        'geocoder' => [
          'name' => $this->t('Geocoder'),
          'description' => $this->t('Tokens provided by the Geocoder module.'),
        ],
      ],
      'tokens' => [
        'geocoder' => [
          'site-uuid' => [
            'name' => $this->t('Site UUID'),
            'description' => $this->t('The unique identifier (UUID) of the site, from system.site configuration.'),
          ],
        ],
      ],
    ];
  }

  /**
   * Implements hook_tokens().
   */
  #[Hook('tokens')]
  public function tokens(string $type, array $tokens, array $data, array $options, BubbleableMetadata $bubbleable_metadata): array {
    $replacements = [];
    if ($type === 'geocoder' && !empty($data['geocoder'])) {
      foreach ($tokens as $name => $original) {
        if ($name === 'site-uuid' && isset($data['geocoder']['site_uuid'])) {
          $replacements[$original] = $data['geocoder']['site_uuid'];
        }
      }
    }
    return $replacements;
  }

}
