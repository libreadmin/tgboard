<?php

namespace App\Http\Controllers\Admin;


use App\Models\Account;
use App\Models\Bot;
use App\Models\Customer;
use App\Models\Match\DealHistory;
use App\Models\Match\OrderHistory;
use App\Models\Product;
use Illuminate\Routing\Controller as BaseController;
use Inertia\Inertia;

class DashboardController extends BaseController
{
    public function index()
    {
        return Inertia::render('Dashboard', [
            'accountCnt' => Account::count(),
            'botCnt' => Bot::count(),
        ]);
    }
}
