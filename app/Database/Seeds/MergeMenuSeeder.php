<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use App\Models\MenuCategoryModel;
use App\Models\MenuModel;

class MergeMenuSeeder extends Seeder
{
    public function run()
    {
        $categoryModel = model(MenuCategoryModel::class);
        $menuModel = model(MenuModel::class);

        // Disable foreign key checks
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0;');

        // The desired data
        $data = [
            [
                "category" => [
                    "id" => "7",
                    "menu_category" => "Main",
                    "permission_name" => null,
                    "position" => "10",
                    "created_at" => null,
                    "updated_at" => null
                ],
                "menus" => [
                    [
                        "id" => "6",
                        "parent_id" => null,
                        "category_id" => "7",
                        "title" => "Dashboard",
                        "icon" => "fa fa-align-justify",
                        "route" => "dashboard",
                        "permission" => "",
                        "position" => "1",
                        "is_active" => "1",
                        "created_at" => "2025-11-11 15:59:26",
                        "updated_at" => "2025-11-13 05:04:12",
                        "children" => []
                    ],
                    [
                        "id" => "1",
                        "parent_id" => null,
                        "category_id" => "7",
                        "title" => "Users",
                        "icon" => "fa fa-users",
                        "route" => "#",
                        "permission" => "users.view",
                        "position" => "10",
                        "is_active" => "1",
                        "created_at" => "2025-11-11 00:18:45",
                        "updated_at" => "2025-11-12 23:39:20",
                        "children" => [
                            [
                                "id" => "11",
                                "parent_id" => "1",
                                "category_id" => "7",
                                "title" => "Auth Users",
                                "icon" => "fa fa-user",
                                "route" => "users",
                                "permission" => "users.view",
                                "position" => "5",
                                "is_active" => "1",
                                "created_at" => "2025-11-13 00:11:05",
                                "updated_at" => "2025-11-13 00:12:07",
                                "children" => []
                            ],
                            [
                                "id" => "3",
                                "parent_id" => "1",
                                "category_id" => "7",
                                "title" => "Auth Groups",
                                "icon" => "fa fa-shield",
                                "route" => "auth-groups",
                                "permission" => "admin.settings",
                                "position" => "10",
                                "is_active" => "1",
                                "created_at" => "2025-11-11 00:30:25",
                                "updated_at" => "2025-11-13 03:11:21",
                                "children" => []
                            ],
                            [
                                "id" => "2",
                                "parent_id" => "1",
                                "category_id" => "7",
                                "title" => "Auth Permissions",
                                "icon" => "fa fa-lock",
                                "route" => "auth-permissions",
                                "permission" => "users.manage-admins",
                                "position" => "20",
                                "is_active" => "1",
                                "created_at" => "2025-11-11 00:20:15",
                                "updated_at" => "2025-11-13 00:12:25",
                                "children" => []
                            ]
                        ]
                    ],
                    [
                        "id" => "12",
                        "parent_id" => null,
                        "category_id" => "7",
                        "title" => "Messages",
                        "icon" => "fa fa-envelope",
                        "route" => "messages",
                        "permission" => "messages.read",
                        "position" => "30",
                        "is_active" => "1",
                        "created_at" => "2025-11-18 00:49:17",
                        "updated_at" => "2025-11-19 15:56:06",
                        "children" => [
                            [
                                "id" => "13",
                                "parent_id" => "12",
                                "category_id" => "7",
                                "title" => "Inbox",
                                "icon" => "fa fa-inbox",
                                "route" => "messages/inbox",
                                "permission" => "messages.read",
                                "position" => "10",
                                "is_active" => "1",
                                "created_at" => "2025-11-18 02:30:07",
                                "updated_at" => "2025-11-19 15:56:18",
                                "children" => []
                            ],
                            [
                                "id" => "14",
                                "parent_id" => "12",
                                "category_id" => "7",
                                "title" => "Outbox",
                                "icon" => "fa fa-inbox",
                                "route" => "messages/outbox",
                                "permission" => "messages.read",
                                "position" => "20",
                                "is_active" => "1",
                                "created_at" => "2025-11-18 02:32:51",
                                "updated_at" => "2025-11-19 15:58:55",
                                "children" => []
                            ]
                        ]
                    ]
                ]
            ],
            [
                "category" => [
                    "id" => "1",
                    "menu_category" => "System Settings",
                    "permission_name" => "settings.view",
                    "position" => "20",
                    "created_at" => "2025-11-09 01:27:36",
                    "updated_at" => "2025-11-14 04:22:58"
                ],
                "menus" => [
                    [
                        "id" => "4",
                        "parent_id" => null,
                        "category_id" => "1",
                        "title" => "Settings",
                        "icon" => "fa fa-cog",
                        "route" => "#",
                        "permission" => "settings.view",
                        "position" => "10",
                        "is_active" => "1",
                        "created_at" => "2025-11-11 06:33:24",
                        "updated_at" => "2025-11-12 23:39:44",
                        "children" => [
                            [
                                "id" => "10",
                                "parent_id" => "4",
                                "category_id" => "1",
                                "title" => "General Settings",
                                "icon" => "fa fa-clipboard",
                                "route" => "settings",
                                "permission" => "settings.view",
                                "position" => "10",
                                "is_active" => "1",
                                "created_at" => "2025-11-13 00:07:45",
                                "updated_at" => "2025-11-14 03:12:33",
                                "children" => []
                            ],
                            [
                                "id" => "5",
                                "parent_id" => "4",
                                "category_id" => "1",
                                "title" => "Menu Manager",
                                "icon" => "fa fa-bars",
                                "route" => "menu-management",
                                "permission" => "menu-management.view",
                                "position" => "20",
                                "is_active" => "1",
                                "created_at" => "2025-11-11 15:16:59",
                                "updated_at" => "2025-11-14 04:12:22",
                                "children" => []
                            ]
                        ]
                    ]
                ]
            ]
        ];

        // First, truncate tables
        $categoryModel->truncate();
        $menuModel->truncate();

        // Insert categories
        foreach ($data as $block) {
            $cat = $block['category'];
            $categoryModel->insert([
                'id' => $cat['id'],
                'menu_category' => $cat['menu_category'],
                'permission_name' => $cat['permission_name'],
                'position' => $cat['position'],
                'created_at' => $cat['created_at'] ?: date('Y-m-d H:i:s'),
                'updated_at' => $cat['updated_at'] ?: date('Y-m-d H:i:s'),
            ]);
            echo "Inserted category {$cat['menu_category']}\n";

            // Insert menus recursively
            $this->insertMenus($block['menus'], $menuModel);
        }

        // Enable foreign key checks
        $this->db->query('SET FOREIGN_KEY_CHECKS = 1;');
    }

    private function insertMenus($menus, $menuModel)
    {
        foreach ($menus as $menu) {
            $menuModel->insert([
                'id' => $menu['id'],
                'category_id' => $menu['category_id'],
                'parent_id' => $menu['parent_id'],
                'title' => $menu['title'],
                'icon' => $menu['icon'],
                'route' => $menu['route'],
                'permission' => $menu['permission'],
                'position' => $menu['position'],
                'is_active' => $menu['is_active'],
                'created_at' => $menu['created_at'],
                'updated_at' => $menu['updated_at'],
            ]);
            echo "Inserted menu {$menu['title']}\n";

            if (!empty($menu['children'])) {
                $this->insertMenus($menu['children'], $menuModel);
            }
        }
    }
}
