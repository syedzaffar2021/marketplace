<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductModel extends Model
{
    protected $table = 'products';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'barcode', 'name', 'category', 'unit', 'stock', 'cost_rate', 'sale_rate', 'image', 'created_at', 'updated_at'
    ];
    protected $useTimestamps = true;
    protected $returnType = 'array';

    public function adjustStock(int $id, float $qty)
    {
        $product = $this->find($id);
        if (!$product) {
            return false;
        }
        $newStock = (float) $product['stock'] + $qty;
        return $this->update($id, ['stock' => max($newStock, 0)]);
    }
}
