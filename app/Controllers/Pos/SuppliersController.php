<?php

namespace App\Controllers\Pos;

class SuppliersController extends BasePosController
{
    public function index()
    {
        if ($this->request->getMethod() === 'GET' && ! $this->isApiRequest()) {
            $this->checkPermission('pos.suppliers.view');
            return $this->posView('companies');
        }

        if ($this->request->getMethod() === 'POST') {
            $post = $this->getJsonOrPost();
            $isUpdate = ! empty($post['id']);

            $this->checkPermission($isUpdate ? 'pos.suppliers.edit' : 'pos.suppliers.create');

            $data = [
                'name' => $post['name'] ?? null,
                'contact' => $post['contact'] ?? null,
                'address' => $post['address'] ?? null,
                'opening_total' => $post['opening_total'] ?? 0,
                'opening_paid' => $post['opening_paid'] ?? 0,
            ];

            if ($isUpdate) {
                $this->companyModel->update($post['id'], $data);
                $this->logActivity('supplier_updated', sprintf('Supplier "%s" was updated', (string) ($data['name'] ?? ('Supplier #' . $post['id']))));

                return $this->response->setJSON(['success' => true]);
            }

            $id = $this->companyModel->insert($data);
            $this->logActivity('supplier_created', sprintf('Supplier "%s" was created', (string) ($data['name'] ?? 'Unknown')));

            return $this->response->setJSON(['success' => true, 'id' => $id]);
        }

        $purchaseSubquery = "(SELECT COALESCE(SUM(total), 0) FROM pos_transactions WHERE pos_transactions.company_id = companies.id AND {$this->tenantSql('pos_transactions')} AND pos_transactions.type IN ('purchase', 'advance_purchase'))";
        $paidSubquery = "(SELECT COALESCE(SUM(paid), 0) FROM pos_transactions WHERE pos_transactions.company_id = companies.id AND {$this->tenantSql('pos_transactions')} AND pos_transactions.type IN ('purchase', 'advance_purchase', 'advance_payment'))";
        $select = "companies.*, (companies.opening_total + $purchaseSubquery) as total_purchases, (companies.opening_paid + $paidSubquery) as total_paid, ((companies.opening_total + $purchaseSubquery) - (companies.opening_paid + $paidSubquery)) as balance";

        if ($this->shouldPaginateApi()) {
            $this->checkPermission('pos.suppliers.view');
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

        $this->checkPermission('pos.suppliers.view');
        return $this->response->setJSON($this->companyModel->select($select, false)->orderBy('id', 'DESC')->findAll());
    }

    public function delete($id)
    {
        $this->checkPermission('pos.suppliers.delete');
        $company = $this->companyModel->find($id);
        $this->companyModel->delete($id);
        $this->logActivity('supplier_deleted', sprintf('Supplier "%s" was deleted', (string) ($company['name'] ?? ('Supplier #' . $id))));

        return $this->response->setJSON(['success' => true]);
    }
}
