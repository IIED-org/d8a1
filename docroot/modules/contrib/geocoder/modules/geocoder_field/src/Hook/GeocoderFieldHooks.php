<?php

namespace Drupal\geocoder_field\Hook;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\ContentEntityFormInterface;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityFormInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Field\FieldConfigInterface;
use Drupal\Core\Form\FormState;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Queue\QueueFactory;
use Drupal\geocoder\GeocoderMemoryCache;
use Drupal\geocoder_field\GeocoderFieldPluginInterface;
use Drupal\geocoder_field\GeocoderFieldPluginManager;
use Drupal\geocoder_field\GeocoderFieldProcessor;
use Drupal\geocoder_field\Plugin\QueueWorker\GeocoderField;
use Drupal\geocoder_field\PreprocessorPluginManager;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Hook implementations for geocoder_field.
 */
class GeocoderFieldHooks {

  /**
   * Constructs a GeocoderFieldHooks object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   * @param \Symfony\Component\HttpFoundation\RequestStack $requestStack
   *   The request stack.
   * @param \Drupal\Core\Queue\QueueFactory $queueFactory
   *   The queue factory.
   * @param \Drupal\geocoder_field\PreprocessorPluginManager $preprocessorManager
   *   The geocoder preprocessor plugin manager.
   * @param \Drupal\geocoder_field\GeocoderFieldPluginManager $fieldPluginManager
   *   The geocoder field plugin manager.
   * @param \Drupal\geocoder_field\GeocoderFieldProcessor $processor
   *   The geocoder field processor.
   */
  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected RequestStack $requestStack,
    protected QueueFactory $queueFactory,
    protected PreprocessorPluginManager $preprocessorManager,
    protected GeocoderFieldPluginManager $fieldPluginManager,
    protected GeocoderFieldProcessor $processor,
  ) {}

  /**
   * Implements hook_form_alter().
   *
   * Eventually Disable or Hide Geocode Fields.
   */
  #[Hook('form_alter')]
  public function formAlter(array &$form, FormStateInterface $form_state, $form_id): void {
    $entity_form = $form_state->getFormObject();
    if ($entity_form instanceof ContentEntityFormInterface) {
      /** @var \Drupal\Core\Entity\ContentEntityInterface $entity */
      $entity = $entity_form->getEntity();

      $this->alterFormFields($entity, $form);
    }
  }

  /**
   * Implements hook_inline_entity_form_entity_form_alter().
   *
   * Eventually Disable or Hide Geocode Fields.
   */
  #[Hook('inline_entity_form_entity_form_alter')]
  public function inlineEntityFormEntityFormAlter(&$entity_form, FormStateInterface &$form_state): void {
    /** @var \Drupal\Core\Entity\ContentEntityInterface $entity */
    $entity = $entity_form['#entity'];

    $this->alterFormFields($entity, $entity_form);
  }

  /**
   * Implements hook_form_FORM_ID_alter() for field_config_edit_form.
   */
  #[Hook('form_field_config_edit_form_alter')]
  public function formFieldConfigEditFormAlter(array &$form, FormStateInterface $form_state, $form_id): void {
    $form_object = $form_state->getFormObject();
    if (!$form_object instanceof EntityFormInterface) {
      return;
    }
    /** @var \Drupal\Core\Field\FieldConfigInterface $field */
    $field = $form_object->getEntity();

    $field_plugin = $this->fieldPluginManager->getPluginByFieldType($field->getType());
    if ($field_plugin instanceof GeocoderFieldPluginInterface) {
      $form['third_party_settings']['geocoder_field'] = $field_plugin->getSettingsForm($field, $form, $form_state);

      // Temporary store the field plugin to be used in the validation phase.
      $form['third_party_settings']['geocoder_field']['field_plugin'] = [
        '#type' => 'value',
        '#value' => $field_plugin,
      ];
      $form['#validate'][] = [static::class, 'validateFieldConfigEditForm'];
    }
  }

  /**
   * Implements hook_entity_presave().
   */
  #[Hook('entity_presave')]
  public function entityPresave(EntityInterface $entity): void {
    if (!$entity instanceof ContentEntityInterface) {
      return;
    }
    // Check if the $entity is being saved by the geocoder queue, and skip every
    // further processing in that case.
    if (GeocoderMemoryCache::get('geocoder_queued_entity:' . $entity->getEntityTypeId() . ':' . $entity->uuid(), FALSE)) {
      return;
    }

    // Skip any action if requested.
    $geocoder_config = $this->configFactory->get('geocoder.settings');
    $config_disabled = $geocoder_config->get('geocoder_presave_disabled');
    // Check if geocoder presave is disabled at runtime by a request attribute.
    // i.e. via WorkspacePublishingSubscriber
    // (@see https://www.drupal.org/i/3301512)
    $request = $this->requestStack->getCurrentRequest();
    $runtime_disabled = $request?->attributes->get('geocoder_presave_disabled', FALSE) ?? FALSE;
    if ($config_disabled || $runtime_disabled) {
      return;
    }

    $fields = $this->preprocessorManager->getOrderedGeocodeFields($entity);
    // Do nothing if there are no fields to process.
    if ($fields === []) {
      return;
    }

    // If the queue setting is set to true, use a queue.
    if ($geocoder_config->get('queue')) {
      $this->queueFactory->get(GeocoderField::ID)->createItem([$entity->getEntityTypeId(), $entity->uuid()]);
    }
    else {
      $this->processor->process($entity, $fields);
    }
  }

  /**
   * Disables or hides the geocoded fields of an entity form.
   *
   * @param \Drupal\Core\Entity\ContentEntityInterface $entity
   *   The entity of the form.
   * @param array $form
   *   The form, or the inline entity form, to alter.
   */
  public function alterFormFields(ContentEntityInterface $entity, array &$form): void {
    foreach ($entity->getFields() as $field_name => $field) {
      /** @var \Drupal\Core\Field\FieldConfigInterface $field_config */
      if (!($field_config = $field->getFieldDefinition()) instanceof FieldConfigInterface) {
        // Only configurable fields are subject of geocoding.
        continue;
      }

      // Eventually Disable the Geocoded Field.
      $geocoder = $field_config->getThirdPartySettings('geocoder_field');
      if (isset($geocoder['method']) && $geocoder['method'] !== 'none') {
        if (isset($geocoder['disabled']) && $geocoder['disabled'] == TRUE) {
          $form[$field_name]['#disabled'] = TRUE;
        }

        // Eventually Hide the Geocoded Field.
        if (isset($geocoder['hidden']) && $geocoder['hidden'] == TRUE) {
          $form[$field_name]['#access'] = FALSE;
        }
      }
    }
  }

  /**
   * Validates the geocoder settings of the field config edit form.
   *
   * @param array $form
   *   A form API form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state object.
   */
  public static function validateFieldConfigEditForm(array $form, FormStateInterface $form_state): void {
    // Don't store any settings for this field if it's not configured to use
    // geocoding.
    $third_party_settings = $form_state->getValue('third_party_settings');
    if ($third_party_settings['geocoder_field']['method'] === 'none') {
      unset($third_party_settings['geocoder_field']);
      $form_state->setValue('third_party_settings', $third_party_settings);
      return;
    }

    // Clean-up and normalize the provider list.
    $trail = ['third_party_settings', 'geocoder_field', 'providers'];
    $providers = $form_state->getValue($trail);
    if ($providers) {
      $selected_providers = array_keys(
        array_filter(
          $form_state->getValue($trail),
          function ($item) {
            return (bool) $item['checked'];
          }
        )
      );
      $form_state->setValue($trail, $selected_providers);
    }

    // Give a chance to the geocoder field plugin to perform its own validation.
    $geocoder_data = (new FormState())->setValues($form_state->getValue([
      'third_party_settings',
      'geocoder_field',
    ]));
    $trail = ['third_party_settings', 'geocoder_field', 'field_plugin'];

    /** @var \Drupal\geocoder_field\GeocoderFieldPluginInterface $field_plugin */
    $field_plugin = $form_state->getValue($trail);
    $field_plugin->validateSettingsForm($form, $geocoder_data);

    // Update the $form_state with the $geocoder_data possibly altered in the
    // validateSettingsForm method.
    $form_state->setValue(['third_party_settings', 'geocoder_field'], $geocoder_data->getValues());

    // Copy back any error.
    foreach ($geocoder_data->getErrors() as $name => $error) {
      $form_state->setErrorByName($name, $error);
    }

    // Unset temporary field plugin value.
    $form_state->unsetValue($trail);
  }

}
