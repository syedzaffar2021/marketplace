<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

abstract class TenantAwareModel extends Model
{
    protected bool $tenantScoped = true;

    protected $beforeInsert = ['addTenantId'];

    public function builder(?string $table = null): BaseBuilder
    {
        $builder = parent::builder($table);

        if ($this->shouldScopeBuilder($table)) {
            $tenantId = service('tenantContext')->id();

            if ($tenantId !== null) {
                $builder->where($this->table . '.tenant_id', $tenantId);
            } else {
                $builder->where('1 = 0', null, false);
            }
        }

        return $builder;
    }

    protected function addTenantId(array $data): array
    {
        if (! $this->tenantScoped || ! in_array('tenant_id', $this->allowedFields, true)) {
            return $data;
        }

        $data['data']['tenant_id'] = $data['data']['tenant_id'] ?? service('tenantContext')->id();

        return $data;
    }

    private function shouldScopeBuilder(?string $table): bool
    {
        if (! $this->tenantScoped || ! in_array('tenant_id', $this->allowedFields, true)) {
            return false;
        }

        return $table === null || $table === $this->table;
    }
}
