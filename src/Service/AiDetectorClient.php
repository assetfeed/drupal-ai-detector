<?php

namespace Drupal\ai_detector\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\RequestException;

/**
 * One request to the AssetFeed AI detector per check. The text is sent and forgotten: nothing is stored here.
 */
final class AiDetectorClient {

  public const ENDPOINT = 'https://api.assetfeed.com/api/v1/ai-detector/checks';

  /** The longest text one check may carry, in characters (the cap of the other AssetFeed editor plugins). */
  public const MAX_CHARS = 200000;

  /** Names only the plugin, never the site. */
  public const USER_AGENT = 'AI-Detector-by-AssetFeed-Drupal/0.1.0';

  public function __construct(
    private readonly ClientInterface $http,
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * @return array{0:int,1:array}
   *   The HTTP status to answer the browser with, and a body in the API's
   *   shape: {success, data} on success, {success: false, error: {message}}
   *   otherwise.
   */
  public function check(string $text): array {
    $text = trim($text);
    if ($text === '') {
      return [200, ['success' => TRUE, 'data' => ['status' => 'too_short']]];
    }
    if (mb_strlen($text) > self::MAX_CHARS) {
      return $this->failure(413, 'The text is too long to check.');
    }
    $settings = $this->configFactory->get('ai_detector.settings');
    $key = (string) $settings->get('api_key');
    // Not in the form: only settings.php or config (self-hosted proxy, tests).
    $endpoint = (string) ($settings->get('endpoint') ?: self::ENDPOINT);
    if ($key === '') {
      return $this->failure(400, 'Enter the AssetFeed API key in the AI detector settings (Configuration, Content authoring).');
    }
    $scheme = parse_url($endpoint, PHP_URL_SCHEME);
    $host = parse_url($endpoint, PHP_URL_HOST);
    if ($scheme !== 'https' && !($scheme === 'http' && in_array($host, ['localhost', '127.0.0.1', '[::1]'], TRUE))) {
      return $this->failure(500, 'The AI detector endpoint must use https.');
    }

    try {
      $response = $this->http->request('POST', $endpoint, [
        'headers' => [
          'X-Api-Token' => $key,
          'Accept' => 'application/json',
          'User-Agent' => self::USER_AGENT,
        ],
        'json' => ['text' => $text],
        'http_errors' => FALSE,
        'timeout' => 60,
        'connect_timeout' => 10,
        // A redirect would carry the API key to another host.
        'allow_redirects' => FALSE,
      ]);
      $status = $response->getStatusCode();
      $raw = (string) $response->getBody();
    }
    catch (\Throwable $e) {
      // The message of a Guzzle exception can carry the request headers; never pass it on.
      return $this->failure(502, 'Could not reach the AI detector.');
    }

    $body = json_decode($raw, TRUE);
    $data = is_array($body) ? ($body['data'] ?? NULL) : NULL;
    if ($status >= 200 && $status < 300 && is_array($body) && ($body['success'] ?? FALSE) === TRUE && is_array($data) && isset($data['status'])) {
      return [200, ['success' => TRUE, 'data' => $data]];
    }

    return match ($status) {
      401 => $this->failure(502, 'AssetFeed rejected the API key.'),
      402 => $this->failure(402, 'Not enough credits for this check.'),
      429 => $this->failure(429, 'Too many checks at once. Try again in a minute.'),
      503 => $this->failure(503, 'The detector is busy, try again in a minute.'),
      default => $this->failure(502, 'Could not reach the AI detector.'),
    };
  }

  private function failure(int $status, string $message): array {
    return [$status, ['success' => FALSE, 'error' => ['message' => $message]]];
  }

}
