<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

class PosMetricsService
{
    public function __construct(
        protected TenantSettingsService $tenantSettings,
        protected ?BaseConnection $db = null,
    ) {
        $this->db = $db ?? db_connect();
    }

    public function lowStockThreshold(?int $tenantId): int
    {
        if ($tenantId === null || $tenantId <= 0) {
            return 20;
        }

        $prefs = $this->tenantSettings->notificationsForTenant($tenantId);
        $t     = (int) ($prefs['low_stock_threshold'] ?? 20);

        return max(0, $t);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getLowStockProducts(?int $tenantId, int $limit = 5): array
    {
        if ($tenantId === null || $tenantId <= 0) {
            return [];
        }

        $threshold = $this->lowStockThreshold($tenantId);
        if ($threshold <= 0) {
            return [];
        }

        return $this->db->table('products')
            ->where('tenant_id', $tenantId)
            ->where('stock <=', $threshold)
            ->orderBy('stock', 'ASC')
            ->get($limit)
            ->getResultArray();
    }

    /**
     * @return array{top_sales: list<array<string, mixed>>, top_purchases: list<array<string, mixed>>}
     */
    public function getTopSalesAndPurchases(?int $tenantId, int $days = 30, int $limit = 5): array
    {
        if ($tenantId === null || $tenantId <= 0) {
            return ['top_sales' => [], 'top_purchases' => []];
        }

        $since = date('Y-m-d H:i:s', strtotime('-' . max(1, $days) . ' days'));

        $transactions = $this->db->table('pos_transactions')
            ->where('tenant_id', $tenantId)
            ->where('date >=', $since)
            ->whereIn('type', ['sale', 'purchase'])
            ->get()
            ->getResultArray();

        $topSales     = [];
        $topPurchases = [];

        foreach ($transactions as $tx) {
            $items = [];
            if (! empty($tx['items'])) {
                $items = json_decode((string) $tx['items'], true);
            } elseif (! empty($tx['product_id'])) {
                $items = [['product_id' => $tx['product_id'], 'quantity' => $tx['quantity'], 'total' => $tx['total'], 'product_name' => '']];
            }
            if (! is_array($items)) {
                continue;
            }

            foreach ($items as $item) {
                $productId = (int) ($item['product_id'] ?? 0);
                if (! $productId) {
                    continue;
                }

                if ($tx['type'] === 'sale') {
                    if (! isset($topSales[$productId])) {
                        $product              = $this->db->table('products')->where('tenant_id', $tenantId)->where('id', $productId)->get(1)->getRowArray();
                        $topSales[$productId] = [
                            'product_id'   => $productId,
                            'product_name' => $item['product_name'] ?? ($product['name'] ?? 'Unknown'),
                            'quantity'     => 0.0,
                            'total'        => 0.0,
                        ];
                    }
                    $topSales[$productId]['quantity'] += (float) ($item['quantity'] ?? 0);
                    $topSales[$productId]['total'] += (float) ($item['total'] ?? 0);
                } else {
                    if (! isset($topPurchases[$productId])) {
                        $product                  = $this->db->table('products')->where('tenant_id', $tenantId)->where('id', $productId)->get(1)->getRowArray();
                        $topPurchases[$productId] = [
                            'product_id'   => $productId,
                            'product_name' => $item['product_name'] ?? ($product['name'] ?? 'Unknown'),
                            'quantity'     => 0.0,
                            'total'        => 0.0,
                        ];
                    }
                    $topPurchases[$productId]['quantity'] += (float) ($item['quantity'] ?? 0);
                    $topPurchases[$productId]['total'] += (float) ($item['total'] ?? 0);
                }
            }
        }

        usort($topSales, static fn ($a, $b) => $b['quantity'] <=> $a['quantity']);
        usort($topPurchases, static fn ($a, $b) => $b['quantity'] <=> $a['quantity']);

        return [
            'top_sales'     => array_slice(array_values($topSales), 0, $limit),
            'top_purchases' => array_slice(array_values($topPurchases), 0, $limit),
        ];
    }

    /**
     * @return list<int>
     */
    public function getTopSellingProductIds(?int $tenantId, int $days = 30, int $limit = 20): array
    {
        $bundle = $this->getTopSalesAndPurchases($tenantId, $days, $limit);

        return array_values(array_filter(array_map(
            static fn ($row) => (int) ($row['product_id'] ?? 0),
            $bundle['top_sales']
        )));
    }

    public function countLowStockProducts(?int $tenantId): int
    {
        if ($tenantId === null || $tenantId <= 0) {
            return 0;
        }

        $threshold = $this->lowStockThreshold($tenantId);
        if ($threshold <= 0) {
            return 0;
        }

        return (int) $this->db->table('products')
            ->where('tenant_id', $tenantId)
            ->where('stock <=', $threshold)
            ->countAllResults();
    }

    public function countPendingSalePayments(?int $tenantId): int
    {
        if ($tenantId === null || $tenantId <= 0) {
            return 0;
        }

        return (int) $this->db->table('pos_transactions')
            ->where('tenant_id', $tenantId)
            ->where('type', 'sale')
            ->where('remaining >', 0)
            ->countAllResults();
    }

    public function countPendingPurchases(?int $tenantId): int
    {
        if ($tenantId === null || $tenantId <= 0) {
            return 0;
        }

        return (int) $this->db->table('pos_transactions')
            ->where('tenant_id', $tenantId)
            ->whereIn('type', ['purchase', 'advance_purchase'])
            ->where('remaining >', 0)
            ->countAllResults();
    }
}
