<?php

namespace App\Settings;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use CodeIgniter\Settings\Config\Settings;
use CodeIgniter\Settings\Handlers\ArrayHandler;
use RuntimeException;

/**
 * Provides database persistence for Settings.
 * Uses ArrayHandler for storage to minimize database calls.
 * Modified to be Tenant Aware.
 */
class TenantDatabaseHandler extends ArrayHandler
{
    /**
     * The DB connection for the Settings.
     */
    private BaseConnection $db;

    /**
     * The Query Builder for the Settings table.
     */
    private BaseBuilder $builder;

    /**
     * Array of contexts that have been stored.
     *
     * @var null[]|string[]
     */
    private $hydrated = [];

    private Settings $config;

    /**
     * Stores the configured database table.
     */
    public function __construct()
    {
        $this->config  = config('Settings');
        $this->db      = db_connect($this->config->database['group']);
        $this->builder = $this->db->table($this->config->database['table']);
    }

    /**
     * Checks whether this handler has a value set.
     */
    public function has(string $class, string $property, ?string $context = null): bool
    {
        $this->hydrate($context);

        return $this->hasStored($class, $property, $context);
    }

    /**
     * Attempt to retrieve a value from the database.
     * To boost performance, all of the values are
     * read and stored the first call for each contexts
     * and then retrieved from storage.
     *
     * @return mixed|null
     */
    public function get(string $class, string $property, ?string $context = null)
    {
        return $this->getStored($class, $property, $context);
    }

    /**
     * Stores values into the database for later retrieval.
     *
     * @param mixed $value
     *
     * @return void
     *
     * @throws RuntimeException For database failures
     */
    public function set(string $class, string $property, $value = null, ?string $context = null)
    {
        $time     = Time::now()->format('Y-m-d H:i:s');
        $type     = gettype($value);
        $prepared = $this->prepareValue($value);
        $tenantId = $this->getTenantIdSafely();

        // We must check if the setting exists SPECIFICALLY for this tenant, 
        // not just if it exists in the ArrayHandler (which might be the global fallback).
        $query = $this->builder
            ->where('class', $class)
            ->where('key', $property)
            ->where('context', $context);
            
        if ($tenantId !== null) {
            $query->where('tenant_id', $tenantId);
        } else {
            $query->groupStart()
                    ->where('tenant_id', null)
                    ->orWhere('tenant_id', 0)
                  ->groupEnd();
        }

        $exists = $query->countAllResults(false) > 0;

        if ($exists) {
            $result = $query->update([
                'value'      => $prepared,
                'type'       => $type,
                'context'    => $context,
                'updated_at' => $time,
            ]);
        } else {
            // Reset the builder since countAllResults modifies it
            $this->builder->resetQuery();
            $result = $this->builder
                ->insert([
                    'class'      => $class,
                    'key'        => $property,
                    'value'      => $prepared,
                    'type'       => $type,
                    'context'    => $context,
                    'tenant_id'  => $tenantId,
                    'created_at' => $time,
                    'updated_at' => $time,
                ]);
        }

        if ($result !== true) {
            throw new RuntimeException($this->db->error()['message'] ?? 'Error writing to the database.');
        }

        // Update storage
        $this->setStored($class, $property, $value, $context);
    }

    /**
     * Deletes the record from persistent storage, if found,
     * and from the local cache.
     *
     * @return void
     */
    public function forget(string $class, string $property, ?string $context = null)
    {
        $this->hydrate($context);

        $tenantId = $this->getTenantIdSafely();

        $query = $this->builder
            ->where('class', $class)
            ->where('key', $property)
            ->where('context', $context);
            
        if ($tenantId !== null) {
            $query->where('tenant_id', $tenantId);
        } else {
            $query->groupStart()
                    ->where('tenant_id', null)
                    ->orWhere('tenant_id', 0)
                  ->groupEnd();
        }

        $result = $query->delete();

        if (! $result) {
            throw new RuntimeException($this->db->error()['message'] ?? 'Error writing to the database.');
        }

        // Delete from local storage
        $this->forgetStored($class, $property, $context);
    }

    /**
     * Deletes all records from persistent storage, if found,
     * and from the local cache.
     *
     * @return void
     */
    public function flush()
    {
        $tenantId = $this->getTenantIdSafely();
        
        if ($tenantId !== null) {
            $this->builder->where('tenant_id', $tenantId)->delete();
        } else {
            $this->builder->groupStart()
                    ->where('tenant_id', null)
                    ->orWhere('tenant_id', 0)
                  ->groupEnd()->delete();
        }

        parent::flush();
    }

    /**
     * Fetches values from the database in bulk to minimize calls.
     * General (null) is always fetched once, contexts are fetched
     * in their entirety for each new request.
     *
     * @throws RuntimeException For database failures
     */
    private function hydrate(?string $context): void
    {
        // Check for completion
        if (in_array($context, $this->hydrated, true)) {
            return;
        }

        $tenantId = $this->getTenantIdSafely();

        if ($context === null) {
            $this->hydrated[] = null;

            $query = $this->builder->where('context', null);
        } else {
            $query = $this->builder->where('context', $context);

            // If general has not been hydrated we will do that at the same time
            if (! in_array(null, $this->hydrated, true)) {
                $this->hydrated[] = null;
                $query->orWhere('context', null);
            }

            $this->hydrated[] = $context;
        }
        
        // Ensure we load settings ONLY for the current tenant OR global ones as fallback
        if ($tenantId !== null) {
            // We want to load settings for this specific tenant OR settings where tenant_id is null/0 (global fallback)
            // But since CodeIgniter will store the result in the ArrayHandler and we might overwrite global with tenant,
            // we should probably just fetch both and order so tenant settings override global ones.
            $query->groupStart()
                    ->where('tenant_id', $tenantId)
                    ->orWhere('tenant_id', null)
                    ->orWhere('tenant_id', 0)
                  ->groupEnd();
            // Order by tenant_id so that non-null (the specific tenant) overrides null (global)
            $query->orderBy('tenant_id', 'ASC');
        } else {
            $query->groupStart()
                    ->where('tenant_id', null)
                    ->orWhere('tenant_id', 0)
                  ->groupEnd();
        }

        if (is_bool($result = $query->get())) {
            throw new RuntimeException($this->db->error()['message'] ?? 'Error reading from database.');
        }

        foreach ($result->getResultObject() as $row) {
            $this->setStored($row->class, $row->key, $this->parseValue($row->value, $row->type), $row->context);
        }
    }

    /**
     * Retrieves the tenant ID without triggering the auth() system which relies on setting() causing an infinite loop.
     */
    private function getTenantIdSafely(): ?int
    {
        try {
            if (function_exists('session') && session()->has('current_tenant_id')) {
                $id = (int) session()->get('current_tenant_id');
                if ($id > 0) {
                    return $id;
                }
            }
        } catch (\Throwable $e) {}

        try {
            if ($this->db->tableExists('tenants')) {
                $tenant = $this->db->table('tenants')
                    ->where('slug', 'default')
                    ->get(1)
                    ->getRowArray();
                if ($tenant) {
                    return (int) $tenant['id'];
                }
            }
        } catch (\Throwable $e) {}

        return null;
    }
}
