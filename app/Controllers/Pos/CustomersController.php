<?php

namespace App\Controllers\Pos;

class CustomersController extends BasePosController
{
    public function index()
    {
        if ($this->request->getMethod() === 'GET' && ! $this->isApiRequest()) {
            $this->checkPermission('pos.customers.view');
            return $this->posView('customers');
        }

        if ($this->request->getMethod() === 'POST') {
            $post = $this->getJsonOrPost();
            $isUpdate = ! empty($post['id']);

            $this->checkPermission($isUpdate ? 'pos.customers.edit' : 'pos.customers.create');

            $data = [
                'name' => $post['name'] ?? null,
                'mobile' => $post['mobile'] ?? null,
                'opening_total' => $post['opening_total'] ?? 0,
                'opening_paid' => $post['opening_paid'] ?? 0,
            ];

            if ($isUpdate) {
                $this->customerModel->update($post['id'], $data);
                $this->logActivity('customer_updated', sprintf('Customer "%s" was updated', (string) ($data['name'] ?? ('Customer #' . $post['id']))));

                return $this->response->setJSON(['success' => true]);
            }

            $id = $this->customerModel->insert($data);
            $this->logActivity('customer_created', sprintf('Customer "%s" was created', (string) ($data['name'] ?? 'Unknown')));

            return $this->response->setJSON(['success' => true, 'id' => $id]);
        }

        $purchaseSubquery = "(SELECT COALESCE(SUM(total), 0) FROM pos_transactions WHERE pos_transactions.customer_id = customers.id AND {$this->tenantSql('pos_transactions')} AND pos_transactions.type = 'sale')";
        $paidSubquery = "(SELECT COALESCE(SUM(paid), 0) FROM pos_transactions WHERE pos_transactions.customer_id = customers.id AND {$this->tenantSql('pos_transactions')} AND pos_transactions.type IN ('sale', 'payment_received'))";
        $select = "customers.*, (customers.opening_total + $purchaseSubquery) as total_purchases, (customers.opening_paid + $paidSubquery) as total_paid, ((customers.opening_total + $purchaseSubquery) - (customers.opening_paid + $paidSubquery)) as balance";

        if ($this->shouldPaginateApi()) {
            $this->checkPermission('pos.customers.view');
            $builder = $this->customerModel->builder();
            $builder->select($select, false);
            $search = trim((string) $this->request->getGet('search'));
            if ($search !== '') {
                $builder->groupStart()
                    ->like('name', $search)
                    ->orLike('mobile', $search)
                ->groupEnd();
            }

            return $this->paginatedResponse($builder, 'id');
        }

        $this->checkPermission('pos.customers.view');
        return $this->response->setJSON($this->customerModel->select($select, false)->orderBy('id', 'DESC')->findAll());
    }

    public function delete($id)
    {
        $this->checkPermission('pos.customers.delete');
        $customer = $this->customerModel->find($id);
        $this->customerModel->delete($id);
        $this->logActivity('customer_deleted', sprintf('Customer "%s" was deleted', (string) ($customer['name'] ?? ('Customer #' . $id))));

        return $this->response->setJSON(['success' => true]);
    }
}
