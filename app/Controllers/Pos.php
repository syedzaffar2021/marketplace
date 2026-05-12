<?php

namespace App\Controllers;

use App\Controllers\Pos\BasePosController;

class Pos extends BasePosController
{
    public function index()
    {
        return $this->posView('dashboard');
    }

    public function sale()
    {
        return $this->posView('sale');
    }

    public function salesList()
    {
        return $this->posView('sales-list');
    }

    public function purchase()
    {
        return $this->posView('purchase');
    }

    public function purchasesList()
    {
        return $this->posView('purchases-list');
    }

    public function pendingPayments()
    {
        return $this->posView('pending-payments');
    }

    public function pendingPurchases()
    {
        return $this->posView('pending-purchases');
    }
}
