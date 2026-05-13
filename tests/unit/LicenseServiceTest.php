<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\LicenseService;
use App\Services\TenantSettingsService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class LicenseServiceTest extends CIUnitTestCase
{
    private ?string $savedAppLicenseKey = null;

    protected function setUp(): void
    {
        parent::setUp();
        $v = getenv('APP_LICENSE_KEY');
        $this->savedAppLicenseKey = $v !== false ? (string) $v : null;
    }

    protected function tearDown(): void
    {
        if ($this->savedAppLicenseKey !== null) {
            putenv('APP_LICENSE_KEY=' . $this->savedAppLicenseKey);
            $_ENV['APP_LICENSE_KEY']    = $this->savedAppLicenseKey;
            $_SERVER['APP_LICENSE_KEY'] = $this->savedAppLicenseKey;
        } else {
            putenv('APP_LICENSE_KEY');
            unset($_ENV['APP_LICENSE_KEY'], $_SERVER['APP_LICENSE_KEY']);
        }
        parent::tearDown();
    }

    public function testTenantSummaryUsesLicenseData(): void
    {
        $mock = $this->createMock(TenantSettingsService::class);
        $mock->method('licenseForTenant')->willReturn([
            'tier'       => 'professional',
            'seat_limit' => 10,
            'expires_at' => null,
            'notes'      => 'pilot',
        ]);

        $svc = new LicenseService($mock);
        $s   = $svc->tenantSummary(1);

        $this->assertSame('professional', $s['tier']);
        $this->assertSame(10, $s['seat_limit']);
        $this->assertNull($s['expires_at']);
        $this->assertSame('pilot', $s['notes']);
        $this->assertTrue($s['active']);
    }

    public function testIsTenantActiveFalseWhenExpired(): void
    {
        $mock = $this->createMock(TenantSettingsService::class);
        $mock->method('licenseForTenant')->willReturn([
            'expires_at' => date('Y-m-d', strtotime('-2 days')),
        ]);

        $svc = new LicenseService($mock);

        $this->assertFalse($svc->isTenantActive(1));
    }

    public function testInstallKeyValidWhenUnset(): void
    {
        putenv('APP_LICENSE_KEY');
        unset($_ENV['APP_LICENSE_KEY'], $_SERVER['APP_LICENSE_KEY']);

        $svc = new LicenseService($this->createMock(TenantSettingsService::class));

        $this->assertTrue($svc->installKeyValid());
    }

    public function testInstallKeyValidWhenLongEnough(): void
    {
        putenv('APP_LICENSE_KEY=12345678');
        $_ENV['APP_LICENSE_KEY']    = '12345678';
        $_SERVER['APP_LICENSE_KEY'] = '12345678';

        $svc = new LicenseService($this->createMock(TenantSettingsService::class));

        $this->assertTrue($svc->installKeyValid());
    }

    public function testInstallKeyInvalidWhenTooShort(): void
    {
        putenv('APP_LICENSE_KEY=short');
        $_ENV['APP_LICENSE_KEY']    = 'short';
        $_SERVER['APP_LICENSE_KEY'] = 'short';

        $svc = new LicenseService($this->createMock(TenantSettingsService::class));

        $this->assertFalse($svc->installKeyValid());
    }
}
