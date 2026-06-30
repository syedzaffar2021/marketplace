<?php

namespace App\Filters;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Before-filter that resolves the tenant slug from the first URI segment
 * after "shop/", validates the tenant exists and has storefront enabled,
 * then stores both on the request so Shop controller methods skip boilerplate.
 */
class ShopTenantFilter implements FilterInterface
{
    /**
     * @param list<string>|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $segments = $request->getUri()->getSegments();
        // Expected: shop / {slug} / ...
        $slug = strtolower(trim($segments[1] ?? ''));

        if ($slug === '') {
            throw PageNotFoundException::forPageNotFound();
        }

        $tenant = db_connect()->table('tenants')
            ->where('slug', $slug)
            ->where('is_active', 1)
            ->get(1)
            ->getRowArray() ?: null;

        if ($tenant === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $tenantId = (int) $tenant['id'];
        $prefs = service('tenantSettingsService')->storefrontForTenant($tenantId);

        if (empty($prefs['enabled'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        // Stash on the request so controller methods can use them directly
        $request->tenant   = $tenant;
        $request->tenantId = $tenantId;
        $request->shopPrefs = $prefs;

        return null;
    }

    /**
     * @param list<string>|null $arguments
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Nothing to do after
    }
}
