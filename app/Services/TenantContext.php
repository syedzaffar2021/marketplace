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

        if ($sessionTenantId > 0 && $this->canUseTenant($sessionTenantId, $userId)) {
            return $this->setCurrent($sessionTenantId);
        }

        if ($userId !== null) {
            $membership = $this->db->table('user_tenants')
                ->where('user_id', $userId)
                ->orderBy('is_owner', 'DESC')
                ->orderBy('tenant_id', 'ASC')
                ->get(1)
                ->getRowArray();

            if ($membership) {
                return $this->setCurrent((int) $membership['tenant_id']);
            }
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

        return $this->db->table('tenants')
            ->select('tenants.*')
            ->join('user_tenants', 'user_tenants.tenant_id = tenants.id')
            ->where('user_tenants.user_id', $userId)
            ->where('tenants.is_active', 1)
            ->orderBy('tenants.name', 'ASC')
            ->get()
            ->getResultArray();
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
