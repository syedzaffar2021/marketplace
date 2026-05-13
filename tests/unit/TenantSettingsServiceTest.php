<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\TenantSettingsService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class TenantSettingsServiceTest extends CIUnitTestCase
{
    public function testNotificationDefaultsShape(): void
    {
        $svc = new TenantSettingsService();
        $d   = $svc->notificationDefaults();

        $this->assertArrayHasKey('master_enabled', $d);
        $this->assertArrayHasKey('low_stock_threshold', $d);
        $this->assertSame(20, $d['low_stock_threshold']);
    }

    public function testStorefrontDefaultsShape(): void
    {
        $svc = new TenantSettingsService();
        $d   = $svc->storefrontDefaults();

        $this->assertArrayHasKey('enabled', $d);
        $this->assertTrue($d['noindex']);
    }
}
