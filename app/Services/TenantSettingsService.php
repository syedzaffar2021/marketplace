<?php

namespace App\Services;

use App\Models\TenantSettingModel;

class TenantSettingsService
{
    public function __construct(protected ?TenantSettingModel $model = null)
    {
        $this->model = $model ?? new TenantSettingModel();
    }

    public function get(?int $tenantId, string $key, mixed $default = null): mixed
    {
        if ($tenantId === null || $tenantId <= 0) {
            return $default;
        }

        $row = $this->model->where('tenant_id', $tenantId)->where('setting_key', $key)->first();
        if (! $row || $row['setting_value'] === null || $row['setting_value'] === '') {
            return $default;
        }

        $decoded = json_decode((string) $row['setting_value'], true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $default;
    }

    public function set(int $tenantId, string $key, mixed $value): bool
    {
        if ($tenantId <= 0) {
            return false;
        }

        $json = json_encode($value);
        if ($json === false) {
            return false;
        }

        $existing = $this->model->where('tenant_id', $tenantId)->where('setting_key', $key)->first();
        if ($existing) {
            return $this->model->update((int) $existing['id'], ['setting_value' => $json]);
        }

        return $this->model->insert([
            'tenant_id'     => $tenantId,
            'setting_key'   => $key,
            'setting_value' => $json,
        ]) !== false;
    }

    /**
     * @param array<string, mixed> $partial
     */
    public function merge(int $tenantId, string $key, array $partial): bool
    {
        $current = $this->get($tenantId, $key, []);
        if (! is_array($current)) {
            $current = [];
        }

        return $this->set($tenantId, $key, array_replace_recursive($current, $partial));
    }

    /**
     * @return array<string, mixed>
     */
    public function notificationDefaults(): array
    {
        return [
            'master_enabled'              => false,
            'low_stock_threshold'         => 20,
            'pre_booking_days_before'     => 2,
            'staff_notify_numbers'        => '',
            'channel_sms'                 => true,
            'channel_whatsapp'            => false,
            'channel_push'                => false,
            'event_low_stock'             => true,
            'event_customer_balance'      => true,
            'event_pre_booking'           => true,
            'event_supplier_late'         => true,
            'event_digest_top_sales'      => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function notificationsForTenant(int $tenantId): array
    {
        $stored = $this->get($tenantId, 'notifications', []);

        return array_replace($this->notificationDefaults(), is_array($stored) ? $stored : []);
    }

    /**
     * @return array<string, mixed>
     */
    public function storefrontDefaults(): array
    {
        return [
            'enabled'       => false,
            'welcome_text' => '',
            'noindex'       => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function storefrontForTenant(int $tenantId): array
    {
        $stored = $this->get($tenantId, 'storefront', []);

        return array_replace($this->storefrontDefaults(), is_array($stored) ? $stored : []);
    }

    /**
     * @return array<string, string>
     */
    public function integrationDefaults(): array
    {
        return [
            'twilio_account_sid'     => '',
            'twilio_auth_token'      => '',
            'twilio_sms_from'        => '',
            'stripe_publishable_key' => '',
            'stripe_secret_key'      => '',
            'stripe_webhook_secret'  => '',
            'google_maps_api_key'    => '',
            'whatsapp_business_token'=> '',
            'fcm_server_key'         => '',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function integrationsForTenant(int $tenantId): array
    {
        $stored = $this->get($tenantId, 'integrations', []);

        return array_replace($this->integrationDefaults(), is_array($stored) ? $stored : []);
    }

    /**
     * @return array<string, mixed>
     */
    public function licenseDefaults(): array
    {
        return [
            'tier'       => 'standard',
            'seat_limit' => 99,
            'expires_at' => null,
            'notes'      => '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function licenseForTenant(int $tenantId): array
    {
        $stored = $this->get($tenantId, 'license', []);

        return array_replace($this->licenseDefaults(), is_array($stored) ? $stored : []);
    }

    /**
     * Mask a secret for display (leave empty strings empty).
     */
    public function maskSecret(string $value): string
    {
        $v = trim($value);
        if ($v === '') {
            return '';
        }
        if (strlen($v) <= 4) {
            return '********';
        }

        return '********' . substr($v, -4);
    }

    /**
     * @param array<string, string> $integrations
     * @return array<string, string>
     */
    public function maskIntegrationSecrets(array $integrations): array
    {
        $secretSuffixes = ['_token', '_secret', '_key', '_auth_token', 'secret_key'];
        $out            = $integrations;
        foreach ($out as $k => $v) {
            if (! is_string($v) || $v === '') {
                continue;
            }
            foreach ($secretSuffixes as $suf) {
                if (str_ends_with($k, $suf) || str_contains($k, 'secret')) {
                    $out[$k] = $this->maskSecret($v);
                    break;
                }
            }
        }

        return $out;
    }
}
