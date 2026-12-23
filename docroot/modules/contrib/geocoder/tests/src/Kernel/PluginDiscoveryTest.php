<?php

namespace Drupal\Tests\geocoder\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\KernelTests\KernelTestBase;
use Drupal\geocoder\Form\GeocoderProviderCreationForm;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the discovery of attribute and annotation based geocoder plugins.
 *
 * @group Geocoder
 */
#[Group('Geocoder')]
#[RunTestsInSeparateProcesses]
class PluginDiscoveryTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'field',
    'geocoder',
    'geocoder_field',
    'geocoder_test_provider',
  ];

  /**
   * Tests the definitions of the attribute based provider plugins.
   */
  public function testProviderDefinitions(): void {
    $definitions = $this->container->get('plugin.manager.geocoder.provider')->getDefinitions();

    // A provider ported from an annotation keeps a plain string name, and its
    // unset optional properties are not added to the definition.
    $this->assertArrayHasKey('random', $definitions);
    $this->assertSame('Random', $definitions['random']['name']);
    $this->assertArrayNotHasKey('handler', $definitions['random']);
    $this->assertArrayNotHasKey('throttle', $definitions['random']);
    $this->assertSame([], $definitions['random']['arguments']);

    // An attribute based test provider with a plain string name.
    $this->assertArrayHasKey('geocoder_test_provider', $definitions);
    $this->assertSame('Geocoder Test Provider', $definitions['geocoder_test_provider']['name']);
    $this->assertSame('\Drupal\geocoder_test_provider\Geocoder\Provider\MockProvider', $definitions['geocoder_test_provider']['handler']);

    // Attribute based plugins can use a translatable name.
    $this->assertArrayHasKey('geocoder_attribute_based_test_provider', $definitions);
    $this->assertInstanceOf(TranslatableMarkup::class, $definitions['geocoder_attribute_based_test_provider']['name']);

    // A submodule provider plugin, with a handler class.
    $this->assertArrayHasKey('file', $definitions);
    $this->assertSame('File', $definitions['file']['name']);
    $this->assertSame('\Drupal\geocoder_field\Geocoder\Provider\File', $definitions['file']['handler']);
  }

  /**
   * Tests the discovery of the annotation based provider plugins.
   *
   * Annotation based plugins are deprecated in recent Drupal 11 releases, so
   * the deprecation triggered by their discovery is ignored here.
   */
  #[IgnoreDeprecations]
  public function testAnnotationBasedProviderDefinitions(): void {
    $this->enableModules(['geocoder_annotation_test_provider']);
    $manager = $this->container->get('plugin.manager.geocoder.provider');
    $manager->clearCachedDefinitions();
    $definitions = $manager->getDefinitions();

    $this->assertArrayHasKey('geocoder_annotation_based_test_provider', $definitions);
    $this->assertSame('Geocoder Test Provider (annotation based)', $definitions['geocoder_annotation_based_test_provider']['name']);
    $this->assertSame('\Drupal\geocoder_test_provider\Geocoder\Provider\MockProvider', $definitions['geocoder_annotation_based_test_provider']['handler']);
    // Attribute based plugins are still discovered next to them.
    $this->assertArrayHasKey('geocoder_attribute_based_test_provider', $definitions);
  }

  /**
   * Tests the definitions of the dumper and formatter plugins.
   */
  public function testDumperAndFormatterDefinitions(): void {
    $dumpers = $this->container->get('plugin.manager.geocoder.dumper')->getDefinitions();
    $this->assertArrayHasKey('wkt', $dumpers);
    $this->assertSame('WKT', $dumpers['wkt']['name']);
    $this->assertSame('\Geocoder\Dumper\Wkt', $dumpers['wkt']['handler']);
    $this->assertArrayHasKey('geojson', $dumpers);

    $formatters = $this->container->get('plugin.manager.geocoder.formatter')->getDefinitions();
    $this->assertArrayHasKey('default_formatted_address', $formatters);
    $this->assertSame('Default Formatted Address', $formatters['default_formatted_address']['name']);
  }

  /**
   * Tests the definitions of the geocoder_field plugins.
   */
  public function testGeocoderFieldDefinitions(): void {
    $preprocessors = $this->container->get('plugin.manager.geocoder.preprocessor')->getDefinitions();
    $this->assertSame(['file', 'image'], $preprocessors['file']['field_types']);
    $this->assertSame(0, $preprocessors['file']['weight']);
    $this->assertSame('File', $preprocessors['file']['name']);
    $this->assertArrayHasKey('text', $preprocessors);

    $fields = $this->container->get('geocoder_field.plugin.manager.field')->getDefinitions();
    $this->assertArrayHasKey('default', $fields);
    $this->assertInstanceOf(TranslatableMarkup::class, $fields['default']['label']);
    $this->assertContains('string_long', $fields['default']['field_types']);
  }

  /**
   * Tests the provider creation form with mixed string and markup names.
   */
  public function testProviderCreationFormOptions(): void {
    $form_object = GeocoderProviderCreationForm::create($this->container);
    $form = $form_object->buildForm([], new FormState());
    $options = $form['container']['geocoder_provider']['#options'];

    foreach ($options as $option) {
      $this->assertIsString($option);
    }
    $sorted = $options;
    asort($sorted);
    $this->assertSame($sorted, $options);
    $this->assertSame('Geocoder Test Provider (attribute based)', $options['geocoder_attribute_based_test_provider']);
  }

}
