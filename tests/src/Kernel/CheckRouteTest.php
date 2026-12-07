<?php

namespace Drupal\Tests\ai_detector\Kernel;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Symfony\Component\HttpFoundation\Request;

/**
 * The check route: permission, CSRF header, POST only, error mapping. The AssetFeed API is a stub.
 *
 * @group ai_detector
 */
class CheckRouteTest extends KernelTestBase {

  use UserCreationTrait;

  protected static $modules = ['system', 'user', 'ai_detector'];

  /** @var \Psr\Http\Message\RequestInterface[] */
  private array $sent = [];

  private MockHandler $mock;

  public function register(ContainerBuilder $container): void {
    parent::register($container);
    $this->mock = new MockHandler();
    $stack = HandlerStack::create($this->mock);
    $stack->push(Middleware::history($this->sent));
    $container->set('http_client', new Client(['handler' => $stack]));
  }

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['ai_detector']);
    $this->config('ai_detector.settings')->set('api_key', 'secret-key')->save();
  }

  private function call(string $method = 'POST', ?string $body = '{"text":"hello there"}', bool $csrf = TRUE): \Symfony\Component\HttpFoundation\Response {
    $request = $this->request($method, $body);
    if ($csrf) {
      $request->headers->set('X-CSRF-Token', $this->container->get('csrf_token')->get('X-CSRF-Token request header'));
    }

    return $this->container->get('http_kernel')->handle($request);
  }

  /** The CSRF check only applies to requests that carry a session cookie, as a browser's do. */
  private function request(string $method, ?string $body): Request {
    $request = Request::create('/ai-detector/check', $method, [], [], [], [], $body);
    $config = $this->container->get('session_configuration');
    $name = (new \ReflectionMethod($config, 'getName'))->invoke($config, $request);
    $request->cookies->set($name, 'x');

    return $request;
  }

  private function asEditor(): void {
    $this->setUpCurrentUser([], ['use ai detector']);
  }

  public function testAnonymousIsRefused(): void {
    $this->setCurrentUser(new \Drupal\Core\Session\AnonymousUserSession());
    $this->assertSame(403, $this->call()->getStatusCode());
    $this->assertSame(0, $this->mock->count() + count($this->sent));
  }

  public function testUserWithoutPermissionIsRefused(): void {
    $this->setUpCurrentUser([], []);
    $this->assertSame(403, $this->call()->getStatusCode());
    $this->assertCount(0, $this->sent);
  }

  public function testMissingCsrfTokenIsRefused(): void {
    $this->asEditor();
    $this->assertSame(403, $this->call('POST', '{"text":"x"}', FALSE)->getStatusCode());
    $this->assertCount(0, $this->sent);
  }

  public function testWrongCsrfTokenIsRefused(): void {
    $this->asEditor();
    $request = $this->request('POST', '{"text":"x"}');
    $request->headers->set('X-CSRF-Token', 'bogus');
    $this->assertSame(403, $this->container->get('http_kernel')->handle($request)->getStatusCode());
    $this->assertCount(0, $this->sent);
  }

  public function testGetIsNotAllowed(): void {
    $this->asEditor();
    $this->assertSame(405, $this->call('GET', NULL)->getStatusCode());
  }

  public function testCheckForwardsTextWithKeyAndReturnsData(): void {
    $this->asEditor();
    $data = ['status' => 'ok', 'words' => 446, 'ai_fraction' => 0.12, 'windows' => []];
    $this->mock->append(new Response(200, [], json_encode(['success' => TRUE, 'data' => $data])));
    $response = $this->call();
    $this->assertSame(200, $response->getStatusCode());
    $this->assertSame($data, json_decode($response->getContent(), TRUE)['data']);
    $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    $this->assertCount(1, $this->sent);
    $this->assertSame('secret-key', $this->sent[0]['request']->getHeaderLine('X-Api-Token'));
    $this->assertSame('{"text":"hello there"}', (string) $this->sent[0]['request']->getBody());
    $this->assertStringContainsString('AI-Detector-by-AssetFeed-Drupal/', $this->sent[0]['request']->getHeaderLine('User-Agent'));
    $this->assertStringNotContainsString('secret-key', $response->getContent());
  }

  /** @dataProvider errors */
  public function testUpstreamErrorsAreMapped(int $upstream, int $expected): void {
    $this->asEditor();
    $this->mock->append(new Response($upstream, [], '{"message":"nope secret-key"}'));
    $response = $this->call();
    $this->assertSame($expected, $response->getStatusCode());
    $this->assertFalse(json_decode($response->getContent(), TRUE)['success']);
    $this->assertStringNotContainsString('secret-key', $response->getContent());
  }

  public static function errors(): array {
    return [[401, 502], [402, 402], [429, 429], [503, 503], [500, 502], [422, 502]];
  }

  public function testUnreachableApiIsA502WithoutLeakingTheKey(): void {
    $this->asEditor();
    $this->mock->append(new \GuzzleHttp\Exception\ConnectException('boom secret-key', new \GuzzleHttp\Psr7\Request('POST', 'https://x')));
    $response = $this->call();
    $this->assertSame(502, $response->getStatusCode());
    $this->assertStringNotContainsString('secret-key', $response->getContent());
  }

  public function testBadBodyIs400AndNothingIsSent(): void {
    $this->asEditor();
    $this->assertSame(400, $this->call('POST', '[1]')->getStatusCode());
    $this->assertSame(400, $this->call('POST', '{"text":5}')->getStatusCode());
    $this->assertCount(0, $this->sent);
  }

  public function testMissingKeyIs400AndNothingIsSent(): void {
    $this->asEditor();
    $this->config('ai_detector.settings')->set('api_key', '')->save();
    $this->assertSame(400, $this->call()->getStatusCode());
    $this->assertCount(0, $this->sent);
  }

  public function testTooLongTextIs413(): void {
    $this->asEditor();
    $this->assertSame(413, $this->call('POST', json_encode(['text' => str_repeat('a', 200001)]))->getStatusCode());
    $this->assertCount(0, $this->sent);
  }

}
