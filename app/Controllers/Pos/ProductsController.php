<?php

namespace App\Controllers\Pos;

use CodeIgniter\Exceptions\PageNotFoundException;

class ProductsController extends BasePosController
{
    public function index()
    {
        if ($this->request->getMethod() === 'GET' && ! $this->isApiRequest()) {
            $this->checkPermission('pos.products.view');
            return $this->posView('products');
        }

        if ($this->request->getMethod() === 'POST') {
            $post = $this->getJsonOrPost();
            $isUpdate = ! empty($post['id']);

            $this->checkPermission($isUpdate ? 'pos.products.edit' : 'pos.products.create');

            $currentProduct = ! empty($post['id']) ? $this->productModel->find($post['id']) : null;
            $imagePath = $this->uploadProductImage($currentProduct);

            $data = [
                'barcode' => $post['barcode'] ?? null,
                'name' => $post['name'] ?? null,
                'category' => $post['category'] ?? null,
                'unit' => $post['unit'] ?? null,
                'stock' => $this->optionalNumber($post['stock'] ?? null),
                'cost_rate' => $this->optionalNumber($post['cost_rate'] ?? null),
                'sale_rate' => $this->optionalNumber($post['sale_rate'] ?? null),
                'discount' => $this->optionalNumber($post['discount'] ?? null),
                'is_discount_visible' => ! empty($post['is_discount_visible']) ? 1 : 0,
                'tax' => $this->optionalNumber($post['tax'] ?? null),
                'is_tax_visible' => ! empty($post['is_tax_visible']) ? 1 : 0,
                'image' => $imagePath,
            ];

            if (array_key_exists('show_on_storefront', $post)) {
                $data['show_on_storefront'] = ! empty($post['show_on_storefront']) ? 1 : 0;
            } elseif (empty($post['id'])) {
                $data['show_on_storefront'] = 0;
            }

            if ($isUpdate) {
                $this->productModel->update($post['id'], $data);
                $this->logActivity('product_updated', sprintf('Product "%s" was updated', (string) ($data['name'] ?? ('Product #' . $post['id']))));
            } else {
                $this->productModel->insert($data);
                $this->logActivity('product_created', sprintf('Product "%s" was created', (string) ($data['name'] ?? 'Unknown')));
            }

            return $this->response->setJSON(['success' => true]);
        }

        if ($this->shouldPaginateApi()) {
            $this->checkPermission('pos.products.view');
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

        $this->checkPermission('pos.products.view');
        return $this->response->setJSON($this->productModel->orderBy('id', 'DESC')->findAll());
    }

    public function delete($id)
    {
        $this->checkPermission('pos.products.delete');
        $product = $this->productModel->find($id);
        $this->productModel->delete($id);
        $this->logActivity('product_deleted', sprintf('Product "%s" was deleted', (string) ($product['name'] ?? ('Product #' . $id))));

        return $this->response->setJSON(['success' => true]);
    }

    public function image($filename)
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

    protected function optionalNumber(mixed $value): float
    {
        if ($value === null || trim((string) $value) === '') {
            return 0.0;
        }

        return (float) $value;
    }
}
