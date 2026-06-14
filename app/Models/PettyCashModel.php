<?php

// app/Models/PettyCashModel.php
namespace App\Models;

class PettyCashModel extends TenantAwareModel {
    protected $table = 'petty_cash';
    protected $primaryKey = 'id';
    protected $allowedFields = ['tenant_id', 'voucher_no', 'transaction_date', 'description', 'type', 'amount', 'category'];

    // Helper to calculate current balance
    public function getBalance() {
        $tenantId = service('tenantContext')->id();

        if ($tenantId === null) {
            return 0;
        }

        $pettyCash = $this->builder()
            ->select("
                COALESCE(SUM(CASE WHEN type = 'credit' THEN amount ELSE 0 END), 0) AS credits,
                COALESCE(SUM(CASE WHEN type = 'debit' THEN amount ELSE 0 END), 0) AS debits
            ", false)->where('tenant_id', $tenantId)
            ->get()
            ->getRow();

        // $cashTransactions = $this->db->table('pos_transactions tx')
        //     ->join(
        //         'pos_transactions parent',
        //         'parent.id = tx.prev_transaction_id AND parent.tenant_id = ' . (int) $tenantId,
        //         'left'
        //     )
        //     ->select("
        //         COALESCE(SUM(CASE
        //             WHEN tx.type = 'sale'
        //                 OR (tx.type = 'payment_received' AND parent.type = 'sale')
        //             THEN tx.paid ELSE 0 END), 0) AS sales,
        //         COALESCE(SUM(CASE
        //             WHEN tx.type IN ('purchase', 'advance_purchase')
        //                 OR (tx.type IN ('payment_received', 'advance_payment') AND parent.type IN ('purchase', 'advance_purchase'))
        //             THEN tx.paid ELSE 0 END), 0) AS purchases
        //     ", false)
        //     ->where('tx.tenant_id', $tenantId)
        //     ->where('tx.payment_method', 'cash')
        //     ->get()
        //     ->getRow();

        return ((float) ($pettyCash->credits ?? 0))
            - ((float) ($pettyCash->debits ?? 0));

        return ((float) ($cashTransactions->sales ?? 0) + (float) ($pettyCash->credits ?? 0))
            - ((float) ($pettyCash->debits ?? 0) + (float) ($cashTransactions->purchases ?? 0));
    }
}
