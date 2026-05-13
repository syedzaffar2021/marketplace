<?php

namespace App\Commands;

use App\Models\CustomerModel;
use App\Models\NotificationOutboxModel;
use App\Models\PosTransactionModel;
use App\Services\PosMetricsService;
use App\Services\TenantSettingsService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class NotificationsEnqueue extends BaseCommand
{
    protected $group       = 'Notifications';
    protected $name        = 'notifications:enqueue';
    protected $description = 'Scan tenants and queue notification_outbox jobs (low stock, balances, pre-booking, supplier late).';

    public function run(array $params)
    {
        $db = db_connect();
        if (! $db->tableExists('notification_outbox') || ! $db->tableExists('tenant_settings')) {
            CLI::error('Run migrations (tenant_settings, notification_outbox) first.');

            return;
        }

        $tenantSettings = service('tenantSettingsService');
        $metrics        = service('posMetricsService');
        $outbox         = new NotificationOutboxModel();
        $customers      = new CustomerModel();
        $txModel        = new PosTransactionModel();

        $tenants = $db->table('tenants')->where('is_active', 1)->get()->getResultArray();
        $today   = date('Y-m-d');

        foreach ($tenants as $tenant) {
            $tenantId = (int) $tenant['id'];
            service('tenantContext')->setCurrent($tenantId);

            $prefs = $tenantSettings->notificationsForTenant($tenantId);
            if (empty($prefs['master_enabled'])) {
                continue;
            }

            $numbers = $this->parsePhoneList((string) ($prefs['staff_notify_numbers'] ?? ''));
            if ($numbers === []) {
                CLI::write("Tenant {$tenantId}: no staff_notify_numbers; skipping staff SMS.", 'yellow');
            }

            if (! empty($prefs['event_low_stock'])) {
                $this->enqueueLowStock($tenantId, $prefs, $metrics, $outbox, $numbers, $today);
            }

            if (! empty($prefs['event_customer_balance'])) {
                $this->enqueueCustomerBalances($tenantId, $customers, $outbox, $numbers, $today);
            }

            if (! empty($prefs['event_pre_booking'])) {
                $days = (int) ($prefs['pre_booking_days_before'] ?? 2);
                $this->enqueuePreBooking($tenantId, $txModel, $outbox, $numbers, $today, $days);
            }

            if (! empty($prefs['event_supplier_late'])) {
                $this->enqueueSupplierLate($tenantId, $txModel, $outbox, $numbers, $today);
            }

            if (! empty($prefs['event_digest_top_sales']) && $numbers !== []) {
                $this->enqueueTopSalesDigest($tenantId, $metrics, $outbox, $numbers, $today);
            }
        }

        CLI::write('Enqueue scan complete.', 'green');
    }

    /**
     * @param list<string> $numbers
     */
    private function enqueueLowStock(int $tenantId, array $prefs, PosMetricsService $metrics, NotificationOutboxModel $outbox, array $numbers, string $today): void
    {
        $rows = $metrics->getLowStockProducts($tenantId, 50);
        if ($rows === [] || $numbers === []) {
            return;
        }

        $lines = array_map(static fn ($p) => ($p['name'] ?? '?') . ' stock=' . ($p['stock'] ?? '0'), $rows);
        $body  = 'Low stock alert: ' . implode('; ', array_slice($lines, 0, 15));
        if (count($lines) > 15) {
            $body .= '…';
        }

        $dedupe = 'low_stock:' . $tenantId . ':' . $today;
        $this->insertSms($outbox, $tenantId, 'low_stock', $numbers, $body, $dedupe);
    }

    /**
     * @param list<string> $numbers
     */
    private function enqueueCustomerBalances(int $tenantId, CustomerModel $customers, NotificationOutboxModel $outbox, array $numbers, string $today): void
    {
        if ($numbers === []) {
            return;
        }

        $rows = $customers->builder()
            ->where('balance >', 0.01)
            ->where('mobile IS NOT NULL')
            ->where('mobile !=', '')
            ->get(100)
            ->getResultArray();

        foreach ($rows as $c) {
            $mobile = preg_replace('/\s+/', '', (string) ($c['mobile'] ?? ''));
            if ($mobile === '') {
                continue;
            }
            $dedupe = 'cust_bal:' . $tenantId . ':' . ($c['id'] ?? '0') . ':' . $today;
            $name   = (string) ($c['name'] ?? 'Customer');
            $bal    = number_format((float) ($c['balance'] ?? 0), 2);
            $body   = "Reminder: {$name}, pending balance {$bal}. Please arrange payment. Thank you.";
            $this->insertSms($outbox, $tenantId, 'customer_balance', [$mobile], $body, $dedupe);
        }
    }

    /**
     * @param list<string> $numbers
     */
    private function enqueuePreBooking(int $tenantId, PosTransactionModel $txModel, NotificationOutboxModel $outbox, array $numbers, string $today, int $daysBefore): void
    {
        if ($numbers === []) {
            return;
        }

        $target = date('Y-m-d', strtotime($today . ' +' . max(0, $daysBefore) . ' days'));

        $rows = $txModel->builder()
            ->where('type', 'sale')
            ->where('pre_booking', 1)
            ->where('delivery_status !=', 'completed')
            ->where('delivery_date >=', $target . ' 00:00:00')
            ->where('delivery_date <=', $target . ' 23:59:59')
            ->get(50)
            ->getResultArray();

        foreach ($rows as $tx) {
            $dedupe = 'prebook:' . $tenantId . ':' . ($tx['id'] ?? '0') . ':' . $today;
            $d      = (string) ($tx['delivery_date'] ?? '');
            $body   = 'Pre-booking reminder: delivery scheduled ' . $d . ' (txn #' . ($tx['id'] ?? '') . ').';
            $this->insertSms($outbox, $tenantId, 'pre_booking', $numbers, $body, $dedupe);
        }
    }

    /**
     * @param list<string> $numbers
     */
    private function enqueueSupplierLate(int $tenantId, PosTransactionModel $txModel, NotificationOutboxModel $outbox, array $numbers, string $today): void
    {
        if ($numbers === []) {
            return;
        }

        $rows = $txModel->builder()
            ->whereIn('type', ['purchase', 'advance_purchase'])
            ->groupStart()
                ->where('delivery_status !=', 'completed')
                ->orWhere('delivery_status', null)
            ->groupEnd()
            ->where('delivery_date IS NOT NULL')
            ->where('delivery_date <', $today . ' 00:00:00')
            ->get(50)
            ->getResultArray();

        foreach ($rows as $tx) {
            $dedupe = 'sup_late:' . $tenantId . ':' . ($tx['id'] ?? '0') . ':' . $today;
            $d      = (string) ($tx['delivery_date'] ?? '');
            $body   = 'Late supplier delivery: purchase txn #' . ($tx['id'] ?? '') . ' was due ' . $d . '.';
            $this->insertSms($outbox, $tenantId, 'supplier_late', $numbers, $body, $dedupe);
        }
    }

    /**
     * @param list<string> $numbers
     */
    private function enqueueTopSalesDigest(int $tenantId, PosMetricsService $metrics, NotificationOutboxModel $outbox, array $numbers, string $today): void
    {
        $bundle = $metrics->getTopSalesAndPurchases($tenantId, 30, 5);
        $lines  = array_map(static fn ($r) => ($r['product_name'] ?? '') . ' qty ' . ($r['quantity'] ?? 0), $bundle['top_sales']);
        $body   = 'Top selling (30d): ' . implode('; ', $lines);
        $dedupe = 'digest_top:' . $tenantId . ':' . $today;
        $this->insertSms($outbox, $tenantId, 'digest_top_sales', $numbers, $body, $dedupe);
    }

    /**
     * @param list<string> $recipients
     */
    private function insertSms(NotificationOutboxModel $outbox, int $tenantId, string $type, array $recipients, string $body, string $dedupeKey): void
    {
        foreach ($recipients as $to) {
            $to = trim($to);
            if ($to === '') {
                continue;
            }
            $key = $dedupeKey . ':' . md5($to);
            try {
                $outbox->insert([
                    'tenant_id'     => $tenantId,
                    'type'          => $type,
                    'channel'       => 'sms',
                    'recipient'     => $to,
                    'payload'       => json_encode(['body' => $body], JSON_UNESCAPED_UNICODE) ?: '{}',
                    'dedupe_key'    => $key,
                    'status'        => 'pending',
                    'attempts'      => 0,
                    'scheduled_at'  => date('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable) {
                // duplicate dedupe key
            }
        }
    }

    /**
     * @return list<string>
     */
    private function parsePhoneList(string $raw): array
    {
        $parts = preg_split('/[,;\n]+/', $raw) ?: [];

        return array_values(array_filter(array_map('trim', $parts)));
    }
}
