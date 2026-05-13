<?php

namespace App\Services;

/**
 * Tenant license / plan (commercial packaging). Extend with remote validation or billing webhooks later.
 */
class LicenseService
{
    public function __construct(protected ?TenantSettingsService $tenantSettings = null)
    {
        $this->tenantSettings = $tenantSettings ?? service('tenantSettingsService');
    }

    /**
     * @return array{tier: string, seat_limit: int, expires_at: ?string, notes: string, active: bool}
     */
    public function tenantSummary(int $tenantId): array
    {
        $lic = $this->tenantSettings->licenseForTenant($tenantId);

        return [
            'tier'       => (string) ($lic['tier'] ?? 'standard'),
            'seat_limit' => (int) ($lic['seat_limit'] ?? 99),
            'expires_at' => isset($lic['expires_at']) ? ($lic['expires_at'] !== null ? (string) $lic['expires_at'] : null) : null,
            'notes'      => (string) ($lic['notes'] ?? ''),
            'active'     => $this->isTenantActive($tenantId),
        ];
    }

    public function isTenantActive(int $tenantId): bool
    {
        $lic = $this->tenantSettings->licenseForTenant($tenantId);
        $exp = $lic['expires_at'] ?? null;
        if ($exp === null || $exp === '') {
            return true;
        }

        $ts = strtotime((string) $exp);

        return $ts !== false && $ts >= strtotime('today');
    }

    /**
     * Optional install-wide key (e.g. OEM). When empty, install is unrestricted.
     */
    public function installKeyValid(): bool
    {
        $key = trim((string) (getenv('APP_LICENSE_KEY') ?: ''));
        if ($key === '') {
            return true;
        }

        return strlen($key) >= 8;
    }
}
