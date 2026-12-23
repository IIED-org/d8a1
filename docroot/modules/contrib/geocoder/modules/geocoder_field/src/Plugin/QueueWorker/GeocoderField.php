<?php

namespace Drupal\geocoder_field\Plugin\QueueWorker;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\RevisionableStorageInterface;
use Drupal\Core\Field\FieldConfigInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Queue\Attribute\QueueWorker;
use Drupal\Core\Queue\QueueWorkerBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\geocoder\GeocoderMemoryCache;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Geocodes entities.
 */
#[QueueWorker(
  id: GeocoderField::ID,
  title: new TranslatableMarkup('Geocode entities'),
  cron: ['time' => 15],
)]
class GeocoderField extends QueueWorkerBase implements ContainerFactoryPluginInterface {

  const ID = 'geocoder_field';

  /**
   * The entity repository.
   *
   * @var \Drupal\Core\Entity\EntityRepositoryInterface
   */
  protected $entityRepository;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The preprocessor manager.
   *
   * @var \Drupal\geocoder_field\PreprocessorPluginManager
   */
  protected $preprocessorManager;

  /**
   * The geocoder field processor.
   *
   * @var \Drupal\geocoder_field\GeocoderFieldProcessor
   */
  protected $processor;

  /**
   * {@inheritdoc}
   *
   * @return static
   *   The created instance.
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = new static($configuration, $plugin_id, $plugin_definition);
    $instance->entityRepository = $container->get('entity.repository');
    $instance->entityTypeManager = $container->get('entity_type.manager');
    $instance->preprocessorManager = $container->get('plugin.manager.geocoder.preprocessor');
    $instance->processor = $container->get('geocoder_field.processor');

    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function processItem($data) {
    if (empty($data)) {
      return;
    }

    [$entityTypeId, $entityUuid] = $data;
    $entity = $this->entityRepository->loadEntityByUuid($entityTypeId, $entityUuid);

    if (!$entity instanceof ContentEntityInterface) {
      return;
    }

    // loadEntityByUuid() is the default revision. Geocode the latest one and
    // save it in place, or content moderation creates a new published revision
    // on top of a forward draft.
    $storage = $this->entityTypeManager->getStorage($entityTypeId);
    $latest = $entity;
    if ($entity->getEntityType()->isRevisionable() && $storage instanceof RevisionableStorageInterface) {
      $latest_id = $storage->getLatestRevisionId($entity->id());
      if ($latest_id && (string) $latest_id !== (string) $entity->getRevisionId()) {
        $loaded = $storage->loadRevision($latest_id);
        if ($loaded instanceof ContentEntityInterface) {
          $latest = $loaded;
        }
      }
    }

    // Mark the entity as being saved by the geocoder queue, in the request
    // memory cache. This is going to stop any further processing in the
    // geocoder_field_entity_presave.
    $cid = 'geocoder_queued_entity:' . $entityTypeId . ':' . $entityUuid;
    if (GeocoderMemoryCache::get($cid, FALSE)) {
      return;
    }

    $fields = $this->preprocessorManager->getOrderedGeocodeFields($latest);
    // Compare the sources before geocoding, as preprocessors may alter them.
    $sources_match = $this->sourcesMatch($entity, $latest, $fields);
    if ($this->geocode($latest, $fields)) {
      GeocoderMemoryCache::set($cid, TRUE);
      $this->saveInPlace($latest);
    }

    if ((string) $latest->getRevisionId() === (string) $entity->getRevisionId()) {
      return;
    }

    // A forward revision exists, so the default revision must be geocoded too.
    $published = $storage->load($entity->id());
    if (!$published instanceof ContentEntityInterface || !$published->isDefaultRevision()) {
      return;
    }

    $dirty = FALSE;
    if ($sources_match) {
      // Same sources: reuse the values geocoded on the latest revision, so no
      // further geocoding request is needed.
      foreach (array_keys($fields) as $field_name) {
        if (!$published->hasField($field_name) || $published->get($field_name)->equals($latest->get($field_name))) {
          continue;
        }
        $published->set($field_name, $latest->get($field_name)->getValue());
        $dirty = TRUE;
      }
    }
    else {
      // Different sources: geocode the default revision on its own values.
      $dirty = $this->geocode($published, $this->preprocessorManager->getOrderedGeocodeFields($published));
    }

    if ($dirty) {
      GeocoderMemoryCache::set($cid, TRUE);
      $this->saveInPlace($published);
    }
  }

  /**
   * Geocodes one revision.
   *
   * @param \Drupal\Core\Entity\ContentEntityInterface $entity
   *   The entity revision to geocode.
   * @param \Drupal\Core\Field\FieldItemListInterface[] $fields
   *   Ordered geocoder fields for the revision.
   *
   * @return bool
   *   TRUE when the revision changed.
   */
  protected function geocode(ContentEntityInterface $entity, array $fields): bool {
    if ($fields === []) {
      return FALSE;
    }
    return $this->processor->process($entity, $fields);
  }

  /**
   * Whether the published and latest revisions still share geocode sources.
   *
   * @param \Drupal\Core\Entity\ContentEntityInterface $default
   *   The default (published) revision.
   * @param \Drupal\Core\Entity\ContentEntityInterface $latest
   *   The latest revision.
   * @param \Drupal\Core\Field\FieldItemListInterface[] $fields
   *   Ordered geocoder fields for the latest revision.
   *
   * @return bool
   *   TRUE when every geocoder source field has the same value in both
   *   revisions, FALSE otherwise.
   */
  protected function sourcesMatch(ContentEntityInterface $default, ContentEntityInterface $latest, array $fields): bool {
    $sources = [];
    foreach ($fields as $field) {
      $field_config = $field->getFieldDefinition();
      if (!$field_config instanceof FieldConfigInterface) {
        // Only configurable fields are subject of geocoding.
        continue;
      }
      $source = $field_config->getThirdPartySettings('geocoder_field')['field'] ?? NULL;
      if (is_string($source) && $source !== '') {
        $sources[$source] = $source;
      }
    }
    if ($sources === []) {
      return FALSE;
    }
    foreach ($sources as $source) {
      if (!$default->hasField($source) || !$latest->hasField($source) || !$default->get($source)->equals($latest->get($source))) {
        return FALSE;
      }
    }
    return TRUE;
  }

  /**
   * Saves the loaded revision without creating a new default revision.
   *
   * @param \Drupal\Core\Entity\ContentEntityInterface $entity
   *   The entity revision to save in place.
   */
  protected function saveInPlace(ContentEntityInterface $entity): void {
    $was_default = $entity->isDefaultRevision();
    $entity->setSyncing(TRUE);
    if ($entity->getEntityType()->isRevisionable()) {
      $entity->setNewRevision(FALSE);
      $entity->isDefaultRevision($was_default);
    }
    $entity->save();
  }

}
