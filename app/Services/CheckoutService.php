<?php

namespace App\Services;

use App\Models\CustomerModel;
use App\Models\PosTransactionModel;
use App\Models\ProductModel;

/**
 * Handles the checkout flow: validates cart items against DB,
 * creates/updates customer, inserts the transaction, and clears the cart.
 *
 * Stock is NOT deducted here for storefront orders (pre-bookings).
 * The admin confirms/completes the order, which then adjusts stock.
 */
class CheckoutService
{
    /**
     * @param array{
     *     customer_name: string,
     *     customer_mobile: string,
     *     customer_phone: string,
     *     customer_address: string,
     *     payment_method: string,
     * } $buyer
     * @param list<array<string, mixed>> $cart  The cart items (from CartService)
     * @param int|null $directProductId  If buying a single product directly
     * @param float    $directQuantity   Quantity for direct buy
     *
     * @return array{success: bool, orderId?: int, error?: string, items?: list<array<string, mixed>>, total?: float}
     */
    public function process(
        int    $tenantId,
        array  $buyer,
        array  $cart = [],
        ?int   $directProductId = null,
        float  $directQuantity = 1,
    ): array {
        $db = db_connect();
        $items      = [];
        $orderTotal = 0.0;
        $firstProduct = null;

        if ($directProductId !== null && $directProductId > 0) {
            // ── Direct "Buy now" checkout ──
            $product = $db->table('products')
                ->where('tenant_id', $tenantId)
                ->where('show_on_storefront', 1)
                ->where('id', $directProductId)
                ->get(1)
                ->getRowArray();

            if (! $product) {
                return ['success' => false, 'error' => 'Product is no longer available.'];
            }

            $items[] = [
                'product_id' => $directProductId,
                'name'       => $product['name'],
                'unit'       => $product['unit'],
                'quantity'   => $directQuantity,
                'rate'       => (float) $product['sale_rate'],
                'total'      => $directQuantity * (float) $product['sale_rate'],
            ];
            $orderTotal   = $items[0]['total'];
            $firstProduct = $product;
        } else {
            // ── Cart checkout — batch-fetch products to avoid N+1 ──
            if (empty($cart)) {
                return ['success' => false, 'error' => 'Your cart is empty. Add items before checkout.'];
            }

            $productIds = array_map(
                static fn(array $item): int => (int) ($item['product_id'] ?? 0),
                $cart,
            );
            $productIds = array_filter($productIds);

            if (empty($productIds)) {
                return ['success' => false, 'error' => 'Your cart items are unavailable.'];
            }

            $rows = $db->table('products')
                ->where('tenant_id', $tenantId)
                ->where('show_on_storefront', 1)
                ->whereIn('id', $productIds)
                ->get()
                ->getResultArray();

            $productsById = [];
            foreach ($rows as $row) {
                $productsById[(int) $row['id']] = $row;
            }

            foreach ($cart as $item) {
                $pid     = (int) ($item['product_id'] ?? 0);
                $product = $productsById[$pid] ?? null;

                if (! $product) {
                    continue; // skip unavailable
                }

                $qty = (float) ($item['quantity'] ?? 0);
                $items[] = [
                    'product_id' => $pid,
                    'name'       => $product['name'],
                    'unit'       => $product['unit'],
                    'quantity'   => $qty,
                    'rate'       => (float) $product['sale_rate'],
                    'total'      => $qty * (float) $product['sale_rate'],
                ];
                $orderTotal += $items[count($items) - 1]['total'];

                if ($firstProduct === null) {
                    $firstProduct = $product;
                }
            }

            if (empty($items)) {
                return ['success' => false, 'error' => 'Your cart items are unavailable.'];
            }
        }

        // ── Upsert customer ──
        $customerModel = new CustomerModel();
        $customer = $customerModel->where('tenant_id', $tenantId)
            ->where('mobile', $buyer['customer_mobile'])
            ->first();

        if ($customer) {
            $customerId = $customer['id'];
            if ($buyer['customer_name'] !== $customer['name']) {
                $customerModel->update($customerId, ['name' => $buyer['customer_name']]);
            }
            $customerModel->updateBalance($customerId, $orderTotal, 0);
        } else {
            $customerModel->insert([
                'tenant_id'       => $tenantId,
                'name'            => $buyer['customer_name'],
                'mobile'          => $buyer['customer_mobile'],
                'total_purchases' => $orderTotal,
                'total_paid'      => 0,
                'balance'         => $orderTotal,
            ]);
            $customerId = (int) $customerModel->getInsertID();
        }

        // ── Insert transaction ──
        $paymentMethod = $buyer['payment_method'];
        $transactionModel = new PosTransactionModel();
        $transactionModel->insert([
            'tenant_id'       => $tenantId,
            'type'            => 'sale',
            'product_id'      => (int) ($items[0]['product_id'] ?? 0),
            'customer_id'     => $customerId,
            'quantity'        => array_reduce(
                $items,
                static fn(float $carry, array $item): float => $carry + (float) ($item['quantity'] ?? 0),
                0.0,
            ),
            'unit'            => $firstProduct['unit'] ?? null,
            'rate'            => (float) ($items[0]['rate'] ?? 0),
            'items'           => json_encode($items),
            'total'           => $orderTotal,
            'paid'            => 0,
            'remaining'       => $orderTotal,
            'payment_method'  => $paymentMethod,
            'delivery_status' => 'pending',
            'storefront_order' => 1,
            'pre_booking'     => 1,
            'remarks'         => json_encode([
                'customer_phone'   => $buyer['customer_phone'],
                'customer_address' => $buyer['customer_address'],
                'payment_note'     => $paymentMethod === 'bank'
                    ? 'Bank transfer requested'
                    : 'Cash on delivery requested',
            ]),
            'date' => date('Y-m-d H:i:s'),
        ]);

        // NOTE: Stock is NOT deducted for storefront pre-booking orders.
        // Admin will confirm the order via POS which then adjusts stock.

        $orderId = (int) $transactionModel->getInsertID();

        return [
            'success' => true,
            'orderId' => $orderId,
            'items'   => $items,
            'total'   => $orderTotal,
            'product' => $firstProduct,
        ];
    }
}
