<?php

namespace App\Controllers\Pos;

class TransactionsController extends BasePosController
{
    public function index()
    {
        if ($this->request->getMethod() === 'GET' && ! $this->isApiRequest()) {
            $this->checkPermission('pos.transactions.view');
            return $this->posView('transactions');
        }

        if ($this->request->getMethod() === 'POST') {
            // Permission checked inside store()
            return $this->store();
        }

        $subquery = "(SELECT COALESCE(SUM(p2.paid), 0)
              FROM pos_transactions p2
              WHERE p2.prev_transaction_id = parent.id AND {$this->tenantSql('p2')})";

        $select = "pos_transactions.*,
                customers.name as customer_name,
                customers.mobile as customer_mobile,
                companies.name as company_name,
                companies.contact as company_contact,
                bank_accounts.name as bank_account_name,
                (parent.total - (parent.paid + $subquery)) as remaining";

        $this->checkPermission('pos.transactions.view');

        if ($this->shouldPaginateApi()) {
            $builder = $this->transactionModel->builder();
            $builder->select($select, false);
            $builder->join('pos_transactions as parent', 'parent.id = COALESCE(pos_transactions.prev_transaction_id, pos_transactions.id) AND ' . $this->tenantSql('parent'), 'left');
            $builder->join('customers', 'customers.id = pos_transactions.customer_id AND ' . $this->tenantSql('customers'), 'left');
            $builder->join('companies', 'companies.id = pos_transactions.company_id AND ' . $this->tenantSql('companies'), 'left');
            $builder->join('bank_accounts', 'bank_accounts.id = pos_transactions.bank_account_id AND ' . $this->tenantSql('bank_accounts'), 'left');

            $type = trim((string) $this->request->getGet('type'));
            $customerId = $this->request->getGet('customer_id');
            $companyId = $this->request->getGet('company_id');
            $remainingOnly = $this->request->getGet('remaining_only') === '1';
            $preBooking = $this->request->getGet('pre_booking');

            if ($type !== '') {
                $builder->where('pos_transactions.type', $type);
            }
            if ($customerId) {
                $builder->where('pos_transactions.customer_id', $customerId);
            }
            if ($companyId) {
                $builder->where('pos_transactions.company_id', $companyId);
            }
            if ($remainingOnly) {
                $builder->where("(pos_transactions.total - (pos_transactions.paid + $subquery)) >", 0, false);
            }
            if ($preBooking !== null && $preBooking !== '') {
                $builder->where('pos_transactions.pre_booking', (int) $preBooking);
            }

            $dateFrom = trim((string) $this->request->getGet('date_from'));
            $dateTo = trim((string) $this->request->getGet('date_to'));
            $from = ($dateFrom !== '') ? strtotime($dateFrom) : false;
            $to = ($dateTo !== '') ? strtotime($dateTo) : false;
            if ($from !== false && $to !== false && $from > $to) {
                [$from, $to] = [$to, $from];
            }
            if ($from !== false) {
                $builder->where('pos_transactions.date >=', date('Y-m-d 00:00:00', $from));
            }
            if ($to !== false) {
                $builder->where('pos_transactions.date <=', date('Y-m-d 23:59:59', $to));
            }

            $search = trim((string) $this->request->getGet('search'));
            if ($search !== '') {
                $builder->groupStart()
                    ->like('customers.name', $search)
                    ->orLike('customers.mobile', $search)
                    ->orLike('companies.name', $search)
                    ->orLike('pos_transactions.items', $search)
                ->groupEnd();
            }

            return $this->paginatedResponse($builder, 'pos_transactions.date');
        }

        return $this->response->setJSON(
            $this->transactionModel
                ->select($select, false)
                ->join('pos_transactions as parent', 'parent.id = COALESCE(pos_transactions.prev_transaction_id, pos_transactions.id) AND ' . $this->tenantSql('parent'), 'left')
                ->join('customers', 'customers.id = pos_transactions.customer_id AND ' . $this->tenantSql('customers'), 'left')
                ->join('companies', 'companies.id = pos_transactions.company_id AND ' . $this->tenantSql('companies'), 'left')
                ->join('bank_accounts', 'bank_accounts.id = pos_transactions.bank_account_id AND ' . $this->tenantSql('bank_accounts'), 'left')
                ->where('pos_transactions.date >=', date('Y-m-d H:i:s', strtotime('-120 days')))
                ->orderBy('pos_transactions.date', 'DESC')
                ->findAll()
        );
    }

    protected function normalizeSortByColumn(string $sortBy): string
    {
        if ($sortBy === 'date') {
            return 'pos_transactions.date';
        }

        return $sortBy;
    }

    public function delete($id)
    {
        $transaction = $this->transactionModel->find($id);
        if (! $transaction) {
            return $this->response->setJSON(['success' => false, 'message' => 'Transaction not found.'], 404);
        }

        if (in_array($transaction['type'], ['sale', 'payment_received'], true)) {
            $this->checkPermission('pos.sale.delete');
        } else {
            $this->checkPermission('pos.purchase.delete');
        }

        $this->transactionModel->delete($id);
        $this->logActivity(
            'transaction_deleted',
            sprintf(
                '%s transaction #%d was deleted',
                ucwords(str_replace('_', ' ', (string) ($transaction['type'] ?? 'Unknown'))),
                (int) $id
            )
        );

        return $this->response->setJSON(['success' => true]);
    }

    public function complete($id)
    {
        $this->checkPermission('pos.sale.edit');

        $transaction = $this->transactionModel->find($id);
        if (! $transaction) {
            return $this->response->setJSON(['success' => false, 'message' => 'Transaction not found.'], 404);
        }

        $this->transactionModel->update($id, ['delivery_status' => 'completed']);
        $this->logActivity('pre_booking_completed', sprintf('Pre-booking #%d was marked complete', (int) $id));

        return $this->response->setJSON(['success' => true]);
    }

    public function get($id)
    {
        $select = "pos_transactions.*, 
                   customers.name as customer_name, 
                   customers.mobile as customer_mobile, 
                   companies.name as company_name,
                   products.category as product_category";

        $transaction = $this->transactionModel->builder()
            ->select($select, false)
            ->join('customers', 'customers.id = pos_transactions.customer_id AND ' . $this->tenantSql('customers'), 'left')
            ->join('companies', 'companies.id = pos_transactions.company_id AND ' . $this->tenantSql('companies'), 'left')
            ->join('products', 'products.id = pos_transactions.product_id AND ' . $this->tenantSql('products'), 'left')
            ->where('pos_transactions.id', $id)
            ->where($this->tenantSql('pos_transactions'))
            ->get()
            ->getRowArray();

        if (! $transaction) {
            return $this->response->setJSON(['success' => false, 'message' => 'Transaction not found.'], 404);
        }

        return $this->response->setJSON($transaction);
    }

    public function update($id)
    {
        $oldTx = $this->transactionModel->find($id);
        if (! $oldTx) {
            return $this->response->setJSON(['success' => false, 'message' => 'Transaction not found.'], 404);
        }

        $post = $this->getJsonOrPost();
        $type = $post['type'] ?? $oldTx['type'];

        if (in_array($type, ['sale', 'payment_received'], true)) {
            $this->checkPermission('pos.sale.edit');
        } else {
            $this->checkPermission('pos.purchase.edit');
        }

        // Reverse old stock
        $oldItems = [];
        if ($oldTx['items']) {
            $oldItems = json_decode($oldTx['items'], true) ?: [];
        } elseif ($oldTx['product_id']) {
            $oldItems = [['product_id' => $oldTx['product_id'], 'quantity' => $oldTx['quantity']]];
        }

        foreach ($oldItems as $item) {
            if (! empty($item['product_id'])) {
                $qty = (float) ($item['quantity'] ?? 0);
                if ($oldTx['type'] === 'sale') {
                    $this->productModel->adjustStock((int) $item['product_id'], $qty);
                } else {
                    $this->productModel->adjustStock((int) $item['product_id'], -$qty);
                }
            }
        }

        // Reverse old financial movement
        $this->reverseFinancialMovement($oldTx);

        // Process new items
        $items = $this->normalizeTransactionItems($post, $type);
        $qty = 0.0;
        foreach ($items as $item) {
            $qty += (float) ($item['quantity'] ?? 0);
        }

        $total = 0.0;
        if (! empty($items)) {
            foreach ($items as $item) {
                $total += (float) ($item['total'] ?? 0);
            }
        } else {
            $total = (float) ($post['total'] ?? 0);
        }
        
        $paid = (float) ($post['paid'] ?? 0);
        $remaining = ($total - $paid);
        $firstItem = $items[0] ?? null;
        $customerId = $post['customer_id'] ?? $oldTx['customer_id'];

        if ($type === 'sale') {
            $customerResult = $this->resolveSaleCustomer(
                (string) ($post['customer_name'] ?? ''),
                (string) ($post['customer_mobile'] ?? ''),
                $total,
                $paid,
                $customerId ? (int) $customerId : null
            );
            $customerId = $customerResult['id'];

            if ($customerResult['created']) {
                $this->logActivity('customer_created', sprintf('Customer "%s" was created during sale update', (string) $post['customer_name']));
            }
        }

        $paymentMethod = $this->normalizePaymentMethod($post['payment_method'] ?? null, $oldTx['payment_method'] ?? 'cash');

        $data = [
            'product_id' => $firstItem['product_id'] ?? ($post['product_id'] ?? $oldTx['product_id']),
            'company_id' => $post['company_id'] ?? $oldTx['company_id'],
            'customer_id' => $customerId,
            'quantity' => $qty,
            'unit' => $firstItem['unit'] ?? ($post['unit'] ?? $oldTx['unit']),
            'rate' => (float) ($firstItem['rate'] ?? ($post['rate'] ?? $oldTx['rate'])),
            'items' => ! empty($items) ? json_encode($items) : null,
            'total' => $total,
            'paid' => $paid,
            'remaining' => $remaining,
            'payment_method' => $paymentMethod,
            'bank_account_id' => ! empty($post['bank_account_id']) ? (int) $post['bank_account_id'] : ($oldTx['bank_account_id'] ?? null),
            'pre_booking' => isset($post['pre_booking']) ? (! empty($post['pre_booking']) ? 1 : 0) : $oldTx['pre_booking'],
            'delivery_date' => $post['delivery_date'] ?? $oldTx['delivery_date'],
            'transport_fee_paid' => isset($post['transport_fee_paid']) ? (! empty($post['transport_fee_paid']) ? 1 : 0) : $oldTx['transport_fee_paid'],
            'remarks' => $post['remarks'] ?? $oldTx['remarks'],
        ];

        $this->transactionModel->update($id, $data);

        $this->logActivity('transaction_updated', sprintf('Transaction #%d was updated', (int) $id));

        // Apply new stock
        foreach ($items as $item) {
            if ($type === 'sale' && ! empty($item['product_id'])) {
                $this->productModel->adjustStock((int) $item['product_id'], -(float) $item['quantity']);
            } elseif (in_array($type, ['purchase', 'advance_purchase'], true) && ! empty($item['product_id'])) {
                $this->productModel->adjustStock((int) $item['product_id'], (float) $item['quantity']);
            }
        }

        // Apply new financial movement
        if ($paid > 0) {
            $this->applyFinancialMovement($type, $paid, $data['payment_method'], $data['bank_account_id']);
        }

        return $this->response->setJSON(['success' => true]);
    }

    protected function reverseFinancialMovement(array $tx): void
    {
        $amount = (float) ($tx['paid'] ?? 0);
        if ($amount <= 0) return;

        $method = $tx['payment_method'] ?? 'cash';
        if ($method === 'cash') {
            $reversalType = in_array($tx['type'], ['sale', 'payment_received'], true) ? 'debit' : 'credit';
            $this->pettyCashModel->insert([
                'tenant_id' => $this->tenantId(),
                'voucher_no' => $this->makePettyCashVoucherNo('PC-REV'),
                'transaction_date' => date('Y-m-d H:i:s'),
                'description' => "Reversal of {$tx['type']} #{$tx['id']}",
                'type' => $reversalType,
                'amount' => $amount,
                'category' => 'pos_reversal',
            ]);
        } elseif (! empty($tx['bank_account_id'])) {
            $bankAccount = $this->bankAccountModel->find($tx['bank_account_id']);
            if ($bankAccount) {
                $newBalance = (float) $bankAccount['balance'];
                if (in_array($tx['type'], ['sale', 'payment_received'], true)) {
                    $newBalance -= $amount;
                } else {
                    $newBalance += $amount;
                }
                $this->bankAccountModel->update($tx['bank_account_id'], ['balance' => $newBalance]);
            }
        }
    }

    protected function normalizePaymentMethod(?string $paymentMethod, string $default = 'cash'): string
    {
        $allowedMethods = ['cash', 'bank', 'easypaisa', 'jazzcash'];

        if (in_array($paymentMethod, $allowedMethods, true)) {
            return $paymentMethod;
        }

        return in_array($default, $allowedMethods, true) ? $default : 'cash';
    }

    protected function store()
    {
        $post = $this->getJsonOrPost();
        $type = $post['type'] ?? null;

        if (in_array($type, ['sale', 'payment_received'], true)) {
            $this->checkPermission('pos.sale.create');
        } else {
            $this->checkPermission('pos.purchase.create');
        }

        // Direct customer payment (not tied to a specific sale transaction)
        if ($type === 'payment_received' && ! empty($post['customer_id']) && empty($post['transaction_id'])) {
            return $this->storeCustomerDirectPayment($post);
        }

        if ($type === 'payment_received' && ! empty($post['transaction_id'])) {
            $response = $this->storeCustomerPayment($post);
            if ($response) {
                return $response;
            }
        }

        if ($type === 'advance_payment' && ! empty($post['transaction_id'])) {
            $response = $this->storeSupplierPayment($post);
            if ($response) {
                return $response;
            }
        }

        $items = $this->normalizeTransactionItems($post, $type);
        $qty = 0.0;
        foreach ($items as $item) {
            $qty += (float) ($item['quantity'] ?? 0);
        }

        $total = ! empty($items)
            ? array_reduce($items, static fn (float $carry, array $item): float => $carry + (float) ($item['total'] ?? 0), 0.0)
            : (float) ($post['total'] ?? 0);
        $paid = (float) ($post['paid'] ?? 0);
        $remaining = ($total - $paid);
        $firstItem = $items[0] ?? null;
        $customerId = $post['customer_id'] ?? null;
        $customerWasCreated = false;

        if ($type === 'sale') {
            $customerResult = $this->resolveSaleCustomer(
                (string) ($post['customer_name'] ?? ''),
                (string) ($post['customer_mobile'] ?? ''),
                $total,
                $paid,
                $customerId ? (int) $customerId : null
            );
            $customerId = $customerResult['id'];
            $customerWasCreated = $customerResult['created'];

            if ($customerWasCreated) {
                $this->logActivity('customer_created', sprintf('Customer "%s" was created during sale', (string) $post['customer_name']));
            }
        }

        $paymentMethod = $this->normalizePaymentMethod($post['payment_method'] ?? null);

        $data = [
            'type' => $type,
            'product_id' => $firstItem['product_id'] ?? ($post['product_id'] ?? null),
            'company_id' => $post['company_id'] ?? null,
            'customer_id' => $customerId,
            'quantity' => $qty,
            'unit' => $firstItem['unit'] ?? ($post['unit'] ?? null),
            'rate' => (float) ($firstItem['rate'] ?? ($post['rate'] ?? 0)),
            'items' => ! empty($items) ? json_encode($items) : null,
            'total' => $total,
            'paid' => $paid,
            'remaining' => $remaining,
            'payment_method' => $paymentMethod,
            'bank_account_id' => ! empty($post['bank_account_id']) ? (int) $post['bank_account_id'] : null,
            'pre_booking' => ! empty($post['pre_booking']) ? 1 : 0,
            'delivery_status' => ! empty($post['pre_booking']) ? 'pending' : 'completed',
            'transport_fee_paid' => ! empty($post['transport_fee_paid']) ? 1 : 0,
            'remarks' => $post['remarks'] ?? null,
            'delivery_date' => $post['delivery_date'] ?? null,
            'date' => date('Y-m-d H:i:s'),
        ];

        $this->transactionModel->insert($data);
        $transactionType = (string) $type;
        $action = match ($transactionType) {
            'sale' => 'sale_created',
            'purchase' => 'purchase_created',
            'advance_purchase' => 'advance_purchase_created',
            default => 'transaction_created',
        };
        $this->logActivity(
            $action,
            sprintf(
                '%s was recorded with total %.2f%s',
                ucwords(str_replace('_', ' ', $transactionType)),
                $total,
                $this->describeTransactionParty(
                    ! empty($customerId) ? (int) $customerId : null,
                    ! empty($post['company_id']) ? (int) $post['company_id'] : null
                )
            )
        );

        foreach ($items as $item) {
            if ($type === 'sale' && ! empty($item['product_id'])) {
                $this->productModel->adjustStock((int) $item['product_id'], -(float) $item['quantity']);
            }
            if ($type === 'purchase' && ! empty($item['product_id'])) {
                $this->productModel->adjustStock((int) $item['product_id'], (float) $item['quantity']);
            }
            if ($type === 'advance_purchase' && ! empty($item['product_id'])) {
                $this->productModel->adjustStock((int) $item['product_id'], (float) $item['quantity']);
            }
        }

        if ($paid > 0) {
            $this->applyFinancialMovement($type, $paid, $data['payment_method'], $data['bank_account_id']);
        }

        if ($type === 'sale' && ! empty($customerId) && ! $customerWasCreated) {
            // Balance is calculated dynamically from transactions.
        }

        return $this->response->setJSON(['success' => true]);
    }

    protected function resolveSaleCustomer(string $name, string $mobile, float $total, float $paid, ?int $fallbackCustomerId = null): array
    {
        $customerName = trim($name);
        $customerMobile = trim($mobile);

        if ($customerName === '' && $customerMobile === '') {
            return [
                'id' => $fallbackCustomerId,
                'created' => false,
            ];
        }

        $existingCustomer = $this->customerModel->findBySaleIdentity($customerName, $customerMobile);
        if ($existingCustomer) {
            $customerId = (int) $existingCustomer['id'];
            $updates = [];

            if ($customerName !== '' && trim((string) ($existingCustomer['name'] ?? '')) === '') {
                $updates['name'] = $customerName;
            }

            if ($customerMobile !== '' && trim((string) ($existingCustomer['mobile'] ?? '')) === '') {
                $updates['mobile'] = $customerMobile;
            }

            if ($updates !== []) {
                $this->customerModel->update($customerId, $updates);
            }

            return [
                'id' => $customerId,
                'created' => false,
            ];
        }

        $this->customerModel->insert([
            'name' => $customerName !== '' ? $customerName : null,
            'mobile' => $customerMobile !== '' ? $customerMobile : null,
            'total_purchases' => $total,
            'total_paid' => $paid,
            'balance' => $total - $paid,
        ]);

        return [
            'id' => (int) $this->customerModel->getInsertID(),
            'created' => true,
        ];
    }

    protected function applyFinancialMovement(string $type, float $amount, string $paymentMethod, ?int $bankAccountId): void
    {
        if ($amount <= 0) {
            return;
        }

        if ($paymentMethod === 'cash') {
            $entryType = in_array($type, ['sale', 'payment_received'], true) ? 'credit' : 'debit';
            $description = in_array($type, ['sale', 'payment_received'], true)
                ? 'Cash received from sale or customer payment'
                : 'Cash paid for purchase or supplier payment';

            $this->pettyCashModel->insert([
                'tenant_id' => $this->tenantId(),
                'voucher_no' => $this->makePettyCashVoucherNo('PC-POS'),
                'transaction_date' => date('Y-m-d H:i:s'),
                'description' => $description,
                'type' => $entryType,
                'amount' => $amount,
                'category' => 'pos',
            ]);
            return;
        }

        if (! empty($bankAccountId)) {
            $bankAccount = $this->bankAccountModel->find($bankAccountId);
            if (! empty($bankAccount)) {
                $newBalance = (float) $bankAccount['balance'];
                if (in_array($type, ['sale', 'payment_received'], true)) {
                    $newBalance += $amount;
                } else {
                    $newBalance -= $amount;
                }

                $this->bankAccountModel->update($bankAccountId, ['balance' => $newBalance]);
            }
        }
    }

    protected function makePettyCashVoucherNo(string $prefix = 'PC'): string
    {
        return substr($prefix . '-' . time(), 0, 20);
    }

    protected function storeCustomerDirectPayment(array $post)
    {
        $customerId   = (int) ($post['customer_id'] ?? 0);
        $paymentAmount = (float) ($post['paid'] ?? 0);
        $paymentMethod = $this->normalizePaymentMethod($post['payment_method'] ?? null);
        $bankAccountId = ! empty($post['bank_account_id']) ? (int) $post['bank_account_id'] : null;
        $remarks       = $post['remarks'] ?? null;

        if ($customerId <= 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid customer.'], 422);
        }

        if ($paymentAmount <= 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'Payment amount must be greater than zero.'], 422);
        }

        $customer = $this->customerModel->find($customerId);
        if (! $customer) {
            return $this->response->setJSON(['success' => false, 'message' => 'Customer not found.'], 404);
        }

        $this->transactionModel->insert([
            'type'           => 'payment_received',
            'customer_id'    => $customerId,
            'paid'           => $paymentAmount,
            'total'          => $paymentAmount,
            'remaining'      => 0,
            'payment_method' => $paymentMethod,
            'bank_account_id'=> $bankAccountId,
            'remarks'        => $remarks,
            'date'           => date('Y-m-d H:i:s'),
        ]);

        $this->applyFinancialMovement('payment_received', $paymentAmount, $paymentMethod, $bankAccountId);
        $this->logActivity('payment_received', sprintf('Direct payment of %.2f received from customer "%s"', $paymentAmount, (string) ($customer['name'] ?? ('Customer #' . $customerId))));

        return $this->response->setJSON(['success' => true, 'message' => 'Payment received successfully.']);
    }

    protected function storeCustomerPayment(array $post)
    {
        $transaction = $this->transactionModel->find($post['transaction_id']);
        if (! $transaction || empty($transaction['customer_id'])) {
            return null;
        }

        $customerId = $transaction['customer_id'];
        $paymentAmount = (float) ($post['paid'] ?? 0);
        $paymentMethod = $this->normalizePaymentMethod($post['payment_method'] ?? null);
        $bankAccountId = ! empty($post['bank_account_id']) ? (int) $post['bank_account_id'] : null;

        $this->transactionModel->insert([
            'type' => $post['type'],
            'prev_transaction_id' => $transaction['id'] ?? null,
            'product_id' => $transaction['product_id'] ?? null,
            'company_id' => $transaction['company_id'] ?? null,
            'customer_id' => $customerId,
            'quantity' => $transaction['quantity'] ?? null,
            'unit' => $transaction['unit'] ?? null,
            'rate' => (float) ($transaction['rate'] ?? 0),
            'items' => $transaction['items'] ?? null,
            'total' => $transaction['total'] ?? null,
            'paid' => $paymentAmount,
            'remaining' => 0,
            'payment_method' => $paymentMethod,
            'bank_account_id' => $bankAccountId,
            'remarks' => $post['remarks'] ?? null,
            'delivery_date' => $post['delivery_date'] ?? null,
            'date' => date('Y-m-d H:i:s'),
        ]);

        $this->applyFinancialMovement('payment_received', $paymentAmount, $paymentMethod, $bankAccountId);

        $customer = $this->customerModel->find($customerId);
        $this->logActivity('payment_received', sprintf('Payment received for customer "%s"', (string) ($customer['name'] ?? ('Customer #' . $customerId))));

        return $this->response->setJSON(['success' => true, 'message' => 'Payment received successfully.']);
    }

    protected function storeSupplierPayment(array $post)
    {
        $transaction = $this->transactionModel->find($post['transaction_id']);
        if (! $transaction || empty($transaction['company_id'])) {
            return null;
        }

        $paymentAmount = (float) ($post['paid'] ?? 0);
        $paymentMethod = $this->normalizePaymentMethod($post['payment_method'] ?? null);
        $bankAccountId = ! empty($post['bank_account_id']) ? (int) $post['bank_account_id'] : null;

        $this->transactionModel->insert([
            'type' => $post['type'],
            'prev_transaction_id' => $transaction['id'] ?? null,
            'product_id' => $transaction['product_id'] ?? null,
            'company_id' => $transaction['company_id'] ?? null,
            'customer_id' => $transaction['customer_id'] ?? null,
            'quantity' => $transaction['quantity'] ?? null,
            'unit' => $transaction['unit'] ?? null,
            'rate' => (float) ($transaction['rate'] ?? 0),
            'items' => $transaction['items'] ?? null,
            'total' => $transaction['total'] ?? null,
            'paid' => $paymentAmount,
            'remaining' => 0,
            'payment_method' => $paymentMethod,
            'bank_account_id' => $bankAccountId,
            'remarks' => $post['remarks'] ?? null,
            'delivery_date' => $post['delivery_date'] ?? null,
            'date' => date('Y-m-d H:i:s'),
        ]);

        $this->applyFinancialMovement('advance_payment', $paymentAmount, $paymentMethod, $bankAccountId);

        $company = $this->companyModel->find($transaction['company_id']);
        $this->logActivity('advance_payment', sprintf('Purchase payment was recorded for supplier "%s"', (string) ($company['name'] ?? ('Supplier #' . $transaction['company_id']))));

        return $this->response->setJSON(['success' => true]);
    }
}
