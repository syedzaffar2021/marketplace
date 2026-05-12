<?php

namespace App\Database\Seeds;

use App\Models\MenuCategoryModel;
use App\Models\MenuModel;
use App\Services\MenuService;
use CodeIgniter\Database\Seeder;

class TenantMenuSeeder extends Seeder
{
    public function run()
    {
        $categoryModel = model(MenuCategoryModel::class);
        $menuModel = model(MenuModel::class);

        $category = $categoryModel->where('menu_category', 'System Settings')->first();
        if (! $category) {
            $categoryModel->insert([
                'menu_category'   => 'System Settings',
                'permission_name' => 'settings.view',
                'position'        => 20,
            ]);
            $category = $categoryModel->find($categoryModel->getInsertID());
            echo "Created menu category System Settings\n";
        }

        $categoryId = (int) $category['id'];

        $settingsMenu = $menuModel
            ->where('title', 'Settings')
            ->groupStart()
                ->where('route', '#')
                ->orWhere('route', '')
                ->orWhere('route', null)
            ->groupEnd()
            ->first();

        if (! $settingsMenu) {
            $menuModel->insert([
                'parent_id'   => null,
                'category_id' => $categoryId,
                'title'       => 'Settings',
                'icon'        => 'fa fa-cog',
                'route'       => '#',
                'permission'  => 'settings.view',
                'position'    => 10,
                'is_active'   => 1,
            ]);
            $settingsMenu = $menuModel->find($menuModel->getInsertID());
            echo "Created Settings parent menu\n";
        }

        $settingsMenuId = (int) $settingsMenu['id'];

        $children = [
            [
                'title'      => 'Tenants',
                'icon'       => 'fas fa-building',
                'route'      => 'settings/tenants',
                'permission' => 'tenants.view',
                'position'   => 30,
            ],
            [
                'title'      => 'Add Tenant',
                'icon'       => 'fas fa-plus',
                'route'      => 'settings/tenants/create',
                'permission' => 'tenants.create',
                'position'   => 40,
            ],
        ];

        foreach ($children as $child) {
            $payload = array_merge($child, [
                'parent_id'   => $settingsMenuId,
                'category_id' => $categoryId,
                'is_active'   => 1,
            ]);

            $existing = $menuModel->where('route', $child['route'])->first();
            if ($existing) {
                $menuModel->update($existing['id'], $payload);
                echo "Updated {$child['title']} menu\n";
                continue;
            }

            $menuModel->insert($payload);
            echo "Created {$child['title']} menu\n";
        }

        try {
            (new MenuService())->clearSidebarCache();
            echo "Sidebar cache cleared\n";
        } catch (\Throwable $e) {
            echo "Could not clear sidebar cache: {$e->getMessage()}\n";
        }
    }
}
