<?php

namespace App\Http\Controllers;

use App\Services\Metrics\Dashboard;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Dashboard $dashboard): View
    {
        return view('pages.dashboard', $dashboard->data());
    }
}
