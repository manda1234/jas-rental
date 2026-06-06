<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboardService) {}

    public function index()
    {
        $user = Auth::user();

        return match($user->role) {
            'super_admin' => $this->superAdminDashboard(),
            'admin_toko'  => $this->adminDashboard(),
            'sales'       => $this->salesDashboard(),
            default       => abort(403),
        };
    }

    private function superAdminDashboard()
    {
        $stats = $this->dashboardService->getSuperAdminStats();
        return view('dashboard.super-admin', compact('stats'));
    }

    private function adminDashboard()
    {
        $user  = Auth::user();
        $stats = $this->dashboardService->getAdminStats($user->branch_id);
        return view('dashboard.admin', compact('stats'));
    }

    private function salesDashboard()
    {
        $user  = Auth::user();
        $stats = $this->dashboardService->getSalesStats($user->branch_id);
        return view('dashboard.sales', compact('stats'));
    }
}