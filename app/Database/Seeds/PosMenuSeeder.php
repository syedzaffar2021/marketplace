<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use App\Models\MenuCategoryModel;
use App\Models\MenuModel;
use App\Services\MenuService;

class PosMenuSeeder extends Seeder
{
    public function run()
    {
        $categoryModel = model(MenuCategoryModel::class);
        $menuModel = model(MenuModel::class);

        // Ensure Main category exists.
        $mainCategory = $categoryModel->where('menu_category', 'Main')->first();
        if (! $mainCategory) {
            $categoryModel->insert([
                'menu_category'   => 'Main',
                'permission_name' => null,
                'position'        => 1,
            ]);
            $mainCategory = $categoryModel->find($categoryModel->getInsertID());
            echo "✅ Created menu category 'Main' (ID: {$mainCategory['id']})\n";
        } else {
            echo "⏭️  Found existing menu category 'Main' (ID: {$mainCategory['id']})\n";
        }

        // If an old POS category exists, update it to Main too (optional)
        $posCategory = $categoryModel->where('menu_category', 'POS')->first();
        if ($posCategory && $posCategory['id'] !== $mainCategory['id']) {
            $categoryModel->update($posCategory['id'], ['menu_category' => 'Main', 'permission_name' => null]);
            echo "✅ Converted POS category to Main (ID: {$posCategory['id']})\n";
        }

        $categoryId = $mainCategory['id'];

        // Disable old Dashboard menu under Main
        $dashboardMenu = $menuModel->where('route', 'dashboard')->where('category_id', $mainCategory['id'])->first();
        if ($dashboardMenu) {
            $menuModel->update($dashboardMenu['id'], ['is_active' => 0]);
            echo "✅ Disabled Main Dashboard menu (ID: {$dashboardMenu['id']})\n";
        }


        // Top-level POS parent menu.
        $rootRoute = 'pos';
        $root = $menuModel->where('route', $rootRoute)->where('parent_id', null)->first();

        if (! $root) {
            $menuModel->insert([
                'category_id' => $categoryId,
                'title'       => 'Construction POS',
                'icon'        => 'fas fa-cash-register',
                'route'       => $rootRoute,
                'permission'  => null,
                'position'    => 100,
                'is_active'   => 1,
            ]);
            $rootId = $menuModel->getInsertID();
            echo "✅ Created root POS menu (ID: {$rootId})\n";
        } else {
            $rootId = $root['id'];
            echo "⏭️  Found existing root POS menu (ID: {$rootId})\n";

            // Ensure root category and active state
            $menuModel->update($rootId, [
                'category_id' => $categoryId,
                'title'       => 'Construction POS',
                'icon'        => 'fas fa-cash-register',
                'permission'  => null,
                'is_active'   => 1,
            ]);
        }

        // Child menu definitions
        $children = [
            ['title' => 'POS Dashboard', 'route' => 'pos', 'icon' => 'fas fa-tachometer-alt', 'permission' => 'pos.dashboard.view', 'position' => 1],
            ['title' => 'Products', 'route' => 'pos/products', 'icon' => 'fas fa-boxes', 'permission' => 'pos.products.view', 'position' => 2],
            ['title' => 'Suppliers', 'route' => 'pos/companies', 'icon' => 'fas fa-truck', 'permission' => 'pos.suppliers.view', 'position' => 3],
            ['title' => 'Customers', 'route' => 'pos/customers', 'icon' => 'fas fa-users', 'permission' => 'pos.customers.view', 'position' => 4],
            ['title' => 'Bank Accounts', 'route' => 'pos/bank-accounts', 'icon' => 'fas fa-university', 'permission' => 'pos.bank-accounts.view', 'position' => 5],
            ['title' => 'Sale', 'route' => 'pos/sale', 'icon' => 'fas fa-shopping-cart', 'permission' => 'pos.sale.create', 'position' => 6],
            ['title' => 'Purchase', 'route' => 'pos/purchase', 'icon' => 'fas fa-shopping-bag', 'permission' => 'pos.purchase.create', 'position' => 7],
            ['title' => 'Transactions', 'route' => 'pos/transactions', 'icon' => 'fas fa-receipt', 'permission' => 'pos.transactions.view', 'position' => 8],
            ['title' => 'Pending Payments', 'route' => 'pos/pending-payments', 'icon' => 'fas fa-clock', 'permission' => 'pos.sale.view', 'position' => 9],
            ['title' => 'Pending Purchases', 'route' => 'pos/pending-purchases', 'icon' => 'fas fa-file-invoice-dollar', 'permission' => 'pos.purchase.view', 'position' => 10],
            ['title' => 'Petty Cash', 'route' => 'petty-cash', 'icon' => 'fas fa-wallet', 'permission' => 'petty-cash.view', 'position' => 11],
            ['title' => 'Reports', 'route' => 'pos/report/today', 'icon' => 'fas fa-chart-line', 'permission' => 'pos.reports.view', 'position' => 12],
            ['title' => 'Activity Log', 'route' => 'activity-log', 'icon' => 'fas fa-history', 'permission' => 'activity-log.view', 'position' => 13],
        ];

        foreach ($children as $child) {
            $existingChild = $menuModel
                ->where('parent_id', $rootId)
                ->where('route', $child['route'])
                ->first();

            if ($existingChild) {
                $menuModel->update($existingChild['id'], array_merge($child, [
                    'parent_id'   => $rootId,
                    'category_id' => $categoryId,
                    'is_active'   => 1,
                ]));
                echo "⏭️  Updated existing child menu '{$child['title']}' (ID: {$existingChild['id']})\n";
                continue;
            }

            $menuModel->insert(array_merge($child, [
                'parent_id'   => $rootId,
                'category_id' => $categoryId,
                'is_active'   => 1,
            ]));
            echo "✅ Created child menu '{$child['title']}'\n";
        }

        // Clear sidebar cache
        try {
            (new MenuService())->clearSidebarCache();
            echo "✅ Sidebar cache cleared\n";
        } catch (\Throwable $e) {
            echo "⚠️  Could not clear sidebar cache: {$e->getMessage()}\n";
        }
    }
}
