<?php

namespace App\Controllers;

use App\Models\NotificationOutboxModel;
use CodeIgniter\HTTP\ResponseInterface;

class TenantSettings extends BaseController
{
    protected function requireTenantId(): ?int
    {
        if (! auth()->loggedIn()) {
            return null;
        }

        $id = service('tenantContext')->id();

        return $id !== null && $id > 0 ? $id : null;
    }

    protected function denyNotJson(string $message, int $code = 403): ResponseInterface
    {
        return $this->response->setJSON(['success' => false, 'message' => $message])->setStatusCode($code);
    }

    public function getNotifications(): ResponseInterface
    {
        $tenantId = $this->requireTenantId();
        if ($tenantId === null) {
            return $this->denyNotJson('No tenant selected or not signed in.', 400);
        }

        $prefs = service('tenantSettingsService')->notificationsForTenant($tenantId);

        return $this->response->setJSON(['success' => true, 'data' => $prefs]);
    }

    public function saveNotifications(): ResponseInterface
    {
        $tenantId = $this->requireTenantId();
        if ($tenantId === null) {
            return $this->denyNotJson('No tenant selected or not signed in.', 400);
        }

        $payload = $this->request->getJSON(true);
        if (! is_array($payload)) {
            $payload = $this->request->getPost();
        }

        $defaults = service('tenantSettingsService')->notificationDefaults();
        $merged   = array_replace($defaults, array_intersect_key($payload, $defaults));

        $merged['master_enabled']          = ! empty($merged['master_enabled']);
        $merged['low_stock_threshold']     = max(0, (int) $merged['low_stock_threshold']);
        $merged['pre_booking_days_before'] = max(0, min(30, (int) $merged['pre_booking_days_before']));
        $merged['channel_sms']             = ! empty($merged['channel_sms']);
        $merged['channel_whatsapp']       = ! empty($merged['channel_whatsapp']);
        $merged['channel_push']            = ! empty($merged['channel_push']);
        $merged['event_low_stock']        = ! empty($merged['event_low_stock']);
        $merged['event_customer_balance'] = ! empty($merged['event_customer_balance']);
        $merged['event_pre_booking']      = ! empty($merged['event_pre_booking']);
        $merged['event_supplier_late']    = ! empty($merged['event_supplier_late']);
        $merged['event_digest_top_sales'] = ! empty($merged['event_digest_top_sales']);
        $merged['staff_notify_numbers']    = trim((string) ($merged['staff_notify_numbers'] ?? ''));

        service('tenantSettingsService')->set($tenantId, 'notifications', $merged);

        return $this->response->setJSON(['success' => true, 'message' => 'Notification settings saved.', 'data' => $merged]);
    }

    public function getStorefront(): ResponseInterface
    {
        $tenantId = $this->requireTenantId();
        if ($tenantId === null) {
            return $this->denyNotJson('No tenant selected or not signed in.', 400);
        }

        $tenant = service('tenantContext')->tenant();
        $prefs  = service('tenantSettingsService')->storefrontForTenant($tenantId);

        return $this->response->setJSON([
            'success' => true,
            'data'    => $prefs,
            'tenant'  => [
                'id'   => $tenant['id'] ?? $tenantId,
                'name' => $tenant['name'] ?? '',
                'slug' => $tenant['slug'] ?? '',
            ],
        ]);
    }

    public function saveStorefront(): ResponseInterface
    {
        $tenantId = $this->requireTenantId();
        if ($tenantId === null) {
            return $this->denyNotJson('No tenant selected or not signed in.', 400);
        }

        $payload = $this->request->getJSON(true);
        if (! is_array($payload)) {
            $payload = $this->request->getPost();
        }

        $slugInput = trim((string) (($payload['tenant_slug'] ?? '') ?: ($this->request->getPost('tenant_slug') ?? '')));

        $defaults = service('tenantSettingsService')->storefrontDefaults();
        $merged   = array_replace($defaults, array_intersect_key($payload, $defaults));
        $merged['enabled']  = ! empty($merged['enabled']);
        $merged['noindex'] = ! empty($merged['noindex']);
        $merged['welcome_text'] = trim((string) ($merged['welcome_text'] ?? ''));

        $db = db_connect();

        if ($slugInput !== '') {
            $slug = $this->normalizeSlug($slugInput);
            if ($slug === '') {
                return $this->denyNotJson('Invalid shop URL slug. Use letters, numbers, and hyphens only.', 422);
            }

            $exists = $db->table('tenants')
                ->where('slug', $slug)
                ->where('id !=', $tenantId)
                ->countAllResults();

            if ($exists > 0) {
                return $this->denyNotJson('That URL slug is already in use by another organization.', 422);
            }

            $db->table('tenants')->where('id', $tenantId)->update(['slug' => $slug, 'updated_at' => date('Y-m-d H:i:s')]);
        }

        service('tenantSettingsService')->set($tenantId, 'storefront', $merged);

        $tenant = $db->table('tenants')->where('id', $tenantId)->get(1)->getRowArray();

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Storefront settings saved.',
            'data'    => $merged,
            'tenant'  => [
                'slug' => $tenant['slug'] ?? '',
            ],
        ]);
    }

    private function normalizeSlug(string $slug): string
    {
        $slug = strtolower(preg_replace('/[^a-z0-9\-]+/i', '-', $slug) ?? '');
        $slug = trim($slug, '-');

        return strlen($slug) >= 1 && strlen($slug) <= 120 ? $slug : '';
    }

    /**
     * Queues a one-off SMS job using platform Twilio credentials (see .env).
     */
    public function testNotification(): ResponseInterface
    {
        $tenantId = $this->requireTenantId();
        if ($tenantId === null) {
            return $this->denyNotJson('No tenant selected or not signed in.', 400);
        }

        $last = session()->get('tenant_notif_test_ts');
        if ($last && (time() - (int) $last) < 45) {
            return $this->denyNotJson('Please wait before sending another test.', 429);
        }
        session()->set('tenant_notif_test_ts', (string) time());

        $to = trim((string) $this->request->getPost('to'));
        if ($to === '') {
            return $this->denyNotJson('Recipient phone number is required (E.164 recommended).', 422);
        }

        $body = trim((string) $this->request->getPost('body'));
        if ($body === '') {
            $body = 'Test notification from ' . (setting('Site.siteName') ?? 'POS');
        }

        if (! db_connect()->tableExists('notification_outbox')) {
            return $this->denyNotJson('Run database migrations to enable notifications.', 503);
        }

        $dedupe = 'manual_test:' . $tenantId . ':' . time();
        $model  = new NotificationOutboxModel();
        $model->insert([
            'tenant_id'     => $tenantId,
            'type'          => 'manual_test',
            'channel'       => 'sms',
            'recipient'     => $to,
            'payload'       => json_encode(['body' => $body], JSON_UNESCAPED_UNICODE) ?: '{}',
            'dedupe_key'    => $dedupe,
            'status'        => 'pending',
            'attempts'      => 0,
            'scheduled_at'  => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Test message queued. Run `php spark notifications:dispatch` or wait for cron.',
        ]);
    }

    public function getOutbox(): ResponseInterface
    {
        $tenantId = $this->requireTenantId();
        if ($tenantId === null) {
            return $this->denyNotJson('No tenant selected or not signed in.', 400);
        }

        if (! db_connect()->tableExists('notification_outbox')) {
            return $this->response->setJSON(['success' => true, 'data' => []]);
        }

        $rows = (new NotificationOutboxModel())
            ->where('tenant_id', $tenantId)
            ->orderBy('id', 'DESC')
            ->findAll(30);

        $data = [];
        foreach ($rows as $row) {
            $payload = json_decode((string) ($row['payload'] ?? '{}'), true);
            $body    = is_array($payload) ? (string) ($payload['body'] ?? '') : '';
            $data[]  = [
                'id'           => (int) ($row['id'] ?? 0),
                'channel'      => (string) ($row['channel'] ?? ''),
                'status'       => (string) ($row['status'] ?? ''),
                'event_type'   => (string) ($row['type'] ?? ''),
                'recipient'    => (string) ($row['recipient'] ?? ''),
                'last_error'   => (string) ($row['last_error'] ?? ''),
                'scheduled_at' => $row['scheduled_at'] ?? null,
                'created_at'   => $row['created_at'] ?? null,
                'preview'      => mb_strlen($body) > 80 ? mb_substr($body, 0, 80) . '…' : $body,
            ];
        }

        return $this->response->setJSON(['success' => true, 'data' => $data]);
    }

    public function getIntegrations(): ResponseInterface
    {
        $tenantId = $this->requireTenantId();
        if ($tenantId === null) {
            return $this->denyNotJson('No tenant selected or not signed in.', 400);
        }

        $svc   = service('tenantSettingsService');
        $plain = $svc->integrationsForTenant($tenantId);
        $masked = $svc->maskIntegrationSecrets($plain);

        return $this->response->setJSON(['success' => true, 'data' => $masked]);
    }

    public function saveIntegrations(): ResponseInterface
    {
        $tenantId = $this->requireTenantId();
        if ($tenantId === null) {
            return $this->denyNotJson('No tenant selected or not signed in.', 400);
        }

        $payload = $this->request->getJSON(true);
        if (! is_array($payload)) {
            $payload = $this->request->getPost();
        }

        $svc      = service('tenantSettingsService');
        $defaults = $svc->integrationDefaults();
        $existing = $svc->integrationsForTenant($tenantId);
        $incoming = array_intersect_key($payload, $defaults);

        $preservedKeys = [
            'twilio_auth_token',
            'stripe_secret_key',
            'stripe_webhook_secret',
            'google_maps_api_key',
            'whatsapp_business_token',
            'fcm_server_key',
        ];

        $merged = array_replace($existing, $incoming);
        foreach ($preservedKeys as $key) {
            if (! array_key_exists($key, $incoming)) {
                continue;
            }
            $val = trim((string) $incoming[$key]);
            if ($val === '' || str_starts_with($val, '********')) {
                $merged[$key] = $existing[$key] ?? '';
            }
        }

        $svc->set($tenantId, 'integrations', $merged);

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Integration keys saved for this organization.',
            'data'    => $svc->maskIntegrationSecrets($merged),
        ]);
    }

    public function getLicense(): ResponseInterface
    {
        $tenantId = $this->requireTenantId();
        if ($tenantId === null) {
            return $this->denyNotJson('No tenant selected or not signed in.', 400);
        }

        $summary = service('licenseService')->tenantSummary($tenantId);

        return $this->response->setJSON([
            'success'      => true,
            'data'         => $summary,
            'can_edit'     => auth()->user()?->inGroup('superadmin') ?? false,
            'install_valid'=> service('licenseService')->installKeyValid(),
        ]);
    }

    public function saveLicense(): ResponseInterface
    {
        $user = auth()->user();
        if (! $user || ! $user->inGroup('superadmin')) {
            return $this->denyNotJson('Only super administrators can change license settings.', 403);
        }

        $tenantId = $this->requireTenantId();
        if ($tenantId === null) {
            return $this->denyNotJson('No tenant selected or not signed in.', 400);
        }

        $payload = $this->request->getJSON(true);
        if (! is_array($payload)) {
            $payload = $this->request->getPost();
        }

        $defaults = service('tenantSettingsService')->licenseDefaults();
        $merged   = array_replace($defaults, array_intersect_key($payload, $defaults));
        $merged['tier']       = in_array($merged['tier'], ['trial', 'standard', 'professional', 'enterprise'], true)
            ? $merged['tier'] : 'standard';
        $merged['seat_limit'] = max(1, min(99999, (int) $merged['seat_limit']));
        $merged['notes']      = trim((string) ($merged['notes'] ?? ''));
        $exp                  = $merged['expires_at'] ?? null;
        $merged['expires_at'] = $exp === '' || $exp === null ? null : (string) $exp;

        service('tenantSettingsService')->set($tenantId, 'license', $merged);

        return $this->response->setJSON([
            'success' => true,
            'message' => 'License updated for this organization.',
            'data'    => service('licenseService')->tenantSummary($tenantId),
        ]);
    }
}
