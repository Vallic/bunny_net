<?php

declare(strict_types=1);

namespace Drupal\Tests\bunny_net\Kernel;

use Drupal\bunny_net\BunnyClientFactory;
use Drupal\bunny_net\NotConfiguredException;
use Drupal\Core\Site\Settings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Psr\Http\Message\RequestInterface;

/**
 * Custom code reaches the bunny.net API through the client factory.
 */
#[Group('bunny_net')]
#[CoversClass(BunnyClientFactory::class)]
#[RunTestsInSeparateProcesses]
final class ClientFactoryTest extends BunnyNetKernelTestBase {

  /**
   * The factory is autowired by its class, as the same service.
   */
  public function testAutowiredByClass(): void {
    $this->assertSame(
      $this->container->get('bunny_net.client_factory'),
      $this->container->get(BunnyClientFactory::class),
    );
  }

  /**
   * Calls go out with the key from settings.php, through Drupal's client.
   */
  public function testCallsTheApiWithTheSiteKey(): void {
    $this->answerJson(['Id' => self::PULL_ZONE, 'Hostnames' => [['Value' => 'example.com']]]);

    $factory = $this->container->get('bunny_net.client_factory');
    $zone = $factory->get()->core()->pullZone()->getPullZone(self::PULL_ZONE);

    $this->assertSame('example.com', $zone['Hostnames'][0]['Value'] ?? NULL);
    $this->assertSame([['GET /pullzone/' . self::PULL_ZONE, NULL]], $this->sentRequests());
    $request = ($this->sent->getArrayCopy()[0] ?? [])['request'] ?? NULL;
    assert($request instanceof RequestInterface);
    $this->assertSame('test-key', $request->getHeaderLine('AccessKey'));
  }

  /**
   * Without a key, get() says what to set instead of calling bunny.net.
   */
  public function testThrowsWithoutKey(): void {
    $factory = new BunnyClientFactory(new Settings([]), $this->container->get('http_client_factory'));

    $this->assertFalse($factory->hasApiKey());
    $this->expectException(NotConfiguredException::class);
    $this->expectExceptionMessage('$settings[\'bunny_net\'][\'api_key\']');
    $factory->get();
  }

}
