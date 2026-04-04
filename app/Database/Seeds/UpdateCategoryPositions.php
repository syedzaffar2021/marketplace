<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class UpdateCategoryPositions extends Seeder
{
    public function run()
    {
        $categories = $this->db->table('menu_categories')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $position = 1;
        foreach ($categories as $category) {
            $this->db->table('menu_categories')
                ->where('id', $category['id'])
                ->update(['position' => $position]);
            $position++;
        }
    }
}
