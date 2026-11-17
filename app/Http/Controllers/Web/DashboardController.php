<?php

namespace App\Http\Controllers\Web;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $service)
    {
        return $request->user()->peran === Peran::Admin
            ? view('dashboard.admin', $service->admin())
            : view('dashboard.manajer', $service->manajer());
    }
}