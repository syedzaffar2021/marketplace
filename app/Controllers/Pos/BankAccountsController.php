<?php

namespace App\Controllers\Pos;

use App\Models\BankAccountModel;

class BankAccountsController extends BasePosController
{
    protected BankAccountModel $bankAccountModel;

    public function __construct()
    {
        parent::__construct();
        $this->bankAccountModel = new BankAccountModel();
    }

    public function index()
    {
        if ($this->request->getMethod() === 'GET' && ! $this->isApiRequest()) {
            $this->checkPermission('pos.bank-accounts.view');
            return $this->posView('bank-accounts');
        }

        if ($this->request->getMethod() === 'POST') {
            $post = $this->getJsonOrPost();
            $isUpdate = ! empty($post['id']);

            $this->checkPermission($isUpdate ? 'pos.bank-accounts.edit' : 'pos.bank-accounts.create');

            $data = [
                'name' => $post['name'] ?? null,
                'type' => $post['type'] ?? 'bank',
                'account_number' => $post['account_number'] ?? null,
                'balance' => (float) ($post['balance'] ?? 0),
            ];

            if ($isUpdate) {
                $this->bankAccountModel->update($post['id'], $data);
                $this->logActivity('bank_account_updated', sprintf('Bank account "%s" was updated', (string) ($data['name'] ?? ('Account #' . $post['id']))));
                return $this->response->setJSON(['success' => true]);
            }

            $data['tenant_id'] = $this->tenantId();
            $id = $this->bankAccountModel->insert($data);
            $this->logActivity('bank_account_created', sprintf('Bank account "%s" was created', (string) ($data['name'] ?? 'Unknown')));
            return $this->response->setJSON(['success' => true, 'id' => $id]);
        }

        $builder = $this->bankAccountModel->builder();
        $search = trim((string) $this->request->getGet('search'));
        if ($search !== '') {
            $builder->groupStart()
                ->like('name', $search)
                ->orLike('account_number', $search)
            ->groupEnd();
        }

        if ($this->shouldPaginateApi()) {
            $this->checkPermission('pos.bank-accounts.view');
            return $this->paginatedResponse($builder, 'name');
        }

        $this->checkPermission('pos.bank-accounts.view');
        return $this->response->setJSON($this->bankAccountModel->orderBy('name', 'ASC')->findAll());
    }

    public function delete($id)
    {
        $this->checkPermission('pos.bank-accounts.delete');
        $account = $this->bankAccountModel->find($id);
        $this->bankAccountModel->delete($id);
        $this->logActivity('bank_account_deleted', sprintf('Bank account "%s" was deleted', (string) ($account['name'] ?? ('Account #' . $id))));
        return $this->response->setJSON(['success' => true]);
    }
}
