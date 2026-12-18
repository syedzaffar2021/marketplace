<?php

namespace App\Controllers;

use App\Models\PosTransactionModel;
use App\Services\CartService;
use App\Services\CheckoutService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Public-facing storefront controller for a tenant.
 *
 * Tenant resolution + storefront-enabled checks are handled by
 * the ShopTenantFilter middleware — every method here can trust
 * that $this->request->tenant, ->tenantId, ->shopPrefs are set.
 */
class Shop extends BaseController
{
    protected CartService     $cartService;
    protected CheckoutService $checkoutService;

    public function __construct()
    {
        $this->cartService     = new CartService();
        $this->checkoutService = new CheckoutService();
    }

    // ─── Helpers to access middleware-injected data ───

    private function tenant(): array
    {
        return $this->request->tenant;
    }

    private function tenantId(): int
    {
        return $this->request->tenantId;
    }

    private function prefs(): array
    {
        return $this->request->shopPrefs;
    }

    private function slug(): string
    {
        return (string) ($this->tenant()['slug'] ?? '');
    }

    // ================================================================
    //  Catalog listing
    // ================================================================

    public function index(string $slug): ResponseInterface|string
    {
        $tenantId = $this->tenantId();
        $db       = db_connect();

        $q        = trim((string) $this->request->getGet('q'));
        $category = trim((string) $this->request->getGet('category'));
        $filter   = trim((string) $this->request->getGet('filter'));
        $sort     = strtolower(trim((string) $this->request->getGet('sort')));
        $page     = max(1, (int) $this->request->getGet('page'));
        $perPage  = 24;

        // Price filter
        $priceMin = $this->request->getGet('price_min');
        $priceMax = $this->request->getGet('price_max');

        $builder = $db->table('products')
            ->where('tenant_id', $tenantId)
            ->where('show_on_storefront', 1);

        if ($q !== '') {
            $builder->groupStart()->like('name', $q)->orLike('category', $q)->groupEnd();
        }
        if ($category !== '') {
            $builder->where('category', $category);
        }
        if ($priceMin !== null && $priceMin !== '') {
            $priceMin = (int)$priceMin;
            $builder->where('sale_rate >=', $priceMin);
        }
        if ($priceMax !== null && $priceMax !== '') {
            $priceMax = (int)$priceMax;
            $builder->where('sale_rate <=', $priceMax);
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
        } elseif ($filter === 'new') {
            $builder->orderBy('created_at', 'DESC');
        }

        // Count total before pagination
        $totalProducts = $builder->countAllResults(false);
        $totalPages    = max(1, (int) ceil($totalProducts / $perPage));
        $page          = min($page, $totalPages);

        // Sorting
        if ($filter === 'views') {
            $builder->orderBy('view_count', 'DESC')->orderBy('name', 'ASC');
        } elseif ($sort === 'price_asc') {
            $builder->orderBy('sale_rate', 'ASC');
        } elseif ($sort === 'price_desc') {
            $builder->orderBy('sale_rate', 'DESC');
        } elseif ($sort === 'name_desc') {
            $builder->orderBy('name', 'DESC');
        } elseif ($filter !== 'new') {
            $builder->orderBy('name', 'ASC');
        }

        $products = $builder
            ->limit($perPage, ($page - 1) * $perPage)
            ->get()
            ->getResultArray();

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

        // Handle AJAX request for filter preview
        if ($this->request->isAJAX()) {
            return view('shop/_product_grid', [
                'products'      => $products,
                'cartByProduct' => $this->cartService->indexByProduct($tenantId),
                'slug'          => $slug,
                'tenantId'      => $tenantId,
            ]);
        }

        $data = [
            'title'         => ($this->tenant()['name'] ?? 'Store') . ' · Catalog',
            'metaDesc'      => 'Browse ' . ($this->tenant()['name'] ?? 'our') . ' catalog of construction materials and supplies. Fast delivery, competitive prices.',
            'tenant'        => $this->tenant(),
            'prefs'         => $this->prefs(),
            'products'      => $products,
            'categories'    => array_values(array_filter(array_column($categories, 'category'))),
            'q'             => $q,
            'category'      => $category,
            'filter'        => $filter,
            'sort'          => $sort,
            'priceMin'      => $priceMin,
            'priceMax'      => $priceMax,
            'page'          => $page,
            'totalPages'    => $totalPages,
            'totalProducts' => $totalProducts,
            'cartCount'     => $this->cartService->summary($tenantId)['count'],
            'cartByProduct' => $this->cartService->indexByProduct($tenantId),
        ];

        return view('shop/index', $data);
    }

    // ================================================================
    //  Product detail
    // ================================================================

    public function product(string $slug, int $id): ResponseInterface|string
    {
        $tenantId = $this->tenantId();
        $db       = db_connect();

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
            'title'           => ($row['name'] ?? 'Product') . ' · ' . ($this->tenant()['name'] ?? ''),
            'metaDesc'        => ($row['name'] ?? 'Product') . ' — ' . ($row['category'] ?? '') . '. Rs. ' . number_format((float) ($row['sale_rate'] ?? 0)) . ' per ' . ($row['unit'] ?? 'unit') . '.',
            'tenant'          => $this->tenant(),
            'prefs'           => $this->prefs(),
            'product'         => $row,
            'cartCount'       => $this->cartService->summary($tenantId)['count'],
            'initialQuantity' => $initialQuantity,
        ]);
    }

    // ================================================================
    //  Cart CRUD (AJAX-aware — returns JSON when X-Requested-With is set)
    // ================================================================

    public function cart(string $slug): ResponseInterface|string
    {
        $tenantId = $this->tenantId();
        $cart     = $this->cartService->get($tenantId);

        return view('shop/cart', [
            'title'       => ($this->tenant()['name'] ?? 'Store') . ' · Cart',
            'metaDesc'    => 'Your shopping cart at ' . ($this->tenant()['name'] ?? 'our store') . '.',
            'tenant'      => $this->tenant(),
            'prefs'       => $this->prefs(),
            'cart'        => $cart,
            'cartSummary' => $this->cartService->summarize($cart),
        ]);
    }

    public function addToCart(string $slug): ResponseInterface
    {
        $tenantId  = $this->tenantId();
        $post      = $this->request->getPost();
        $productId = (int) ($post['product_id'] ?? 0);
        $quantity  = max(1, (float) ($post['quantity'] ?? 1));

        if ($productId === 0) {
            return $this->cartResponse(false, 'Invalid product selected.');
        }

        $product = db_connect()->table('products')
            ->where('tenant_id', $tenantId)
            ->where('show_on_storefront', 1)
            ->where('id', $productId)
            ->get(1)
            ->getRowArray();

        if (! $product) {
            return $this->cartResponse(false, 'Product not available.');
        }

        $this->cartService->add($tenantId, $product, $quantity);

        $buyNow = (bool) ($post['buy_now'] ?? false);
        if ($buyNow) {
            return $this->cartResponse(true, 'Product added to cart.', site_url('shop/' . rawurlencode($slug) . '/cart'));
        }

        return $this->cartResponse(true, 'Product added to cart.');
    }

    public function updateCart(string $slug): ResponseInterface
    {
        $tenantId  = $this->tenantId();
        $post      = $this->request->getPost();
        $productId = (int) ($post['product_id'] ?? 0);
        $quantity  = max(0, (int) ($post['quantity'] ?? 0));

        if (! $this->cartService->update($tenantId, $productId, $quantity)) {
            return $this->cartResponse(false, 'Product not found in cart.');
        }

        return $this->cartResponse(true, 'Cart updated successfully.');
    }

    public function removeFromCart(string $slug): ResponseInterface
    {
        $tenantId  = $this->tenantId();
        $productId = (int) ($this->request->getPost('product_id') ?? 0);

        $this->cartService->remove($tenantId, $productId);

        return $this->cartResponse(true, 'Item removed from cart.');
    }

    public function clearCart(string $slug): ResponseInterface
    {
        $this->cartService->clear($this->tenantId());

        return $this->cartResponse(true, 'Cart cleared.');
    }

    // ================================================================
    //  Checkout
    // ================================================================

    public function checkout(string $slug): ResponseInterface|string
    {
        $tenantId = $this->tenantId();

        if (! $this->request->is('post')) {
            return redirect()->to(site_url('shop/' . rawurlencode($slug)));
        }

        $post = $this->request->getPost();

        // ── Validation ──
        $validation = service('validation');
        $validation->setRules([
            'customer_name'   => 'required|min_length[2]|max_length[100]',
            'customer_mobile' => 'required|min_length[10]|max_length[15]|regex_match[/^[0-9+\-\s]+$/]',
            'customer_address'=> 'required|min_length[5]|max_length[500]',
            'payment_method'  => 'required|in_list[cash,bank]',
        ]);

        if (! $validation->withRequest($this->request)->run()) {
            return redirect()->back()->withInput()->with('checkoutError', implode(' ', $validation->getErrors()));
        }

        $buyer = [
            'customer_name'    => trim((string) ($post['customer_name'] ?? '')),
            'customer_mobile'  => trim((string) ($post['customer_mobile'] ?? '')),
            'customer_phone'   => trim((string) ($post['customer_phone'] ?? '')),
            'customer_address' => trim((string) ($post['customer_address'] ?? '')),
            'payment_method'   => in_array($post['payment_method'] ?? 'cash', ['cash', 'bank'], true)
                ? $post['payment_method']
                : 'cash',
        ];

        $directProductId = (int) ($post['product_id'] ?? 0);
        $directQuantity  = max(1, (float) ($post['quantity'] ?? 1));
        $cart            = $this->cartService->get($tenantId);

        $result = $this->checkoutService->process(
            $tenantId,
            $buyer,
            $cart,
            $directProductId > 0 ? $directProductId : null,
            $directQuantity,
        );

        if (! $result['success']) {
            return redirect()->back()->withInput()->with('checkoutError', $result['error']);
        }

        // Clear cart after successful checkout
        $this->cartService->clear($tenantId);

        return view('shop/checkout_success', [
            'title'           => 'Order confirmation · ' . ($this->tenant()['name'] ?? 'Store'),
            'metaDesc'        => 'Your order has been placed successfully.',
            'tenant'          => $this->tenant(),
            'prefs'           => $this->prefs(),
            'orderId'         => $result['orderId'],
            'paymentMethod'   => $buyer['payment_method'],
            'customerName'    => $buyer['customer_name'],
            'customerMobile'  => $buyer['customer_mobile'],
            'customerPhone'   => $buyer['customer_phone'],
            'customerAddress' => $buyer['customer_address'],
            'orderItems'      => $result['items'],
            'orderTotal'      => $result['total'],
            'firstProduct'    => $result['product'],
            'storefrontOrder' => true,
        ]);
    }

    // ================================================================
    //  Order status tracking
    // ================================================================

    public function orderStatus(string $slug, int $orderId): ResponseInterface|string
    {
        $tenantId = $this->tenantId();

        $order = db_connect()->table('pos_transactions')
            ->where('tenant_id', $tenantId)
            ->where('id', $orderId)
            ->where('storefront_order', 1)
            ->get(1)
            ->getRowArray();

        if (! $order) {
            throw PageNotFoundException::forPageNotFound();
        }

        $items = json_decode((string) ($order['items'] ?? '[]'), true) ?: [];

        // Parse customer info from remarks JSON
        $remarks = json_decode((string) ($order['remarks'] ?? '{}'), true) ?: [];

        return view('shop/order_status', [
            'title'   => 'Order #' . $orderId . ' · ' . ($this->tenant()['name'] ?? 'Store'),
            'metaDesc'=> 'Track your order #' . $orderId . ' status.',
            'tenant'  => $this->tenant(),
            'prefs'   => $this->prefs(),
            'order'   => $order,
            'items'   => $items,
            'remarks' => $remarks,
        ]);
    }

    // ================================================================
    //  Product image proxy
    // ================================================================

    public function image(string $slug, string $filename): ResponseInterface
    {
        $tenantId = $this->tenantId();
        $safeName = basename($filename);
        $path     = WRITEPATH . 'uploads/pos-products/' . $safeName;

        $ok = db_connect()->table('products')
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

    // ================================================================
    //  Private helpers
    // ================================================================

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

    /**
     * Return a cart action response — JSON for AJAX, redirect for normal POST.
     */
    private function cartResponse(bool $success, string $message, ?string $redirectUrl = null): ResponseInterface
    {
        if ($this->request->isAJAX()) {
            $tenantId = $this->tenantId();
            $summary  = $this->cartService->summary($tenantId);

            return $this->response->setJSON([
                'success'   => $success,
                'message'   => $message,
                'cartCount' => $summary['count'],
                'cartTotal' => $summary['total'],
            ]);
        }

        $flashKey = $success ? 'cartSuccess' : 'cartError';

        if ($redirectUrl) {
            return redirect()->to($redirectUrl)->with($flashKey, $message);
        }

        return redirect()->back()->with($flashKey, $message);
    }
}