<?php

namespace App\Models;

class ProductModel extends TenantAwareModel
{
    protected $table = 'products';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'tenant_id', 'barcode', 'name', 'description', 'category', 'unit', 'stock', 'cost_rate', 'sale_rate', 'discount', 'is_discount_visible', 'tax', 'is_tax_visible', 'image', 'show_on_storefront', 'view_count', 'created_at', 'updated_at'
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
