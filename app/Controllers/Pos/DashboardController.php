<?php

namespace App\Controllers\Pos;

class DashboardController extends BasePosController
{
    public function summary()
    {
        $this->checkPermission('pos.dashboard.view');
        $lowStock = $this->productModel->builder()->where('stock <=', 20)->orderBy('stock', 'ASC')->get(5)->getResultArray();

        $transactions = $this->transactionModel
            ->where('date >=', date('Y-m-d H:i:s', strtotime('-30 days')))
            ->whereIn('type', ['sale', 'purchase'])
            ->findAll();

        $cashInHand = $this->pettyCashModel->getBalance();
        $bankAccounts = $this->bankAccountModel->orderBy('name', 'ASC')->findAll();
        $bankBalance = array_reduce($bankAccounts, static fn ($carry, $item) => $carry + (float) ($item['balance'] ?? 0), 0.0);

        $topSales = [];
        $topPurchases = [];

        foreach ($transactions as $tx) {
            $items = [];
            if (! empty($tx['items'])) {
                $items = json_decode($tx['items'], true);
            } elseif (! empty($tx['product_id'])) {
                $items = [['product_id' => $tx['product_id'], 'quantity' => $tx['quantity'], 'total' => $tx['total'], 'product_name' => '']];
            }
            if (! is_array($items)) {
                continue;
            }

            foreach ($items as $item) {
                $productId = $item['product_id'] ?? 0;
                if (! $productId) {
                    continue;
                }

                if ($tx['type'] === 'sale') {
                    if (! isset($topSales[$productId])) {
                        $product = $this->productModel->find($productId);
                        $topSales[$productId] = ['product_id' => $productId, 'product_name' => $item['product_name'] ?? ($product['name'] ?? 'Unknown'), 'quantity' => 0, 'total' => 0];
                    }
                    $topSales[$productId]['quantity'] += (float) ($item['quantity'] ?? 0);
                    $topSales[$productId]['total'] += (float) ($item['total'] ?? 0);
                } else {
                    if (! isset($topPurchases[$productId])) {
                        $product = $this->productModel->find($productId);
                        $topPurchases[$productId] = ['product_id' => $productId, 'product_name' => $item['product_name'] ?? ($product['name'] ?? 'Unknown'), 'quantity' => 0, 'total' => 0];
                    }
                    $topPurchases[$productId]['quantity'] += (float) ($item['quantity'] ?? 0);
                    $topPurchases[$productId]['total'] += (float) ($item['total'] ?? 0);
                }
            }
        }

        usort($topSales, static fn ($a, $b) => $b['quantity'] <=> $a['quantity']);
        usort($topPurchases, static fn ($a, $b) => $b['quantity'] <=> $a['quantity']);

        return $this->response->setJSON([
            'low_stock' => array_slice($lowStock, 0, 5),
            'top_sales' => array_slice($topSales, 0, 5),
            'top_purchases' => array_slice($topPurchases, 0, 5),
            'cash_in_hand' => $cashInHand,
            'bank_balance' => $bankBalance,
            'bank_accounts' => $bankAccounts,
        ]);
    }
}
