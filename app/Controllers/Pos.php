<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\ProductModel;
use App\Models\CompanyModel;
use App\Models\CustomerModel;
use App\Models\PosTransactionModel;
use App\Services\ActivityLogService;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Exceptions\PageNotFoundException;

class Pos extends BaseController
{
    protected $productModel;
    protected $companyModel;
    protected $customerModel;
    protected $transactionModel;
    protected ActivityLogService $activityLogs;

    public function __construct()
    {
        $this->productModel = new ProductModel();
        $this->companyModel = new CompanyModel();
        $this->customerModel = new CustomerModel();
        $this->transactionModel = new PosTransactionModel();
        $this->activityLogs = service('activityLogService') ?? new ActivityLogService();
    }

    protected function logActivity(string $action, string $description): void
    {
        $this->activityLogs->log($action, $description);
    }

    protected function shouldPaginateApi(): bool
    {
        return $this->request->getGet('paginate') === '1';
    }

    protected function getPaginationParams(): array
    {
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = max(1, min(100, (int) ($this->request->getGet('perPage') ?? 10)));

        return [$page, $perPage];
    }

    protected function paginatedResponse(BaseBuilder $builder, string $defaultOrderBy = 'id', string $defaultDirection = 'DESC'): object
    {
        [$page, $perPage] = $this->getPaginationParams();
        $offset = ($page - 1) * $perPage;
        
        $orderBy = $this->request->getGet('sortBy') ?: $defaultOrderBy;
        // Direction must be ASC or DESC
        $direction = strtoupper((string) ($this->request->getGet('sortDir') ?: $defaultDirection)) === 'ASC' ? 'ASC' : 'DESC';

        $total = (clone $builder)->countAllResults();
        $rows = $builder
            ->orderBy($orderBy, $direction)
            ->get($perPage, $offset)
            ->getResultArray();

        return $this->response->setJSON([
            'data' => $rows,
            'pagination' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $total,
                'totalPages' => (int) ceil($total / $perPage),
                'sortBy' => $orderBy,
                'sortDir' => $direction,
            ],
        ]);
    }

    protected function tenantId(): ?int
    {
        return service('tenantContext')->id();
    }

    protected function tenantSql(string $alias): string
    {
        $tenantId = $this->tenantId();

        return $tenantId === null ? '1=1' : $alias . '.tenant_id = ' . (int) $tenantId;
    }

    protected function describeTransactionParty(?int $customerId, ?int $companyId): string
    {
        if (! empty($customerId)) {
            $customer = $this->customerModel->find($customerId);

            return sprintf(' for customer "%s"', (string) ($customer['name'] ?? ('Customer #' . $customerId)));
        }

        if (! empty($companyId)) {
            $company = $this->companyModel->find($companyId);

            return sprintf(' for supplier "%s"', (string) ($company['name'] ?? ('Supplier #' . $companyId)));
        }

        return '';
    }

        public function dashboardSummary()
    {
        $lowStock = $this->productModel->builder()->where('stock <=', 20)->orderBy('stock', 'ASC')->get(5)->getResultArray();

        $transactions = $this->transactionModel
            ->where('date >=', date('Y-m-d H:i:s', strtotime('-30 days')))
            ->whereIn('type', ['sale', 'purchase'])
            ->findAll();
        
        $topSales = [];
        $topPurchases = [];
        
        foreach ($transactions as $tx) {
            $items = [];
            if (!empty($tx['items'])) {
                $items = json_decode($tx['items'], true);
            } elseif (!empty($tx['product_id'])) {
                $items = [['product_id' => $tx['product_id'], 'quantity' => $tx['quantity'], 'total' => $tx['total'], 'product_name' => '']];
            }
            if (!is_array($items)) continue;

            foreach ($items as $item) {
                $pId = $item['product_id'] ?? 0;
                if (!$pId) continue;
                
                if ($tx['type'] === 'sale') {
                    if (!isset($topSales[$pId])) {
                        $product = $this->productModel->find($pId);
                        $topSales[$pId] = ['product_id' => $pId, 'product_name' => $item['product_name'] ?? ($product['name'] ?? 'Unknown'), 'quantity' => 0, 'total' => 0];
                    }
                    $topSales[$pId]['quantity'] += (float) ($item['quantity'] ?? 0);
                    $topSales[$pId]['total'] += (float) ($item['total'] ?? 0);
                } else {
                    if (!isset($topPurchases[$pId])) {
                        $product = $this->productModel->find($pId);
                        $topPurchases[$pId] = ['product_id' => $pId, 'product_name' => $item['product_name'] ?? ($product['name'] ?? 'Unknown'), 'quantity' => 0, 'total' => 0];
                    }
                    $topPurchases[$pId]['quantity'] += (float) ($item['quantity'] ?? 0);
                    $topPurchases[$pId]['total'] += (float) ($item['total'] ?? 0);
                }
            }
        }

        usort($topSales, function($a, $b) { return $b['quantity'] <=> $a['quantity']; });
        usort($topPurchases, function($a, $b) { return $b['quantity'] <=> $a['quantity']; });

        return $this->response->setJSON([
            'low_stock' => $lowStock,
            'top_sales' => array_slice($topSales, 0, 5),
            'top_purchases' => array_slice($topPurchases, 0, 5),
        ]);
    }

    public function index()
    {
        return view('pos/index', [
            'initialPanel' => 'dashboard',
            'posType' => (string) (setting('Site.posType') ?? 'construction'),
            'siteName' => service('settingsService')->get('Site.siteName', 'Construction POS'),
        ]);
    }

    protected function isApiRequest(): bool
    {
        $accept = strtolower((string) $this->request->getHeaderLine('Accept'));
        $isJsonAccept = str_contains($accept, 'application/json');
        $forceApi = $this->request->getGet('api') === '1' || $this->request->getGet('format') === 'json';

        return $this->request->isAJAX() || $isJsonAccept || $forceApi;
    }

    protected function getJsonOrPost(): array
    {
        $contentType = strtolower((string) $this->request->getHeaderLine('Content-Type'));

        if (str_contains($contentType, 'application/json')) {
            $data = (array) $this->request->getJSON(true);
        } else {
            $data = $this->request->getPost();
        }

        if (empty($data)) {
            $data = $this->request->getPost();
        }

        return is_array($data) ? $data : [];
    }

    protected function normalizeTransactionItems(array $post, ?string $type): array
    {
        $rawItems = $post['items'] ?? [];
        if (! is_array($rawItems) || empty($rawItems)) {
            if (empty($post['product_id'])) {
                return [];
            }

            $rawItems = [[
                'product_id' => $post['product_id'] ?? null,
                'quantity' => $post['quantity'] ?? 0,
                'unit' => $post['unit'] ?? null,
                'rate' => $post['rate'] ?? 0,
                'total' => $post['total'] ?? 0,
            ]];
        }

        $items = [];
        foreach ($rawItems as $rawItem) {
            if (! is_array($rawItem) || empty($rawItem['product_id'])) {
                continue;
            }

            $productId = (int) $rawItem['product_id'];
            $product = $this->productModel->find($productId);
            if (! $product) {
                continue;
            }

            $quantity = (float) ($rawItem['quantity'] ?? 0);
            $rate = (float) ($rawItem['rate'] ?? 0);
            if ($quantity <= 0) {
                continue;
            }

            if ($rate <= 0) {
                $rate = $type === 'advance_purchase'
                    ? (float) ($product['cost_rate'] ?? 0)
                    : (float) ($product['sale_rate'] ?? 0);
            }

            $unit = trim((string) ($rawItem['unit'] ?? $product['unit'] ?? ''));
            $lineTotal = (float) ($rawItem['total'] ?? ($quantity * $rate));

            $items[] = [
                'product_id' => $productId,
                'product_name' => (string) ($product['name'] ?? ''),
                'category' => (string) ($product['category'] ?? ''),
                'quantity' => $quantity,
                'unit' => $unit,
                'rate' => $rate,
                'total' => $lineTotal,
            ];
        }

        return $items;
    }

    protected function uploadProductImage(?array $currentProduct = null): ?string
    {
        $file = $this->request->getFile('image_file');

        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            $existingImage = $this->request->getPost('existing_image');
            return $existingImage !== null ? trim((string) $existingImage) : ($currentProduct['image'] ?? null);
        }

        $mimeType = (string) $file->getMimeType();
        if (! str_starts_with($mimeType, 'image/')) {
            throw new \RuntimeException('Only image files are allowed for product images.');
        }

        $uploadPath = WRITEPATH . 'uploads/pos-products';
        if (! is_dir($uploadPath)) {
            mkdir($uploadPath, 0775, true);
        }

        $newName = $file->getRandomName();
        $file->move($uploadPath, $newName);

        return $newName;
    }

    public function products()
    {
        if ($this->request->getMethod() === 'GET' && ! $this->isApiRequest()) {
            return view('pos/index', [
                'initialPanel' => 'products',
                'posType' => (string) (setting('Site.posType') ?? 'construction'),
                'siteName' => service('settingsService')->get('Site.siteName', 'Construction POS'),
            ]);
        }

        if ($this->request->getMethod() === 'POST') {
            $post = $this->getJsonOrPost();
            $currentProduct = ! empty($post['id']) ? $this->productModel->find($post['id']) : null;

            $imagePath = $this->uploadProductImage($currentProduct);

            $data = [
                'barcode' => $post['barcode'] ?? null,
                'name' => $post['name'] ?? null,
                'category' => $post['category'] ?? null,
                'unit' => $post['unit'] ?? null,
                'stock' => isset($post['stock']) ? $post['stock'] : 0,
                'cost_rate' => isset($post['cost_rate']) ? $post['cost_rate'] : 0,
                'sale_rate' => isset($post['sale_rate']) ? $post['sale_rate'] : 0,
                'image' => $imagePath,
            ];

            if (!empty($post['id'])) {
                $this->productModel->update($post['id'], $data);
                $this->logActivity('product_updated', sprintf('Product "%s" was updated', (string) ($data['name'] ?? ('Product #' . $post['id']))));
            } else {
                $this->productModel->insert($data);
                $this->logActivity('product_created', sprintf('Product "%s" was created', (string) ($data['name'] ?? 'Unknown')));
            }

            return $this->response->setJSON(['success' => true]);
        }

        if ($this->shouldPaginateApi()) {
            $builder = $this->productModel->builder();
            $search = trim((string) $this->request->getGet('search'));
            if ($search !== '') {
                $builder->groupStart()
                    ->like('name', $search)
                    ->orLike('category', $search)
                    ->orLike('barcode', $search)
                ->groupEnd();
            }
            return $this->paginatedResponse($builder, 'id');
        }

        return $this->response->setJSON($this->productModel->orderBy('id', 'DESC')->findAll());
    }

    public function productDelete($id)
    {
        $product = $this->productModel->find($id);
        $this->productModel->delete($id);
        $this->logActivity('product_deleted', sprintf('Product "%s" was deleted', (string) ($product['name'] ?? ('Product #' . $id))));
        return $this->response->setJSON(['success' => true]);
    }

    public function productImage($filename)
    {
        $safeName = basename((string) $filename);
        $path = WRITEPATH . 'uploads/pos-products/' . $safeName;

        if ($safeName === '' || ! is_file($path) || ! $this->productModel->where('image', $safeName)->first()) {
            throw PageNotFoundException::forPageNotFound();
        }

        $mime = mime_content_type($path) ?: 'application/octet-stream';

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Cache-Control', 'public, max-age=86400')
            ->setBody((string) file_get_contents($path));
    }

    public function companies()
    {
        if ($this->request->getMethod() === 'GET' && ! $this->isApiRequest()) {
            return view('pos/index', [
                'initialPanel' => 'companies',
                'posType' => (string) (setting('Site.posType') ?? 'construction'),
                'siteName' => service('settingsService')->get('Site.siteName', 'Construction POS'),
            ]);
        }

        if ($this->request->getMethod() === 'POST') {
            $post = $this->getJsonOrPost();
            $data = [
                'name' => $post['name'] ?? null,
                'contact' => $post['contact'] ?? null,
                'address' => $post['address'] ?? null,
            ];
            if (!empty($post['id'])) {
                $this->companyModel->update($post['id'], $data);
                $this->logActivity('supplier_updated', sprintf('Supplier "%s" was updated', (string) ($data['name'] ?? ('Supplier #' . $post['id']))));
                return $this->response->setJSON(['success' => true]);
            } else {
                $id = $this->companyModel->insert($data);
                $this->logActivity('supplier_created', sprintf('Supplier "%s" was created', (string) ($data['name'] ?? 'Unknown')));
                return $this->response->setJSON(['success' => true, 'id' => $id]);
            }
        }
        $purchaseSubquery = "(SELECT COALESCE(SUM(total), 0) FROM pos_transactions WHERE pos_transactions.company_id = companies.id AND {$this->tenantSql('pos_transactions')} AND pos_transactions.type IN ('purchase', 'advance_purchase'))";
        $paidSubquery = "(SELECT COALESCE(SUM(paid), 0) FROM pos_transactions WHERE pos_transactions.company_id = companies.id AND {$this->tenantSql('pos_transactions')} AND pos_transactions.type IN ('purchase', 'advance_purchase', 'advance_payment'))";
        $select = "companies.*, ($purchaseSubquery) as total_purchases, ($paidSubquery) as total_paid, (($purchaseSubquery) - ($paidSubquery)) as balance";

        if ($this->shouldPaginateApi()) {
            $builder = $this->companyModel->builder();
            $builder->select($select, false);
            $search = trim((string) $this->request->getGet('search'));
            if ($search !== '') {
                $builder->groupStart()
                    ->like('name', $search)
                    ->orLike('contact', $search)
                ->groupEnd();
            }
            return $this->paginatedResponse($builder, 'id');
        }

        return $this->response->setJSON($this->companyModel->select($select, false)->orderBy('id', 'DESC')->findAll());
    }

    public function companyDelete($id)
    {
        $company = $this->companyModel->find($id);
        $this->companyModel->delete($id);
        $this->logActivity('supplier_deleted', sprintf('Supplier "%s" was deleted', (string) ($company['name'] ?? ('Supplier #' . $id))));
        return $this->response->setJSON(['success' => true]);
    }

    public function customers()
    {
        if ($this->request->getMethod() === 'GET' && ! $this->isApiRequest()) {
            return view('pos/index', [
                'initialPanel' => 'customers',
                'posType' => (string) (setting('Site.posType') ?? 'construction'),
                'siteName' => service('settingsService')->get('Site.siteName', 'Construction POS'),
            ]);
        }

        if ($this->request->getMethod() === 'POST') {
            $post = $this->getJsonOrPost();
            $data = [
                'name' => $post['name'] ?? null,
                'mobile' => $post['mobile'] ?? null,
            ];
            if (!empty($post['id'])) {
                $this->customerModel->update($post['id'], $data);
                $this->logActivity('customer_updated', sprintf('Customer "%s" was updated', (string) ($data['name'] ?? ('Customer #' . $post['id']))));
                return $this->response->setJSON(['success' => true]);
            } else {
                $id = $this->customerModel->insert($data);
                $this->logActivity('customer_created', sprintf('Customer "%s" was created', (string) ($data['name'] ?? 'Unknown')));
                return $this->response->setJSON(['success' => true, 'id' => $id]);
            }
        }
        $purchaseSubquery = "(SELECT COALESCE(SUM(total), 0) FROM pos_transactions WHERE pos_transactions.customer_id = customers.id AND {$this->tenantSql('pos_transactions')} AND pos_transactions.type = 'sale')";
        $paidSubquery = "(SELECT COALESCE(SUM(paid), 0) FROM pos_transactions WHERE pos_transactions.customer_id = customers.id AND {$this->tenantSql('pos_transactions')} AND pos_transactions.type IN ('sale', 'payment_received'))";
        $select = "customers.*, ($purchaseSubquery) as total_purchases, ($paidSubquery) as total_paid, (($purchaseSubquery) - ($paidSubquery)) as balance";

        if ($this->shouldPaginateApi()) {
            $builder = $this->customerModel->builder();
            $builder->select($select, false);
            $search = trim((string) $this->request->getGet('search'));
            if ($search !== '') {
                $builder->groupStart()
                    ->like('name', $search)
                    ->orLike('mobile', $search)
                ->groupEnd();
            }
            return $this->paginatedResponse($builder, 'id');
        }

        return $this->response->setJSON($this->customerModel->select($select, false)->orderBy('id', 'DESC')->findAll());
    }

    public function customerDelete($id)
    {
        $customer = $this->customerModel->find($id);
        $this->customerModel->delete($id);
        $this->logActivity('customer_deleted', sprintf('Customer "%s" was deleted', (string) ($customer['name'] ?? ('Customer #' . $id))));
        return $this->response->setJSON(['success' => true]);
    }

    public function transactions()
    {
        if ($this->request->getMethod() === 'GET' && ! $this->isApiRequest()) {
            return view('pos/index', [
                'initialPanel' => 'transactions',
                'posType' => (string) (setting('Site.posType') ?? 'construction'),
                'siteName' => service('settingsService')->get('Site.siteName', 'Construction POS'),
            ]);
        }

        if ($this->request->getMethod() === 'POST') {
            $post = $this->getJsonOrPost();
            $type = $post['type'] ?? null;

            if ($type === 'payment_received' && !empty($post['transaction_id'])) {
                $transaction = $this->transactionModel->find($post['transaction_id']);
                if ($transaction && !empty($transaction['customer_id'])) {
                    $customerId = $transaction['customer_id'];
                    $paymentAmount = (float) ($post['paid'] ?? 0);

                    $data = [
                        'type' => $type,
                        'prev_transaction_id' => $transaction['id'] ?? null,
                        'product_id' => $transaction['product_id'] ?? null,
                        'company_id' => $transaction['company_id'] ?? null,
                        'customer_id' => $customerId,
                        'quantity' => $transaction['quantity'] ?? null,
                        'unit' => $transaction['unit'] ?? null,
                        'rate' => (float)($transaction['rate'] ?? 0),
                        'items' => $transaction['items'] ?? null,
                        'total' => $transaction['total'] ?? null,
                        'paid' => $paymentAmount,
                        'remaining' => 0, // No longer used as source of truth
                        'remarks' => $post['remarks'] ?? null,
                        'delivery_date' => $post['delivery_date'] ?? null,
                        'date' => date('Y-m-d H:i:s'),
                    ];

                    $this->transactionModel->insert($data);
                    $customer = $this->customerModel->find($customerId);
                    $this->logActivity(
                        'payment_received',
                        sprintf('Payment received for customer "%s"', (string) ($customer['name'] ?? ('Customer #' . $customerId)))
                    );

                    return $this->response->setJSON(['success' => true, 'message' => 'Payment received successfully.']);
                }
            }

            if ($type === 'advance_payment' && !empty($post['transaction_id'])) {
                $transaction = $this->transactionModel->find($post['transaction_id']);
                if ($transaction && !empty($transaction['company_id'])) {
                    $paymentAmount = (float) ($post['paid'] ?? 0);

                    $data = [
                        'type' => $type,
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
                        'remaining' => 0, // No longer used as source of truth
                        'remarks' => $post['remarks'] ?? null,
                        'delivery_date' => $post['delivery_date'] ?? null,
                        'date' => date('Y-m-d H:i:s'),
                    ];

                    $this->transactionModel->insert($data);
                    $company = $this->companyModel->find($transaction['company_id']);
                    $this->logActivity(
                        'advance_payment',
                        sprintf('Advance payment was recorded for supplier "%s"', (string) ($company['name'] ?? ('Supplier #' . $transaction['company_id'])))
                    );

                    return $this->response->setJSON(['success' => true]);
                }
            }

            $items = $this->normalizeTransactionItems($post, $type);
            $qty = 0.0;
            foreach ($items as $item) {
                $qty += (float) ($item['quantity'] ?? 0);
            }

            $total = ! empty($items)
                ? array_reduce($items, static fn (float $carry, array $item): float => $carry + (float) ($item['total'] ?? 0), 0.0)
                : (float)($post['total'] ?? 0);
            $paid = (float)($post['paid'] ?? 0);
            $remaining = ($total - $paid);
            $firstItem = $items[0] ?? null;

            // Handle customer creation for sales
            $customerId = $post['customer_id'] ?? null;
            $customerWasCreated = false;
            if ($type === 'sale' && empty($customerId) && !empty($post['customer_name']) && !empty($post['customer_mobile'])) {
                $existingCustomer = $this->customerModel->where('mobile', $post['customer_mobile'])->first();
                if ($existingCustomer) {
                    $customerId = $existingCustomer['id'];
                } else {
                    $this->customerModel->insert([
                        'name' => $post['customer_name'],
                        'mobile' => $post['customer_mobile'],
                        'total_purchases' => $total,
                        'total_paid' => $paid,
                        'balance' => $remaining,
                    ]);
                    $customerId = $this->customerModel->getInsertID();
                    $customerWasCreated = true;
                    $this->logActivity(
                        'customer_created',
                        sprintf('Customer "%s" was created during sale', (string) $post['customer_name'])
                    );
                }
            }

            $data = [
                'type' => $type,
                'product_id' => $firstItem['product_id'] ?? ($post['product_id'] ?? null),
                'company_id' => $post['company_id'] ?? null,
                'customer_id' => $customerId,
                'quantity' => $qty,
                'unit' => $firstItem['unit'] ?? ($post['unit'] ?? null),
                'rate' => (float)($firstItem['rate'] ?? ($post['rate'] ?? 0)),
                'items' => ! empty($items) ? json_encode($items) : null,
                'total' => $total,
                'paid' => $paid,
                'remaining' => $remaining,
                'pre_booking' => !empty($post['pre_booking']) ? 1 : 0,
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
                if ($type === 'sale' && !empty($item['product_id'])) {
                    $this->productModel->adjustStock((int)$item['product_id'], -(float) $item['quantity']);
                }
                if ($type === 'purchase' && !empty($item['product_id'])) {
                    $this->productModel->adjustStock((int)$item['product_id'], (float) $item['quantity']);
                }
                if ($type === 'advance_purchase' && !empty($item['product_id'])) {
                    $this->productModel->adjustStock((int)$item['product_id'], (float) $item['quantity']);
                }
            }

            if ($type === 'sale' && !empty($customerId) && ! $customerWasCreated) {
                // Balance is now calculated dynamically, no need to update customer record
            }

            return $this->response->setJSON(['success' => true]);
        }

        $subquery = "(SELECT COALESCE(SUM(p2.paid), 0) FROM pos_transactions p2 WHERE p2.prev_transaction_id = pos_transactions.id AND {$this->tenantSql('p2')})";
        $select = "pos_transactions.*, customers.name as customer_name, customers.mobile as customer_mobile, companies.name as company_name, companies.contact as company_contact, (pos_transactions.total - (pos_transactions.paid + $subquery)) as remaining";


        $subquery = "(SELECT COALESCE(SUM(p2.paid), 0) 
              FROM pos_transactions p2 
              WHERE p2.prev_transaction_id = parent.id AND {$this->tenantSql('p2')})";

        $select = "pos_transactions.*, 
                customers.name as customer_name, 
                customers.mobile as customer_mobile, 
                companies.name as company_name, 
                companies.contact as company_contact, 
                (parent.total - (parent.paid + $subquery)) as remaining";
        if ($this->shouldPaginateApi()) {
            $builder = $this->transactionModel->builder();
            $builder->select($select, false);
            $builder->join('pos_transactions as parent', 'parent.id = COALESCE(pos_transactions.prev_transaction_id, pos_transactions.id) AND ' . $this->tenantSql('parent'), 'left');
            $builder->join('customers', 'customers.id = pos_transactions.customer_id AND ' . $this->tenantSql('customers'), 'left');
            $builder->join('companies', 'companies.id = pos_transactions.company_id AND ' . $this->tenantSql('companies'), 'left');

            $type = trim((string) $this->request->getGet('type'));
            $customerId = $this->request->getGet('customer_id');
            $companyId = $this->request->getGet('company_id');
            $remainingOnly = $this->request->getGet('remaining_only') === '1';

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
                // Use WHERE with a correlated subquery instead of HAVING.
                // HAVING does not work with countAllResults() because CI4 runs
                // SELECT COUNT(*) which strips the SELECT aliases and loses column context.
                // A WHERE subquery survives countAllResults() correctly.
                $builder->where("(pos_transactions.total - (pos_transactions.paid + $subquery)) >", 0, false);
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

            return $this->paginatedResponse($builder, 'date');
        }
        return $this->response->setJSON(
            $this->transactionModel
                ->select($select, false)
                ->join('pos_transactions as parent', 'parent.id = COALESCE(pos_transactions.prev_transaction_id, pos_transactions.id) AND ' . $this->tenantSql('parent'), 'left')
                ->join('customers', 'customers.id = pos_transactions.customer_id AND ' . $this->tenantSql('customers'), 'left')
                ->join('companies', 'companies.id = pos_transactions.company_id AND ' . $this->tenantSql('companies'), 'left')
                ->where('date >=', date('Y-m-d H:i:s', strtotime('-120 days')))
                ->orderBy('date', 'DESC')
                ->findAll()
        );
    }

    public function transactionDelete($id)
    {
        $transaction = $this->transactionModel->find($id);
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

    public function pendingPayments()
    {
        return view('pos/index', [
            'initialPanel' => 'pending-payments',
            'posType' => (string) (setting('Site.posType') ?? 'construction'),
            'siteName' => service('settingsService')->get('Site.siteName', 'Construction POS'),
        ]);
    }

    public function pendingPurchases()
    {
        return view('pos/index', [
            'initialPanel' => 'pending-purchases',
            'posType' => (string) (setting('Site.posType') ?? 'construction'),
            'siteName' => service('settingsService')->get('Site.siteName', 'Construction POS'),
        ]);
    }

    public function sale()
    {
        return view('pos/index', [
            'initialPanel' => 'sale',
            'posType' => (string) (setting('Site.posType') ?? 'construction'),
            'siteName' => service('settingsService')->get('Site.siteName', 'Construction POS'),
        ]);
    }

    public function purchase()
    {
        return view('pos/index', [
            'initialPanel' => 'purchase',
            'posType' => (string) (setting('Site.posType') ?? 'construction'),
            'siteName' => service('settingsService')->get('Site.siteName', 'Construction POS'),
        ]);
    }

    public function report($period = 'week')
    {
        if ($this->request->getMethod() === 'GET' && ! $this->isApiRequest()) {
            $this->logActivity('report_viewed', sprintf('Report "%s" was viewed', (string) $period));
            return view('pos/index', [
                'initialPanel' => 'report',
                'posType' => (string) (setting('Site.posType') ?? 'construction'),
                'siteName' => service('settingsService')->get('Site.siteName', 'Construction POS'),
            ]);
        }

        $customerId = $this->request->getGet('customer_id');
        $companyId  = $this->request->getGet('company_id');

        $db = \Config\Database::connect();

        $saleBuilder     = $db->table('pos_transactions')->where('type', 'sale');
        $purchaseBuilder = $db->table('pos_transactions')->whereIn('type', ['purchase', 'advance_purchase']);
        $paymentBuilder  = $db->table('pos_transactions')->where('type', 'payment_received');
        $tenantId        = $this->tenantId();

        foreach ([$saleBuilder, $purchaseBuilder, $paymentBuilder] as $builder) {
            $this->transactionModel->applyPeriodFilter($builder, $period);
            if ($tenantId !== null) $builder->where('tenant_id', $tenantId);
            if ($customerId) $builder->where('customer_id', $customerId);
            if ($companyId)  $builder->where('company_id', $companyId);
        }

        $summary = [
            'sale'     => $saleBuilder->get()->getResultArray(),
            'purchase' => $purchaseBuilder->get()->getResultArray(),
            'payments' => $paymentBuilder->get()->getResultArray(),
        ];

        return $this->response->setJSON($summary);
    }

    /**
     * Seed sample ASMASHAH data for quick API testing
     * (public, no session filter)
     */
    public function seedAsmashahData()
    {
        $db = \Config\Database::connect();
        $tenantId = $this->tenantId();

        foreach (['pos_transactions', 'products', 'companies', 'customers'] as $table) {
            $builder = $db->table($table);
            if ($tenantId !== null && $db->fieldExists('tenant_id', $table)) {
                $builder->where('tenant_id', $tenantId);
            }
            $builder->delete();
        }

        // Sample products from asmashah:
        $products = [
            ['name' => '3 Sutar', 'category' => 'steel', 'unit' => 'kg', 'stock' => 5000, 'cost_rate' => 58000, 'sale_rate' => 62],
            ['name' => '4 Sutar', 'category' => 'steel', 'unit' => 'kg', 'stock' => 4500, 'cost_rate' => 60000, 'sale_rate' => 64],
            ['name' => 'Cherat Cement', 'category' => 'cement', 'unit' => 'bag', 'stock' => 300, 'cost_rate' => 350, 'sale_rate' => 380],
            ['name' => 'Lucky Cement', 'category' => 'cement', 'unit' => 'bag', 'stock' => 250, 'cost_rate' => 355, 'sale_rate' => 385],
            ['name' => 'Building Wire', 'category' => 'other', 'unit' => 'kg', 'stock' => 500, 'cost_rate' => 100, 'sale_rate' => 110],
        ];

        foreach ($products as $product) {
            $this->productModel->insert($product);
        }

        // sample companies:
        $companies = [
            ['name' => 'Mughal Steel', 'contact' => '0333-1234567', 'address' => 'Lahore'],
            ['name' => 'Agha Steel', 'contact' => '0333-7654321', 'address' => 'Karachi'],
        ];

        foreach ($companies as $company) {
            $this->companyModel->insert($company);
        }

        // sample customers:
        $customers = [
            ['name' => 'Haji Bashir', 'mobile' => '0300-1112223'],
            ['name' => 'Contractor Yusuf', 'mobile' => '0312-4445556'],
        ];

        foreach ($customers as $customer) {
            $this->customerModel->insert($customer);
        }

        // sample transactions:
        $transactions = [
            ['type' => 'sale', 'product_id' => 1, 'company_id' => null, 'customer_id' => 1, 'quantity' => 100, 'unit' => 'kg', 'rate' => 62, 'total' => 6200, 'paid' => 6200, 'remaining' => 0, 'remarks' => 'Steel sale', 'date' => date('Y-m-d H:i:s')],
            ['type' => 'purchase', 'product_id' => 3, 'company_id' => 1, 'customer_id' => null, 'quantity' => 50, 'unit' => 'bag', 'rate' => 350, 'total' => 17500, 'paid' => 17500, 'remaining' => 0, 'remarks' => 'Cement purchase', 'date' => date('Y-m-d H:i:s')],
        ];

        foreach ($transactions as $tx) {
            $this->transactionModel->insert($tx);
        }

        return $this->response->setJSON([
            'success' => true,
            'products' => $this->productModel->findAll(),
            'companies' => $this->companyModel->findAll(),
            'customers' => $this->customerModel->findAll(),
            'transactions' => $this->transactionModel->findAll(),
        ]);
    }
}
