<?php

namespace Drupal\ai_detector\Controller;

use Drupal\ai_detector\Service\AiDetectorClient;
use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * The route the editor posts to. The route requires the "use ai detector"
 * permission, a POST and the X-CSRF-Token header, so by the time this runs the
 * user is known; the API key is added here and never leaves the server.
 */
final class CheckController extends ControllerBase {

  public function __construct(private readonly AiDetectorClient $client) {}

  public static function create(ContainerInterface $container): static {
    return new static($container->get('ai_detector.client'));
  }

  public function check(Request $request): JsonResponse {
    $payload = json_decode($request->getContent(), TRUE);
    $text = is_array($payload) ? ($payload['text'] ?? NULL) : NULL;
    if (!is_string($text)) {
      return $this->respond(400, ['success' => FALSE, 'error' => ['message' => 'Send the text as JSON: {"text": "..."}.']]);
    }

    return $this->respond(...$this->client->check($text));
  }

  private function respond(int $status, array $body): JsonResponse {
    $response = new JsonResponse($body, $status);
    $response->setPrivate();
    $response->headers->addCacheControlDirective('no-store');

    return $response;
  }

}
