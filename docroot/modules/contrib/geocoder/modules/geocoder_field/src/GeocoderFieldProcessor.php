<?php

namespace Drupal\geocoder_field;

use Drupal\Component\Plugin\Exception\PluginException;
use Drupal\Core\Entity\FieldableEntityInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Field\FieldConfigInterface;
use Drupal\Core\Locale\CountryManagerInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\geocoder\DumperPluginManager;
use Drupal\geocoder\Entity\GeocoderProvider;
use Drupal\geocoder\GeocoderInterface;
use Drupal\geofield\GeoPHP\GeoPHPInterface;
use Geocoder\Model\AddressCollection;
use Psr\Log\LoggerInterface;

/**
 * Geocodes and reverse geocodes the geocoder fields of an entity.
 */
class GeocoderFieldProcessor {

  use StringTranslationTrait;

  /**
   * Constructs a GeocoderFieldProcessor object.
   *
   * @param \Drupal\geocoder_field\PreprocessorPluginManager $preprocessorManager
   *   The geocoder preprocessor plugin manager.
   * @param \Drupal\geocoder\DumperPluginManager $dumperManager
   *   The geocoder dumper plugin manager.
   * @param \Drupal\geocoder\GeocoderInterface $geocoder
   *   The geocoder service.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler.
   * @param \Drupal\Core\Locale\CountryManagerInterface $countryManager
   *   The country manager.
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   The messenger.
   * @param \Psr\Log\LoggerInterface $logger
   *   The geocoder logger channel.
   * @param \Drupal\geofield\GeoPHP\GeoPHPInterface|null $geophp
   *   The geofield geoPHP wrapper, when the geofield module is enabled.
   */
  public function __construct(
    protected PreprocessorPluginManager $preprocessorManager,
    protected DumperPluginManager $dumperManager,
    protected GeocoderInterface $geocoder,
    protected ModuleHandlerInterface $moduleHandler,
    protected CountryManagerInterface $countryManager,
    protected MessengerInterface $messenger,
    protected LoggerInterface $logger,
    protected ?GeoPHPInterface $geophp = NULL,
  ) {}

  /**
   * Processes the geocoder fields of an entity.
   *
   * @param \Drupal\Core\Entity\FieldableEntityInterface $entity
   *   The entity to be processed.
   * @param \Drupal\Core\Field\FieldItemListInterface[] $fields
   *   An ordered list of fields to be (reverse) geocoded.
   *
   * @return bool
   *   TRUE if the entity was changed, FALSE otherwise.
   */
  public function process(FieldableEntityInterface $entity, array $fields): bool {
    $changed = FALSE;

    // EntityInterface::getOriginal() exists since drupal:11.2.0, which also
    // deprecated reading the "original" property. Keep the property fallback
    // for older core versions.
    $original = method_exists($entity, 'getOriginal') ? $entity->getOriginal() : ($entity->original ?? NULL);

    foreach ($fields as $field_name => $field) {
      /** @var \Drupal\Core\Field\FieldConfigInterface $field_config */
      if (!($field_config = $field->getFieldDefinition()) instanceof FieldConfigInterface) {
        // Only configurable fields are subject of geocoding.
        continue;
      }

      $geocoder = $field_config->getThirdPartySettings('geocoder_field');
      if (empty($geocoder['method']) || $geocoder['method'] === 'none') {
        // This field was not configured to geocode/reverse_geocode from/to
        // other field.
        continue;
      }

      $remote_field = !empty($geocoder['field']) ?
        $entity->get($geocoder['field']) :
        NULL;

      if ($remote_field === NULL) {
        continue;
      }

      $original_field = NULL;
      if ($original instanceof FieldableEntityInterface && isset($geocoder['field'])) {
        /** @var \Drupal\Core\Field\FieldItemListInterface $original_field */
        $original_field = $original->get($geocoder['field']);
      }

      // Skip any action if:
      // remote value is null and the field value should be preserved
      // geofield has value and remote field value has not changed.
      if ((empty($remote_field->getValue()) && $geocoder['failure']['handling'] == 'preserve') ||
        (NULL !== $original_field && !$entity->get($field_name)->isEmpty() && $this->preprocessorManager->sourceFieldIsSameOfOriginal($remote_field, $original_field))) {
        continue;
      }

      // First we need to Pre-process field.
      // Note: in case of Address module integration this creates the
      // value as formatted address.
      $this->preprocessorManager->preprocess($remote_field);

      $dumper = NULL;
      try {
        /** @var \Drupal\geocoder\DumperInterface|\Drupal\Component\Plugin\PluginInspectionInterface $dumper */
        $dumper = $this->dumperManager->createInstance($geocoder['dumper']);
      }
      catch (PluginException $e) {
        $this->logger->error($e->getMessage());
      }
      $default_values = clone $entity->get($field_name);
      $result = [];
      $failure_status_message = NULL;
      $providers = GeocoderProvider::loadMultiple($geocoder['providers']);

      // Skip Geocode/Reverse Geocode op if so requested for not empty value.
      if (isset($geocoder['skip_not_empty_value']) && $geocoder['skip_not_empty_value'] && !$default_values->isEmpty()) {
        continue;
      }

      foreach ($remote_field->getValue() as $delta => $value) {
        if ($remote_field->getFieldDefinition()->getType() === 'address_country') {
          $value['value'] = $this->countryManager->getList()[$value['value']];
        }

        /** @var \Geocoder\Model\AddressCollection|\Geometry $geo_collection */
        switch ($geocoder['method']) {
          case 'geocode':
            // Allow others modules to adjust the address string.
            $this->moduleHandler->alter('geocode_entity_field_address_string', $value['value'], $field);

            // Perform a Geocode operation (and define an error message) only in
            // case of a non-empty value to geocode. An empty address string
            // (e.g. a preprocessor that intentionally skips a value) must not
            // trigger a geocode request.
            if (isset($value['value']) && trim((string) $value['value']) !== '') {
              $geo_collection = $this->geocoder->geocode($value['value'], $providers);
              $failure_status_message = $this->t("Unable to geocode '@text'.", ['@text' => $value['value'] ?? '']);
            }
            break;

          case 'reverse_geocode':
            // Allow others modules to adjust the Coordinates to Reverse
            // Geocode.
            $this->moduleHandler->alter('reverse_geocode_entity_field_coordinates', $value['lat'], $value['lon'], $field);

            // Perform a Reverse Geocode operation (and define an error message)
            // only in case of value to reverse geocode.
            if (isset($value['lat']) && isset($value['lon'])) {
              $failure_status_message = $this->t('Unable to reverse geocode the <em>@field_name</em> value.', ['@field_name' => $field_name]);
              $geo_collection = $this->geocoder->reverse($value['lat'], $value['lon'], $providers);
            }
            break;

          default:
        }

        if (isset($dumper) && isset($geo_collection) && !$geo_collection->isEmpty()) {

          // Normally each geocode/reverse op would return an AddressCollection.
          if ($geo_collection instanceof AddressCollection) {
            switch ($geocoder['delta_handling']) {
              // Single-to-multiple handling - if we can, explode out the
              // component geometries.
              case 's_to_m':
                foreach ($geo_collection->all() as $address) {
                  $this_result = $dumper->dump($address);
                  // Check|Fix some incompatibility between Dumper output and
                  // Field Config.
                  $this->dumperManager->fixDumperFieldIncompatibility($this_result, $dumper, $field_config);
                  $result[] = $this_result;
                }
                break;

              // Default delta handling: just pass one delta to the next.
              default:
                $result[$delta] = $dumper->dump($geo_collection->first());

                // Check|Fix some incompatibility between Dumper output and
                // Field Config.
                $this->dumperManager->fixDumperFieldIncompatibility($result[$delta], $dumper, $field_config);

                // If an Address field is being processed, transform its Dumper
                // result into array to comply to Address entity->set Api.
                if ($field_config->getType() == 'address' && $dumper->getPluginId() == 'geojson') {
                  $result[$delta] = $this->dumperManager->setAddressFieldFromGeojson($result[$delta]);
                }
                // Or an Address Country field is being processed ...
                if ($field_config->getType() === 'address_country' && $dumper->getPluginId() === 'geojson') {
                  $result[$delta] = $this->dumperManager->setCountryFromGeojson($result[$delta]);
                }
            }
            continue;
          }
          // But some specific geocode/reverse ops (such as GPX geocode) might
          // return Geometry/GeometryCollection, and this may be managed if
          // the chosen dumper id equals a possible geofield.geophp adapter.
          elseif ($geo_collection instanceof \Geometry && $this->geophp !== NULL && array_key_exists($dumper->getPluginId(), $this->geophp->getAdapterMap())) {
            // Single-to-multiple handling - if we can, explode out the
            // component geometries.
            if ($geo_collection instanceof \GeometryCollection && $geocoder['delta_handling'] == 's_to_m') {
              /** @var \GeometryCollection $geo_collection */
              if ($geo_collection instanceof \GeometryCollection) {
                $components = $geo_collection->getComponents();
                /** @var \Geometry $component */
                foreach ($components as $component) {
                  $this_result = $component->out($dumper->getPluginId());
                  // Check|Fix some incompatibility between Dumper output and
                  // Field Config.
                  $this->dumperManager->fixDumperFieldIncompatibility($this_result, $dumper, $field_config);
                  $result[] = $this_result;
                }
              }
            }
            else {
              $result[] = $geo_collection->out($dumper->getPluginId());
              // Check|Fix some incompatibility between result and Field Config.
              $this->dumperManager->fixDumperFieldIncompatibility($result[$delta], $dumper, $field_config);
            }
            continue;
          }
        }

        switch ($geocoder['failure']['handling']) {
          case 'preserve':
            $result[$delta] = isset($default_values[$delta]) ?
              $default_values[$delta]->getValue() : NULL;
            break;

          case 'empty':
            $result[$delta] = NULL;
            break;
        }

        // Display a status message.
        if ($failure_status_message !== NULL && $geocoder['failure']['status_message']) {
          $this->messenger->addWarning($failure_status_message);
        }

        // Log the failure.
        if ($failure_status_message !== NULL && $geocoder['failure']['log']) {
          $this->logger->warning($failure_status_message);
        }
      }

      $entity->set($field_name, $result);
      if (!$entity->get($field_name)->filterEmptyItems()->equals($default_values)) {
        $changed = TRUE;
      }
    }

    return $changed;
  }

}
