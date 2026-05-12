<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index()
    {
        return view('pos/index', [
            'initialPanel' => 'dashboard',
            'posType' => (string) (setting('Site.posType') ?? 'construction'),
            'siteName' => service('settingsService')->get('Site.siteName', 'Construction POS'),
        ]);
        // return view('pages/dashboard', [
        //     'title' => 'Dashboard',
        // ]);
    }
}
