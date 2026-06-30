<?php

namespace App\Services;

/**
 * Manages the session-based shopping cart for a storefront tenant.
 */
class CartService
{
    /**
     * Get the current cart for a tenant.
     *
     * @return list<array{product_id: int, name: string, unit: string, quantity: float, rate: float, total: float}>
     */
    public function get(int $tenantId): array
    {
        return session()->get($this->key($tenantId)) ?? [];
    }

    /**
     * Save the cart state for a tenant.
     *
     * @param list<array<string, mixed>> $cart
     */
    public function save(int $tenantId, array $cart): void
    {
        session()->set($this->key($tenantId), $cart);
    }

    /**
     * Clear the entire cart for a tenant.
     */
    public function clear(int $tenantId): void
    {
        $this->save($tenantId, []);
    }

    /**
     * Add a product to the cart (or increment existing quantity).
     *
     * @param array<string, mixed> $product  The product row from DB
     * @param float                $quantity How many to add
     */
    public function add(int $tenantId, array $product, float $quantity): void
    {
        $cart = $this->get($tenantId);
        $productId = (int) ($product['id'] ?? 0);
        $index = $this->findIndex($cart, $productId);

        if ($index !== null) {
            $cart[$index]['quantity'] += $quantity;
            $cart[$index]['rate']  = (float) $product['sale_rate'];
            $cart[$index]['name']  = $product['name'];
            $cart[$index]['unit']  = $product['unit'];
            $cart[$index]['total'] = $cart[$index]['quantity'] * $cart[$index]['rate'];
        } else {
            $cart[] = [
                'product_id' => $productId,
                'name'       => $product['name'],
                'unit'       => $product['unit'],
                'quantity'   => $quantity,
                'rate'       => (float) $product['sale_rate'],
                'total'      => $quantity * (float) $product['sale_rate'],
            ];
        }

        $this->save($tenantId, $cart);
    }

    /**
     * Update the quantity of a cart item. Removes item if quantity ≤ 0.
     */
    public function update(int $tenantId, int $productId, int $quantity): bool
    {
        $cart  = $this->get($tenantId);
        $index = $this->findIndex($cart, $productId);

        if ($index === null) {
            return false;
        }

        if ($quantity <= 0) {
            array_splice($cart, $index, 1);
        } else {
            $cart[$index]['quantity'] = $quantity;
            $cart[$index]['total']    = $quantity * $cart[$index]['rate'];
        }

        $this->save($tenantId, $cart);

        return true;
    }

    /**
     * Remove a specific product from the cart.
     */
    public function remove(int $tenantId, int $productId): void
    {
        $cart = $this->get($tenantId);
        $cart = array_values(array_filter(
            $cart,
            static fn(array $item): bool => (int) ($item['product_id'] ?? 0) !== $productId,
        ));
        $this->save($tenantId, $cart);
    }

    /**
     * Get a summary of the current cart (count + total).
     *
     * @return array{count: int, total: float}
     */
    public function summary(int $tenantId): array
    {
        return $this->summarize($this->get($tenantId));
    }

    /**
     * Summarize a cart array.
     *
     * @param list<array<string, mixed>> $cart
     * @return array{count: int, total: float}
     */
    public function summarize(array $cart): array
    {
        $total = 0.0;
        $count = 0;

        foreach ($cart as $item) {
            $count++;
            $total += (float) ($item['total'] ?? 0);
        }

        return ['count' => $count, 'total' => $total];
    }

    /**
     * Build a product_id → cart-item lookup map.
     *
     * @return array<int, array<string, mixed>>
     */
    public function indexByProduct(int $tenantId): array
    {
        $map = [];
        foreach ($this->get($tenantId) as $item) {
            $map[(int) ($item['product_id'] ?? 0)] = $item;
        }

        return $map;
    }

    // ──────────────────────────────────────────────
    // Private helpers
    // ──────────────────────────────────────────────

    private function key(int $tenantId): string
    {
        return 'shop_cart_' . $tenantId;
    }

    /**
     * @param list<array<string, mixed>> $cart
     */
    private function findIndex(array $cart, int $productId): ?int
    {
        foreach ($cart as $index => $item) {
            if ((int) ($item['product_id'] ?? 0) === $productId) {
                return $index;
            }
        }

        return null;
    }
}
