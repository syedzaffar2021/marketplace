<?php

namespace App\Controllers\Pos;

class ReportsController extends BasePosController
{
    public function show($period = 'week')
    {
        $this->checkPermission('pos.reports.view');
        if ($this->request->getMethod() === 'GET' && ! $this->isApiRequest()) {
            $this->logActivity('report_viewed', sprintf('Report "%s" was viewed', (string) $period));

            return $this->posView('report');
        }

        $customerId = $this->request->getGet('customer_id');
        $companyId = $this->request->getGet('company_id');
        $productId = $this->request->getGet('product_id');
        $db = \Config\Database::connect();

        $saleBuilder = $db->table('pos_transactions')->where('type', 'sale');
        $purchaseBuilder = $db->table('pos_transactions')->whereIn('type', ['purchase', 'advance_purchase']);
        $paymentBuilder = $db->table('pos_transactions')->where('type', 'payment_received');
        $tenantId = $this->tenantId();

        $dateFrom = trim((string) $this->request->getGet('date_from'));
        $dateTo = trim((string) $this->request->getGet('date_to'));
        $hasCustomDateRange = $dateFrom !== '' || $dateTo !== '';

        foreach ([$saleBuilder, $purchaseBuilder, $paymentBuilder] as $builder) {
            if (! $hasCustomDateRange) {
                $this->transactionModel->applyPeriodFilter($builder, $period);
            }
            if ($tenantId !== null) {
                $builder->where('tenant_id', $tenantId);
            } else {
                $builder->where('1 = 0', null, false);
            }
            if ($customerId) {
                $builder->where('customer_id', $customerId);
            }
            if ($companyId) {
                $builder->where('company_id', $companyId);
            }
        }
        $from = ($dateFrom !== '') ? strtotime($dateFrom) : false;
        $to = ($dateTo !== '') ? strtotime($dateTo) : false;
        if ($from !== false && $to !== false && $from > $to) {
            [$from, $to] = [$to, $from];
        }
        if ($from !== false) {
            foreach ([$saleBuilder, $purchaseBuilder, $paymentBuilder] as $builder) {
                $builder->where('date >=', date('Y-m-d 00:00:00', $from));
            }
        }
        if ($to !== false) {
            foreach ([$saleBuilder, $purchaseBuilder, $paymentBuilder] as $builder) {
                $builder->where('date <=', date('Y-m-d 23:59:59', $to));
            }
        }

        if ($productId) {
            foreach ([$saleBuilder, $purchaseBuilder] as $builder) {
                $builder->groupStart()
                    ->where('product_id', $productId)
                    ->orLike('items', '"product_id":"' . $productId . '"')
                    ->orLike('items', '"product_id":' . $productId)
                ->groupEnd();
            }
        }

        return $this->response->setJSON([
            'sale' => $saleBuilder->get()->getResultArray(),
            'purchase' => $purchaseBuilder->get()->getResultArray(),
            'payments' => $paymentBuilder->get()->getResultArray(),
        ]);
    }
}
