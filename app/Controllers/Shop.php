<?php

namespace App\Controllers;

use App\Models\CustomerModel;
use App\Models\PosTransactionModel;
use App\Models\ProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Public read-only catalog for a tenant (no session).
 */
class Shop extends BaseController
{
    public function index(string $slug): ResponseInterface|string
    {
        $tenant = $this->resolveTenant($slug);
        if ($tenant === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $tenantId = (int) $tenant['id'];
        $prefs     = service('tenantSettingsService')->storefrontForTenant($tenantId);
        if (empty($prefs['enabled'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $db = db_connect();

        $q        = trim((string) $this->request->getGet('q'));
        $category = trim((string) $this->request->getGet('category'));
        $filter   = trim((string) $this->request->getGet('filter'));
        $sort     = strtolower(trim((string) $this->request->getGet('sort')));
        $sortDir  = $sort === 'name_desc' ? 'DESC' : 'ASC';

        $builder = $db->table('products')
            ->where('tenant_id', $tenantId)
            ->where('show_on_storefront', 1);

        if ($q !== '') {
            $builder->groupStart()->like('name', $q)->orLike('category', $q)->groupEnd();
        }
        if ($category !== '') {
            $builder->where('category', $category);
        }

        if ($filter === 'top') {
            $topIds = service('posMetricsService')->getTopSellingProductIds($tenantId, 30, 50);
            if ($topIds === []) {
                $builder->where('id', 0);
            } else {
                $builder->whereIn('id', $topIds);
            }
        } elseif ($filter === 'views') {
            $builder->where('view_count >', 0);
        }

        if ($filter === 'views') {
            $builder->orderBy('view_count', 'DESC')->orderBy('name', 'ASC');
        } else {
            $builder->orderBy('name', $sortDir);
        }

        $products = $builder->get(200)->getResultArray();

        $categories = $db->table('products')
            ->select('category')
            ->distinct()
            ->where('tenant_id', $tenantId)
            ->where('show_on_storefront', 1)
            ->where('category IS NOT NULL')
            ->where('category !=', '')
            ->orderBy('category', 'ASC')
            ->get()
            ->getResultArray();

        $cart = $this->getCart($tenantId);
        $cartByProduct = [];
        foreach ($cart as $item) {
            $cartByProduct[(int) ($item['product_id'] ?? 0)] = $item;
        }

        $data = [
            'title'      => ($tenant['name'] ?? 'Store') . ' · Catalog',
            'tenant'     => $tenant,
            'prefs'      => $prefs,
            'products'   => $products,
            'categories' => array_values(array_filter(array_column($categories, 'category'))),
            'q'          => $q,
            'category'   => $category,
            'filter'     => $filter,
            'sort'       => $sort,
            'cartCount'  => $this->cartSummary($cart)['count'],
            'cartByProduct' => $cartByProduct,
        ];

        return view('shop/index', $data);
    }

    public function product(string $slug, int $id): ResponseInterface|string
    {
        $tenant = $this->resolveTenant($slug);
        if ($tenant === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $tenantId = (int) $tenant['id'];
        $prefs    = service('tenantSettingsService')->storefrontForTenant($tenantId);
        if (empty($prefs['enabled'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $db = db_connect();
        $row = $db->table('products')
            ->where('tenant_id', $tenantId)
            ->where('show_on_storefront', 1)
            ->where('id', $id)
            ->get(1)
            ->getRowArray();

        if (! $row) {
            throw PageNotFoundException::forPageNotFound();
        }

        $this->maybeIncrementViews($tenantId, $id);

        $initialQuantity = max(1, (int) $this->request->getGet('quantity'));

        return view('shop/product', [
            'title'   => ($row['name'] ?? 'Product') . ' · ' . ($tenant['name'] ?? ''),
            'tenant'  => $tenant,
            'prefs'   => $prefs,
            'product' => $row,
            'cartCount' => $this->cartSummary($this->getCart($tenantId))['count'],
            'initialQuantity' => $initialQuantity,
        ]);
    }

    public function cart(string $slug): ResponseInterface|string
    {
        $tenant = $this->resolveTenant($slug);
        if ($tenant === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $tenantId = (int) $tenant['id'];
        $prefs    = service('tenantSettingsService')->storefrontForTenant($tenantId);
        if (empty($prefs['enabled'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $cart = $this->getCart($tenantId);

        return view('shop/cart', [
            'title' => ($tenant['name'] ?? 'Store') . ' · Cart',
            'tenant' => $tenant,
            'prefs' => $prefs,
            'cart' => $cart,
            'cartSummary' => $this->cartSummary($cart),
        ]);
    }

    public function addToCart(string $slug): ResponseInterface
    {
        $tenant = $this->resolveTenant($slug);
        if ($tenant === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $tenantId = (int) $tenant['id'];
        $prefs    = service('tenantSettingsService')->storefrontForTenant($tenantId);
        if (empty($prefs['enabled'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $post = $this->request->getPost();
        $productId = (int) ($post['product_id'] ?? 0);
        $quantity = max(1, (float) ($post['quantity'] ?? 1));

        if ($productId === 0) {
            return redirect()->back()->with('cartError', 'Invalid product selected.');
        }

        $db = db_connect();
        $product = $db->table('products')
            ->where('tenant_id', $tenantId)
            ->where('show_on_storefront', 1)
            ->where('id', $productId)
            ->get(1)
            ->getRowArray();

        if (! $product) {
            return redirect()->back()->with('cartError', 'Product not available for storefront cart.');
        }

        $cart = $this->getCart($tenantId);
        $index = $this->findCartItemIndex($cart, $productId);

        if ($index !== null) {
            $cart[$index]['quantity'] += $quantity;
            $cart[$index]['total'] = $cart[$index]['quantity'] * $cart[$index]['rate'];
        } else {
            $cart[] = [
                'product_id' => $productId,
                'name' => $product['name'],
                'unit' => $product['unit'],
                'quantity' => $quantity,
                'rate' => (float) $product['sale_rate'],
                'total' => $quantity * (float) $product['sale_rate'],
            ];
        }

        $this->saveCart($tenantId, $cart);

        $buyNow = (bool) ($post['buy_now'] ?? false);
        if ($buyNow) {
            return redirect()->to(site_url('shop/' . rawurlencode($slug) . '/cart'))->with('cartSuccess', 'Product added to cart.');
        }

        return redirect()->back()->with('cartSuccess', 'Product added to cart.');
    }

    public function updateCart(string $slug): ResponseInterface
    {
        $tenant = $this->resolveTenant($slug);
        if ($tenant === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $tenantId = (int) $tenant['id'];
        $post = $this->request->getPost();
        $productId = (int) ($post['product_id'] ?? 0);
        $quantity = max(0, (int) ($post['quantity'] ?? 0));

        $cart = $this->getCart($tenantId);
        $index = $this->findCartItemIndex($cart, $productId);

        if ($index === null) {
            return redirect()->back()->with('cartError', 'Product not found in cart.');
        }

        if ($quantity <= 0) {
            array_splice($cart, $index, 1);
        } else {
            $cart[$index]['quantity'] = $quantity;
            $cart[$index]['total'] = $quantity * $cart[$index]['rate'];
        }

        $this->saveCart($tenantId, $cart);

        return redirect()->back()->with('cartSuccess', 'Cart updated successfully.');
    }

    public function removeFromCart(string $slug): ResponseInterface
    {
        $tenant = $this->resolveTenant($slug);
        if ($tenant === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $tenantId = (int) $tenant['id'];
        $post = $this->request->getPost();
        $productId = (int) ($post['product_id'] ?? 0);

        $cart = $this->getCart($tenantId);
        $cart = array_values(array_filter($cart, static fn ($item) => (int) ($item['product_id'] ?? 0) !== $productId));
        $this->saveCart($tenantId, $cart);

        return redirect()->back()->with('cartSuccess', 'Item removed from cart.');
    }

    public function clearCart(string $slug): ResponseInterface
    {
        $tenant = $this->resolveTenant($slug);
        if ($tenant === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $tenantId = (int) $tenant['id'];
        $this->saveCart($tenantId, []);

        return redirect()->back()->with('cartSuccess', 'Cart cleared.');
    }

    public function checkout(string $slug): ResponseInterface|string
    {
        $tenant = $this->resolveTenant($slug);
        if ($tenant === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $tenantId = (int) $tenant['id'];
        $prefs    = service('tenantSettingsService')->storefrontForTenant($tenantId);
        if (empty($prefs['enabled'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        if ($this->request->getMethod() !== 'post') {
            return redirect()->to(site_url('shop/' . rawurlencode($slug)));
        }

        $post = $this->request->getPost();
        $cart = $this->getCart($tenantId);
        $directProductId = (int) ($post['product_id'] ?? 0);
        $directQuantity = max(1, (float) ($post['quantity'] ?? 1));
        $customerName = trim((string) ($post['customer_name'] ?? ''));
        $customerMobile = trim((string) ($post['customer_mobile'] ?? ''));
        $customerPhone = trim((string) ($post['customer_phone'] ?? ''));
        $customerAddress = trim((string) ($post['customer_address'] ?? ''));
        $paymentMethod = in_array($post['payment_method'] ?? 'cash', ['cash', 'bank'], true)
            ? $post['payment_method']
            : 'cash';

        if ($customerName === '' || $customerMobile === '' || $customerAddress === '') {
            return redirect()->back()->withInput()->with('checkoutError', 'Please complete buyer name, mobile, and address.');
        }

        $db = db_connect();
        $items = [];
        $orderTotal = 0.0;
        $firstProduct = null;

        if ($directProductId > 0) {
            $product = $db->table('products')
                ->where('tenant_id', $tenantId)
                ->where('show_on_storefront', 1)
                ->where('id', $directProductId)
                ->get(1)
                ->getRowArray();

            if (! $product) {
                throw PageNotFoundException::forPageNotFound();
            }

            $items[] = [
                'product_id' => $directProductId,
                'name' => $product['name'],
                'unit' => $product['unit'],
                'quantity' => $directQuantity,
                'rate' => (float) $product['sale_rate'],
                'total' => $directQuantity * (float) $product['sale_rate'],
            ];
            $orderTotal = $items[0]['total'];
            $firstProduct = $product;
        } else {
            if (empty($cart)) {
                return redirect()->back()->with('checkoutError', 'Your cart is empty. Add items before checkout.');
            }

            foreach ($cart as $item) {
                $product = $db->table('products')
                    ->where('tenant_id', $tenantId)
                    ->where('show_on_storefront', 1)
                    ->where('id', (int) ($item['product_id'] ?? 0))
                    ->get(1)
                    ->getRowArray();

                if (! $product) {
                    continue;
                }

                $items[] = [
                    'product_id' => (int) $item['product_id'],
                    'name' => $product['name'],
                    'unit' => $product['unit'],
                    'quantity' => (float) ($item['quantity'] ?? 0),
                    'rate' => (float) $product['sale_rate'],
                    'total' => (float) ($item['quantity'] ?? 0) * (float) $product['sale_rate'],
                ];
                $orderTotal += $items[count($items) - 1]['total'];

                if ($firstProduct === null) {
                    $firstProduct = $product;
                }
            }

            if (empty($items)) {
                return redirect()->back()->with('checkoutError', 'Your cart items are unavailable.');
            }
        }

        $customerModel = new CustomerModel();
        $customer = $customerModel->where('tenant_id', $tenantId)
            ->where('mobile', $customerMobile)
            ->first();

        if ($customer) {
            $customerId = $customer['id'];
            if ($customerName !== $customer['name']) {
                $customerModel->update($customerId, ['name' => $customerName]);
            }
            $customerModel->updateBalance($customerId, $orderTotal, 0);
        } else {
            $customerModel->insert([
                'tenant_id' => $tenantId,
                'name' => $customerName,
                'mobile' => $customerMobile,
                'total_purchases' => $orderTotal,
                'total_paid' => 0,
                'balance' => $orderTotal,
            ]);
            $customerId = (int) $customerModel->getInsertID();
        }

        $transactionModel = new PosTransactionModel();
        $transactionModel->insert([
            'tenant_id' => $tenantId,
            'type' => 'sale',
            'product_id' => (int) ($items[0]['product_id'] ?? 0),
            'customer_id' => $customerId,
            'quantity' => array_reduce($items, static fn (float $carry, array $item): float => $carry + (float) ($item['quantity'] ?? 0), 0.0),
            'unit' => $firstProduct['unit'] ?? null,
            'rate' => (float) ($items[0]['rate'] ?? 0),
            'items' => json_encode($items),
            'total' => $orderTotal,
            'paid' => 0,
            'remaining' => $orderTotal,
            'payment_method' => $paymentMethod,
            'delivery_status' => 'pending',
            'storefront_order' => 1,
            'pre_booking' => 1,
            'remarks' => json_encode([
                'customer_phone' => $customerPhone,
                'customer_address' => $customerAddress,
                'payment_note' => $paymentMethod === 'bank' ? 'Bank transfer requested' : 'Cash on delivery requested',
            ]),
            'date' => date('Y-m-d H:i:s'),
        ]);

        $productModel = new ProductModel();
        foreach ($items as $item) {
            if (! empty($item['product_id'])) {
                $productModel->adjustStock((int) $item['product_id'], -(float) ($item['quantity'] ?? 0));
            }
        }

        $orderId = $transactionModel->getInsertID();
        $this->saveCart($tenantId, []);

        return view('shop/checkout_success', [
            'title' => 'Order confirmation · ' . ($tenant['name'] ?? 'Store'),
            'tenant' => $tenant,
            'prefs' => $prefs,
            'orderId' => $orderId,
            'paymentMethod' => $paymentMethod,
            'customerName' => $customerName,
            'customerMobile' => $customerMobile,
            'customerPhone' => $customerPhone,
            'customerAddress' => $customerAddress,
            'orderItems' => $items,
            'orderTotal' => $orderTotal,
            'storefrontOrder' => true,
        ]);
    }

    private function cartKey(int $tenantId): string
    {
        return 'shop_cart_' . $tenantId;
    }

    private function getCart(int $tenantId): array
    {
        return session()->get($this->cartKey($tenantId)) ?? [];
    }

    private function saveCart(int $tenantId, array $cart): void
    {
        session()->set($this->cartKey($tenantId), $cart);
    }

    private function findCartItemIndex(array $cart, int $productId): ?int
    {
        foreach ($cart as $index => $item) {
            if ((int) ($item['product_id'] ?? 0) === $productId) {
                return $index;
            }
        }

        return null;
    }

    private function cartSummary(array $cart): array
    {
        $total = 0.0;
        $count = 0;

        foreach ($cart as $item) {
            $count += 1;
            $total += (float) ($item['total'] ?? 0);
        }

        return ['count' => $count, 'total' => $total];
    }

    public function image(string $slug, string $filename): ResponseInterface
    {
        $tenant = $this->resolveTenant($slug);
        if ($tenant === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $tenantId = (int) $tenant['id'];
        $prefs    = service('tenantSettingsService')->storefrontForTenant($tenantId);
        if (empty($prefs['enabled'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $safeName = basename($filename);
        $path     = WRITEPATH . 'uploads/pos-products/' . $safeName;

        $db = db_connect();
        $ok = $db->table('products')
            ->where('tenant_id', $tenantId)
            ->where('show_on_storefront', 1)
            ->where('image', $safeName)
            ->countAllResults() > 0;

        if ($safeName === '' || ! $ok || ! is_file($path)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $mime = @mime_content_type($path) ?: 'application/octet-stream';

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Cache-Control', 'public, max-age=86400')
            ->setBody((string) file_get_contents($path));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveTenant(string $slug): ?array
    {
        $slug = strtolower(trim($slug));
        if ($slug === '') {
            return null;
        }

        return db_connect()->table('tenants')
            ->where('slug', $slug)
            ->where('is_active', 1)
            ->get(1)
            ->getRowArray() ?: null;
    }

    private function maybeIncrementViews(int $tenantId, int $productId): void
    {
        $session = session();
        $key     = 'shop_pv_' . $tenantId . '_' . $productId;
        if ($session->get($key)) {
            return;
        }
        $session->set($key, time());

        db_connect()->table('products')
            ->where('tenant_id', $tenantId)
            ->where('id', $productId)
            ->set('view_count', 'view_count + 1', false)
            ->update();
    }
}
