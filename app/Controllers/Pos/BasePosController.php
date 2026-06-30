<?php

namespace App\Controllers\Pos;

use App\Controllers\BaseController;
use App\Models\BankAccountModel;
use App\Models\CompanyModel;
use App\Models\CustomerModel;
use App\Models\PettyCashModel;
use App\Models\PosTransactionModel;
use App\Models\ProductModel;
use App\Services\ActivityLogService;
use CodeIgniter\Database\BaseBuilder;

abstract class BasePosController extends BaseController
{
    protected ProductModel $productModel;
    protected CompanyModel $companyModel;
    protected CustomerModel $customerModel;
    protected PosTransactionModel $transactionModel;
    protected BankAccountModel $bankAccountModel;
    protected PettyCashModel $pettyCashModel;
    protected ActivityLogService $activityLogs;

    public function __construct()
    {
        $this->productModel = new ProductModel();
        $this->companyModel = new CompanyModel();
        $this->customerModel = new CustomerModel();
        $this->transactionModel = new PosTransactionModel();
        $this->bankAccountModel = new BankAccountModel();
        $this->pettyCashModel = new PettyCashModel();
        $this->activityLogs = service('activityLogService') ?? new ActivityLogService();
    }

    protected function posView(string $initialPanel = 'dashboard')
    {
        return view('pos/index', [
            'initialPanel' => $initialPanel,
            'posType' => (string) (setting('Site.posType') ?? 'construction'),
            'siteName' => service('settingsService')->get('Site.siteName', 'Construction POS'),
            'permissions' => $this->getUserPermissions(),
        ]);
    }

    protected function getUserPermissions(): array
    {
        $user = auth()->user();
        if (! $user) {
            return [];
        }

        // Get all defined permissions to check against
        $all = config(\Config\AuthGroups::class)->permissions;
        $perms = [];
        foreach (array_keys($all) as $p) {
            if ($user->can($p)) {
                $perms[] = $p;
            }
        }

        return $perms;
    }

    /**
     * Public endpoint to fetch current user permissions (for AJAX refresh).
     * Called periodically to detect permission changes.
     */
    public function refreshPermissions()
    {
        if (! auth()->loggedIn()) {
            return $this->response->setStatusCode(401)->setJSON([
                'success' => false,
                'message' => 'Not authenticated.',
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'permissions' => $this->getUserPermissions(),
        ]);
    }

    protected function checkPermission(string $permission): void
    {
        $user = auth()->user();
        if (! $user || ! $user->can($permission)) {
            if ($this->isApiRequest()) {
                $this->response->setStatusCode(403)->setJSON([
                    'success' => false,
                    'message' => 'You do not have permission to perform this action.',
                ])->send();
                exit;
            }

            session()->setFlashdata('accessDenied', 'You do not have permission to view that page.');
            header('Location: ' . site_url('dashboard'));
            exit;
        }
    }

    protected function logActivity(string $action, string $description): void
    {
        $this->activityLogs->log($action, $description);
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

    protected function shouldPaginateApi(): bool
    {
        return $this->request->getGet('paginate') === '1';
    }

    protected function getPaginationParams(): array
    {
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = max(1, min(10000, (int) ($this->request->getGet('perPage') ?? 10)));

        return [$page, $perPage];
    }

    protected function paginatedResponse(BaseBuilder $builder, string $defaultOrderBy = 'id', string $defaultDirection = 'DESC'): object
    {
        [$page, $perPage] = $this->getPaginationParams();
        $offset = ($page - 1) * $perPage;

        $orderBy = $this->normalizeSortByColumn($this->request->getGet('sortBy') ?: $defaultOrderBy);
        $direction = strtoupper((string) ($this->request->getGet('sortDir') ?: $defaultDirection)) === 'ASC' ? 'ASC' : 'DESC';

        $total = (clone $builder)->countAllResults();
        
        $builder->orderBy($orderBy, $direction);
        if ($orderBy === 'pos_transactions.date' || $orderBy === 'date') {
            $idField = ($orderBy === 'pos_transactions.date') ? 'pos_transactions.id' : 'id';
            $builder->orderBy($idField, $direction);
        }

        $rows = $builder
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

    protected function normalizeSortByColumn(string $sortBy): string
    {
        return $sortBy;
    }

    protected function tenantId(): ?int
    {
        return service('tenantContext')->id();
    }

    protected function tenantSql(string $alias): string
    {
        $tenantId = $this->tenantId();

        return $tenantId === null ? '1=0' : $alias . '.tenant_id = ' . (int) $tenantId;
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
            $discountVisible = array_key_exists('is_discount_visible', $rawItem)
                ? ! empty($rawItem['is_discount_visible'])
                : ! empty($product['is_discount_visible']);
            $taxVisible = array_key_exists('is_tax_visible', $rawItem)
                ? ! empty($rawItem['is_tax_visible'])
                : ! empty($product['is_tax_visible']);
            $discountPercent = (float) ($rawItem['discount'] ?? ($product['discount'] ?? 0));
            $taxPercent = (float) ($rawItem['tax'] ?? ($product['tax'] ?? 0));
            $lineTotal = (float) ($rawItem['total'] ?? ($quantity * $rate));

            if ($type === 'sale') {
                $subtotal = $quantity * $rate;
                $discountAmount = $discountVisible ? ($subtotal * ($discountPercent / 100)) : 0.0;
                $discountedSubtotal = $subtotal - $discountAmount;
                $taxAmount = $taxVisible ? ($discountedSubtotal * ($taxPercent / 100)) : 0.0;
                $lineTotal = max($discountedSubtotal + $taxAmount, 0.0);
            }

            $items[] = [
                'product_id' => $productId,
                'product_name' => (string) ($product['name'] ?? ''),
                'category' => (string) ($product['category'] ?? ''),
                'quantity' => $quantity,
                'unit' => $unit,
                'rate' => $rate,
                'discount' => $discountPercent,
                'is_discount_visible' => $discountVisible ? 1 : 0,
                'tax' => $taxPercent,
                'is_tax_visible' => $taxVisible ? 1 : 0,
                'total' => $lineTotal,
            ];
        }

        return $items;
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
}
