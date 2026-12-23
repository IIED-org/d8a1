<?php

declare(strict_types=1);

namespace Drupal\geocoder\Http;

use GuzzleHttp\ClientInterface as GuzzleClientInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * PSR-18 HTTP client for the Geocoder providers, based on core http_client.
 *
 * It replaces the php-http/guzzle7-adapter, which only supports Guzzle 7,
 * while Drupal 12 ships Guzzle 8. Like that adapter, it sends the requests
 * with the default options of the core http_client service (proxy, timeout,
 * redirects and HTTP errors), so it works with both Guzzle 7 and Guzzle 8.
 */
class GeocoderHttpClient implements ClientInterface {

  /**
   * Constructs a GeocoderHttpClient object.
   *
   * @param \GuzzleHttp\ClientInterface $httpClient
   *   The core http_client service.
   */
  public function __construct(
    protected GuzzleClientInterface $httpClient,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function sendRequest(RequestInterface $request): ResponseInterface {
    return $this->httpClient->send($request);
  }

}
