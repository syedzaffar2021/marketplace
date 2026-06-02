<?php

namespace App\Controllers;

use App\Models\PettyCashModel;

class PettyCash extends BaseController
{
    public function index()
    {
        if (! auth()->user()?->can('petty-cash.view')) {
            session()->setFlashdata('accessDenied', 'You do not have permission to view petty cash.');
            return redirect()->route('dashboard.index');
        }

        $model = new PettyCashModel();
        $data['transactions'] = $model->orderBy('id', 'DESC')->findAll();
        $data['summary'] = $this->buildSummary($model);

        return view('petty_cash/index', $data);
    }

    public function list()
    {
        if (! auth()->user()?->can('petty-cash.view')) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'You do not have permission to view petty cash.',
            ]);
        }

        $model = new PettyCashModel();

        $paginate = $this->request->getGet('paginate');
        if ($paginate) {
            $page = (int) $this->request->getGet('page') ?: 1;
            $perPage = (int) $this->request->getGet('perPage') ?: 10;
            $search = $this->request->getGet('search');
            
            $sortBy = $this->request->getGet('sortBy') ?: 'id';
            $sortDir = strtoupper((string) ($this->request->getGet('sortDir') ?: 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

            if ($search) {
                $model->groupStart()
                      ->like('voucher_no', $search)
                      ->orLike('category', $search)
                      ->orLike('description', $search)
                      ->groupEnd();
            }

            $transactions = $model->orderBy($sortBy, $sortDir)->paginate($perPage, 'default', $page);
            $pager = $model->pager;

            return $this->response->setJSON([
                'success'      => true,
                'transactions' => $transactions,
                'summary'      => $this->buildSummary(new PettyCashModel()),
                'pagination'   => [
                    'page'       => $page,
                    'perPage'    => $perPage,
                    'total'      => $pager ? $pager->getTotal('default') : count($transactions),
                    'totalPages' => $pager ? $pager->getPageCount('default') : 1,
                    'sortBy'     => $sortBy,
                    'sortDir'    => $sortDir,
                ]
            ]);
        }

        $transactions = $model->orderBy('id', 'DESC')->findAll();

        return $this->response->setJSON([
            'success'      => true,
            'transactions' => $transactions,
            'summary'      => $this->buildSummary(new PettyCashModel()),
        ]);
    }

    public function store()
    {
        if (! auth()->user()?->can('petty-cash.create')) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'You do not have permission to add petty cash vouchers.',
            ]);
        }

        $model = new PettyCashModel();

        $data = [
            'voucher_no'       => 'PC-' . time(),
            'transaction_date' => $this->request->getPost('date'),
            'description'      => $this->request->getPost('description'),
            'type'             => $this->request->getPost('type'),
            'amount'           => $this->request->getPost('amount'),
            'category'         => $this->request->getPost('category'),
        ];

        $id = $model->insert($data);

        if (! $id) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Unable to save petty cash voucher.',
                'errors'  => $model->errors(),
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Voucher saved successfully.',
            'record'  => $model->find($id),
        ]);
    }

    private function buildSummary(PettyCashModel $model): array
    {
        $today = date('Y-m-d');
        $weekStart = date('Y-m-d', strtotime('monday this week'));
        $weekEnd = date('Y-m-d', strtotime('sunday this week'));
        $monthStart = date('Y-m-01');
        $monthEnd = date('Y-m-t');
        $yearStart = date('Y-01-01');
        $yearEnd = date('Y-12-31');

        $todayCashIn = $this->sumAmountForRange($model, $today, $today, 'credit');
        $todayCashOut = $this->sumAmountForRange($model, $today, $today, 'debit');
        $weekCashIn = $this->sumAmountForRange($model, $weekStart, $weekEnd, 'credit');
        $weekCashOut = $this->sumAmountForRange($model, $weekStart, $weekEnd, 'debit');
        $monthCashIn = $this->sumAmountForRange($model, $monthStart, $monthEnd, 'credit');
        $monthCashOut = $this->sumAmountForRange($model, $monthStart, $monthEnd, 'debit');
        $yearCashIn = $this->sumAmountForRange($model, $yearStart, $yearEnd, 'credit');
        $yearCashOut = $this->sumAmountForRange($model, $yearStart, $yearEnd, 'debit');

        return [
            'today' => $today,
            'cashInToday' => $todayCashIn,
            'cashOutToday' => $todayCashOut,
            'cashInThisWeek' => $weekCashIn,
            'cashOutThisWeek' => $weekCashOut,
            'cashInThisMonth' => $monthCashIn,
            'cashOutThisMonth' => $monthCashOut,
            'cashInThisYear' => $yearCashIn,
            'cashOutThisYear' => $yearCashOut,
            'balance' => (float) $model->getBalance(),
        ];
    }

    private function sumAmountForRange(PettyCashModel $model, string $startDate, string $endDate, string $type): float
    {
        return (float) ($model->where('transaction_date >=', $startDate)
            ->where('transaction_date <=', $endDate)
            ->where('type', $type)
            ->selectSum('amount')
            ->get()
            ->getRow()
            ->amount ?? 0);
    }
}
