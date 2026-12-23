<?php

namespace Drupal\Tests\geocoder_field\Kernel;

use Drupal\content_moderation\Plugin\WorkflowType\ContentModerationInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\geocoder\Entity\GeocoderProvider;
use Drupal\geocoder_field\Plugin\QueueWorker\GeocoderField;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;
use Drupal\node\NodeStorageInterface;
use Drupal\Tests\content_moderation\Traits\ContentModerationTestTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the geocoder queue worker on moderated content.
 *
 * @group geocoder
 *
 * @see https://www.drupal.org/i/3624779
 */
#[Group('geocoder')]
#[RunTestsInSeparateProcesses]
class GeocoderFieldQueueModerationTest extends KernelTestBase {

  use ContentModerationTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'text',
    'filter',
    'node',
    'workflows',
    'content_moderation',
    'geocoder',
    'geocoder_field',
    'geocoder_test_provider',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('content_moderation_state');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['filter', 'node', 'content_moderation', 'geocoder']);

    // Geocode through the queue, so nothing is geocoded on save.
    $this->config('geocoder.settings')->set('queue', TRUE)->save();

    NodeType::create(['type' => 'article', 'name' => 'Article'])->save();
    $workflow = $this->createEditorialWorkflow();
    $type_plugin = $workflow->getTypePlugin();
    $this->assertInstanceOf(ContentModerationInterface::class, $type_plugin);
    $type_plugin->addEntityTypeAndBundle('node', 'article');
    $workflow->save();

    GeocoderProvider::create([
      'id' => 'test_provider',
      'plugin' => 'geocoder_test_provider',
    ])->save();

    foreach (['field_address', 'field_geo'] as $field_name) {
      FieldStorageConfig::create([
        'field_name' => $field_name,
        'entity_type' => 'node',
        'type' => 'string',
      ])->save();
    }
    FieldConfig::create([
      'field_name' => 'field_address',
      'entity_type' => 'node',
      'bundle' => 'article',
    ])->save();
    FieldConfig::create([
      'field_name' => 'field_geo',
      'entity_type' => 'node',
      'bundle' => 'article',
      'third_party_settings' => [
        'geocoder_field' => [
          'method' => 'geocode',
          'weight' => 0,
          'field' => 'field_address',
          'skip_not_empty_value' => FALSE,
          'disabled' => FALSE,
          'hidden' => FALSE,
          'providers' => ['test_provider'],
          'dumper' => 'wkt',
          'delta_handling' => 'default',
          'failure' => [
            'handling' => 'preserve',
            'status_message' => FALSE,
            'log' => FALSE,
          ],
        ],
      ],
    ])->save();
  }

  /**
   * Gets the node storage.
   *
   * @return \Drupal\node\NodeStorageInterface
   *   The node storage.
   */
  protected function nodeStorage(): NodeStorageInterface {
    return $this->container->get('entity_type.manager')->getStorage('node');
  }

  /**
   * Tests a published node without a forward revision.
   */
  public function testPublishedOnly(): void {
    $node = $this->createPublishedNode();
    $published_revision_id = $node->getRevisionId();

    $this->runGeocoderQueue();

    $default = $this->reloadDefault($node);
    $this->assertEquals($published_revision_id, $default->getRevisionId());
    $this->assertSame(1, $this->countRevisions($default));
    $this->assertGeocoded($default);
  }

  /**
   * Tests a forward draft that shares its geocoder sources with the default.
   */
  public function testForwardDraftWithSameSources(): void {
    $node = $this->createPublishedNode();
    $published_revision_id = $node->getRevisionId();
    $draft_revision_id = $this->createDraft($node, ['title' => 'Draft title']);

    $this->runGeocoderQueue();

    $this->assertRevisionsUnchanged($node, $published_revision_id, $draft_revision_id);
    $this->assertGeocoded($this->reloadDefault($node));
    $this->assertGeocoded($this->nodeStorage()->loadRevision($draft_revision_id));
  }

  /**
   * Tests a forward draft whose geocoder sources differ from the default.
   */
  public function testForwardDraftWithDifferentSources(): void {
    $node = $this->createPublishedNode();
    $published_revision_id = $node->getRevisionId();
    $draft_revision_id = $this->createDraft($node, ['field_address' => '20 Rue de Rivoli, Paris']);

    $this->runGeocoderQueue();

    $this->assertRevisionsUnchanged($node, $published_revision_id, $draft_revision_id);
    $default = $this->reloadDefault($node);
    $this->assertEquals('10 Avenue Gambetta, Paris', $default->get('field_address')->value);
    $this->assertGeocoded($default);
    $this->assertGeocoded($this->nodeStorage()->loadRevision($draft_revision_id));
  }

  /**
   * Creates a published article node.
   *
   * @return \Drupal\node\NodeInterface
   *   The saved node.
   */
  protected function createPublishedNode(): NodeInterface {
    $node = Node::create([
      'type' => 'article',
      'title' => 'Published title',
      'field_address' => '10 Avenue Gambetta, Paris',
      'moderation_state' => 'published',
    ]);
    $node->save();
    $this->assertTrue($node->get('field_geo')->isEmpty(), 'Nothing is geocoded on save when the queue is enabled.');
    return $node;
  }

  /**
   * Saves a forward draft of a node.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The published node.
   * @param array $values
   *   The field values to change in the draft.
   *
   * @return int|string
   *   The draft revision ID.
   */
  protected function createDraft(NodeInterface $node, array $values): int|string {
    $draft = $this->nodeStorage()->createRevision($this->reloadDefault($node), FALSE);
    $this->assertInstanceOf(NodeInterface::class, $draft);
    foreach ($values as $field_name => $value) {
      $draft->set($field_name, $value);
    }
    $draft->set('moderation_state', 'draft');
    $draft->save();
    $this->assertFalse($draft->isDefaultRevision());
    return $draft->getRevisionId();
  }

  /**
   * Processes every item in the geocoder queue.
   */
  protected function runGeocoderQueue(): void {
    $queue = $this->container->get('queue')->get(GeocoderField::ID);
    $this->assertGreaterThan(0, $queue->numberOfItems());
    $worker = $this->container->get('plugin.manager.queue_worker')->createInstance(GeocoderField::ID);
    while (is_object($item = $queue->claimItem())) {
      $worker->processItem($item->data);
      $queue->deleteItem($item);
    }
  }

  /**
   * Reloads the default revision of a node.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The node.
   *
   * @return \Drupal\node\NodeInterface
   *   The default revision, loaded from storage.
   */
  protected function reloadDefault(NodeInterface $node): NodeInterface {
    $this->nodeStorage()->resetCache([$node->id()]);
    return $this->nodeStorage()->load($node->id());
  }

  /**
   * Asserts the queue created no revision and kept the draft as latest.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The node.
   * @param int|string $published_revision_id
   *   The expected default revision ID.
   * @param int|string $draft_revision_id
   *   The expected latest revision ID.
   */
  protected function assertRevisionsUnchanged(NodeInterface $node, int|string $published_revision_id, int|string $draft_revision_id): void {
    $default = $this->reloadDefault($node);
    $this->assertEquals($published_revision_id, $default->getRevisionId());
    $this->assertEquals($draft_revision_id, $this->nodeStorage()->getLatestRevisionId($node->id()));
    $this->assertSame(2, $this->countRevisions($default));
  }

  /**
   * Counts the revisions of a node.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The node.
   *
   * @return int
   *   The number of revisions stored for the node.
   */
  protected function countRevisions(NodeInterface $node): int {
    return (int) $this->nodeStorage()->getQuery()
      ->allRevisions()
      ->accessCheck(FALSE)
      ->condition('nid', $node->id())
      ->count()
      ->execute();
  }

  /**
   * Asserts a revision holds the point returned by the mock provider.
   *
   * @param \Drupal\node\NodeInterface $revision
   *   The node revision.
   */
  protected function assertGeocoded(NodeInterface $revision): void {
    $value = (string) $revision->get('field_geo')->value;
    $this->assertStringContainsString('POINT', $value);
    $this->assertStringContainsString('48.863', $value);
  }

}
