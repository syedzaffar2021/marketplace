<?php

namespace App\Controllers;

use App\Controllers\Pos\BasePosController;

class Pos extends BasePosController
{
    public function index()
    {
        $this->checkPermission('pos.view');
        return $this->posView('dashboard');
    }

    public function sale()
    {
        $this->checkPermission('pos.sale.create');
        return $this->posView('sale');
    }

    public function salesList()
    {
        $this->checkPermission('pos.sale.view');
        return $this->posView('sales-list');
    }

    public function purchase()
    {
        $this->checkPermission('pos.purchase.create');
        return $this->posView('purchase');
    }

    public function purchasesList()
    {
        $this->checkPermission('pos.purchase.view');
        return $this->posView('purchases-list');
    }

    public function pendingPayments()
    {
        $this->checkPermission('pos.sale.view');
        return $this->posView('pending-payments');
    }

    public function pendingPurchases()
    {
        $this->checkPermission('pos.purchase.view');
        return $this->posView('pending-purchases');
    }
}
