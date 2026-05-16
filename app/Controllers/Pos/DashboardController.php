<?php

namespace App\Controllers\Pos;

class DashboardController extends BasePosController
{
    public function summary()
    {
        $this->checkPermission('pos.dashboard.view');
        $metrics  = service('posMetricsService');
        $tenantId = service('tenantContext')->id();

        $lowStock = $metrics->getLowStockProducts($tenantId, 5);

        $tops = $metrics->getTopSalesAndPurchases($tenantId, 30, 5);

        $cashInHand = $this->pettyCashModel->getBalance();
        $bankAccounts = $this->bankAccountModel->orderBy('name', 'ASC')->findAll();
        $bankBalance = array_reduce($bankAccounts, static fn ($carry, $item) => $carry + (float) ($item['balance'] ?? 0), 0.0);

        return $this->response->setJSON([
            'low_stock'              => $lowStock,
            'low_stock_count'        => $metrics->countLowStockProducts($tenantId),
            'pending_payments_count' => $metrics->countPendingSalePayments($tenantId),
            'pending_purchases_count'  => $metrics->countPendingPurchases($tenantId),
            'top_sales'              => $tops['top_sales'],
            'top_purchases'          => $tops['top_purchases'],
            'cash_in_hand'           => $cashInHand,
            'bank_balance'           => $bankBalance,
            'bank_accounts'          => $bankAccounts,
        ]);
    }
}
