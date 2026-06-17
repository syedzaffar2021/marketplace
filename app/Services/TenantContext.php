<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

class TenantContext
{
    private BaseConnection $db;
    private ?int $tenantId = null;
    private ?array $tenant = null;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function id(): ?int
    {
        if ($this->tenantId !== null) {
            return $this->tenantId;
        }

        if (! $this->tablesReady()) {
            return null;
        }

        $sessionTenantId = (int) (session()->get('current_tenant_id') ?? 0);
        $userId = $this->currentUserId();

        if ($userId !== null) {
            $memberships = $this->userTenantMemberships($userId);
            $scopedMemberships = $this->scopeMembershipsForUser($memberships);

            if (count($scopedMemberships) === 1) {
                return $this->setCurrent((int) $scopedMemberships[0]['tenant_id']);
            }

            if (count($scopedMemberships) > 1) {
                if ($sessionTenantId > 0 && $this->canUseTenant($sessionTenantId, $userId)) {
                    return $this->setCurrent($sessionTenantId);
                }

                return $this->setCurrent((int) $scopedMemberships[0]['tenant_id']);
            }
        }

        if ($sessionTenantId > 0 && $this->canUseTenant($sessionTenantId, $userId)) {
            return $this->setCurrent($sessionTenantId);
        }

        $defaultTenantId = $this->defaultTenantId();

        return $defaultTenantId > 0 ? $this->setCurrent($defaultTenantId) : null;
    }

    public function tenant(): ?array
    {
        $tenantId = $this->id();

        if ($tenantId === null) {
            return null;
        }

        if ($this->tenant !== null && (int) $this->tenant['id'] === $tenantId) {
            return $this->tenant;
        }

        $this->tenant = $this->db->table('tenants')
            ->where('id', $tenantId)
            ->get(1)
            ->getRowArray() ?: null;

        return $this->tenant;
    }

    public function availableTenants(): array
    {
        if (! $this->tablesReady()) {
            return [];
        }

        $userId = $this->currentUserId();

        if ($userId === null) {
            $tenant = $this->tenant();
            return $tenant ? [$tenant] : [];
        }

        $tenants = $this->db->table('tenants')
            ->select('tenants.*')
            ->join('user_tenants', 'user_tenants.tenant_id = tenants.id')
            ->where('user_tenants.user_id', $userId)
            ->where('tenants.is_active', 1)
            ->orderBy('tenants.name', 'ASC')
            ->get()
            ->getResultArray();

        return $this->scopeTenantsForUser($tenants);
    }

    public function canSwitchTenants(): bool
    {
        $userId = $this->currentUserId();

        return $userId !== null && count($this->availableTenants()) > 1;
    }

    public function setCurrent(int $tenantId): int
    {
        $this->tenantId = $tenantId;
        $this->tenant = null;
        session()->set('current_tenant_id', $tenantId);

        return $tenantId;
    }

    public function belongsToCurrentTenant(?int $tenantId): bool
    {
        $currentTenantId = $this->id();

        return $currentTenantId !== null && $tenantId !== null && (int) $tenantId === $currentTenantId;
    }

    private function tablesReady(): bool
    {
        return $this->db->tableExists('tenants') && $this->db->tableExists('user_tenants');
    }

    private function currentUserId(): ?int
    {
        try {
            $user = auth()->user();
            return $user ? (int) $user->id : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function userTenantMemberships(int $userId): array
    {
        return $this->db->table('user_tenants')
            ->select('user_tenants.tenant_id, tenants.slug')
            ->join('tenants', 'tenants.id = user_tenants.tenant_id')
            ->where('user_tenants.user_id', $userId)
            ->where('tenants.is_active', 1)
            ->orderBy('user_tenants.is_owner', 'DESC')
            ->orderBy('user_tenants.tenant_id', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function scopeMembershipsForUser(array $memberships): array
    {
        $nonDefault = array_values(array_filter(
            $memberships,
            static fn (array $membership): bool => ($membership['slug'] ?? '') !== 'stopdefault'
        ));

        return count($nonDefault) === 1 ? $nonDefault : $memberships;
    }

    private function scopeTenantsForUser(array $tenants): array
    {
        $nonDefault = array_values(array_filter(
            $tenants,
            static fn (array $tenant): bool => ($tenant['slug'] ?? '') !== 'stopdefault'
        ));

        return count($nonDefault) === 1 ? $nonDefault : $tenants;
    }

    private function canUseTenant(int $tenantId, ?int $userId): bool
    {
        if ($userId === null) {
            return $this->db->table('tenants')
                ->where('id', $tenantId)
                ->where('is_active', 1)
                ->countAllResults() > 0;
        }

        return $this->db->table('user_tenants')
            ->join('tenants', 'tenants.id = user_tenants.tenant_id')
            ->where('user_tenants.tenant_id', $tenantId)
            ->where('user_tenants.user_id', $userId)
            ->where('tenants.is_active', 1)
            ->countAllResults() > 0;
    }

    private function defaultTenantId(): int
    {
        $tenant = $this->db->table('tenants')
            ->where('slug', 'default')
            ->get(1)
            ->getRowArray();

        if ($tenant) {
            return (int) $tenant['id'];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('tenants')->insert([
            'name'       => 'Default Tenant',
            'slug'       => 'default',
            'is_active'  => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return (int) $this->db->insertID();
    }
}
