<?php

declare(strict_types=1);

namespace Drupal\Tests\bunny_net\Kernel;

use Drupal\bunny_net\Hook\RequirementsHooks;
use Drupal\Core\Extension\Requirement\RequirementSeverity;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The status report entry.
 */
#[Group('bunny_net')]
#[CoversClass(RequirementsHooks::class)]
#[RunTestsInSeparateProcesses]
final class RequirementsTest extends BunnyNetKernelTestBase {

  /**
   * A reachable pull zone is named.
   */
  public function testPullZoneReachable(): void {
    $this->answerJson(['Name' => 'example-site']);

    $requirement = $this->requirement();

    $this->assertSame(RequirementSeverity::OK, $requirement['severity']);
    $this->assertSame('Pull zone <em class="placeholder">example-site</em> (4321)', (string) $requirement['value']);
    $this->assertSame([['GET /pullzone/4321', NULL]], $this->sentRequests());
  }

  /**
   * A refused key gets the permission a scoped key needs.
   */
  public function testRefusedKeyNamesThePermission(): void {
    $this->answers->append(new Response(403, ['Content-Type' => 'application/json'], '{"Message":"Access denied."}'));

    $requirement = $this->requirement();

    $this->assertSame(RequirementSeverity::Error, $requirement['severity']);
    $this->assertSame('bunny.net refused the API key: Access denied (HTTP 403). A scoped API key needs <code>PullZone.Read</code> or <code>PullZone.Update</code> on pull zone 4321.', (string) $requirement['description']);
  }

  /**
   * Other errors are shown as bunny.net gives them.
   */
  public function testOtherErrorsAsGiven(): void {
    $this->answers->append(new Response(404, ['Content-Type' => 'application/json'], '{"Message":"The requested Pull Zone was not found."}'));

    $requirement = $this->requirement();

    $this->assertSame(RequirementSeverity::Error, $requirement['severity']);
    $this->assertSame('The requested Pull Zone was not found.', (string) $requirement['description']);
  }

  /**
   * The bunny_net entry of the runtime requirements.
   *
   * @return array<string, mixed>
   *   The requirement.
   */
  private function requirement(): array {
    $requirements = $this->container->get('module_handler')->invoke('bunny_net', 'runtime_requirements');
    $this->assertIsArray($requirements);
    $this->assertArrayHasKey('bunny_net', $requirements);
    return $requirements['bunny_net'];
  }

}
