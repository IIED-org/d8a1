<?php

/**
 * @file
 * Deprecated procedural functions, kept for backwards compatibility.
 *
 * These functions used to live in geocoder_field.module. They now call the
 * GeocoderFieldHooks and GeocoderFieldProcessor classes. The file is loaded
 * by geocoder_field.module, so that geocoder_field.module itself holds no
 * function without #[LegacyHook].
 */

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\geocoder_field\GeocoderFieldProcessor;
use Drupal\geocoder_field\Hook\GeocoderFieldHooks;

/**
 * Helper function for disable or hide geocode fields.
 *
 * @param \Drupal\Core\Entity\ContentEntityInterface $entity
 *   Entity.
 * @param array $form
 *   Form.
 *
 * @deprecated in geocoder:8.x-4.39 and is removed from geocoder:13.0.0. Use
 *   \Drupal\geocoder_field\Hook\GeocoderFieldHooks::alterFormFields()
 *   instead.
 *
 * @see https://www.drupal.org/project/geocoder/issues/3598569
 */
function _geocoder_field_alter_form_fields(ContentEntityInterface $entity, array &$form) {
  @trigger_error('_geocoder_field_alter_form_fields() is deprecated in geocoder:8.x-4.39 and is removed from geocoder:13.0.0. Use \Drupal\geocoder_field\Hook\GeocoderFieldHooks::alterFormFields() instead. See https://www.drupal.org/project/geocoder/issues/3598569', E_USER_DEPRECATED);
  \Drupal::service(GeocoderFieldHooks::class)->alterFormFields($entity, $form);
}

/**
 * Provides an additional form validation callback for 'field_config_edit_form'.
 *
 * @param array $form
 *   A form API form.
 * @param \Drupal\Core\Form\FormStateInterface $form_state
 *   The form state object.
 *
 * @deprecated in geocoder:8.x-4.39 and is removed from geocoder:13.0.0. Use
 *   \Drupal\geocoder_field\Hook\GeocoderFieldHooks::validateFieldConfigEditForm()
 *   instead.
 *
 * @see https://www.drupal.org/project/geocoder/issues/3598569
 */
function geocoder_field_field_config_edit_form_validate(array $form, FormStateInterface $form_state) {
  @trigger_error('geocoder_field_field_config_edit_form_validate() is deprecated in geocoder:8.x-4.39 and is removed from geocoder:13.0.0. Use \Drupal\geocoder_field\Hook\GeocoderFieldHooks::validateFieldConfigEditForm() instead. See https://www.drupal.org/project/geocoder/issues/3598569', E_USER_DEPRECATED);
  GeocoderFieldHooks::validateFieldConfigEditForm($form, $form_state);
}

/**
 * Processes geocoder field.
 *
 * @param \Drupal\Core\Entity\EntityInterface $entity
 *   The entity to be processed.
 * @param \Drupal\Core\Field\FieldItemListInterface[] $fields
 *   An ordered list of fields to be (reverse) geocoded.
 *
 * @return bool
 *   TRUE if the entity was changed, FALSE otherwise.
 *
 * @deprecated in geocoder:8.x-4.39 and is removed from geocoder:13.0.0. Use
 *   \Drupal\geocoder_field\GeocoderFieldProcessor::process() instead.
 *
 * @see https://www.drupal.org/project/geocoder/issues/3598569
 */
function _geocoder_field_process(EntityInterface $entity, array $fields): bool {
  @trigger_error('_geocoder_field_process() is deprecated in geocoder:8.x-4.39 and is removed from geocoder:13.0.0. Use \Drupal\geocoder_field\GeocoderFieldProcessor::process() instead. See https://www.drupal.org/project/geocoder/issues/3598569', E_USER_DEPRECATED);
  return \Drupal::service(GeocoderFieldProcessor::class)->process($entity, $fields);
}
