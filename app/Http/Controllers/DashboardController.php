<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View|RedirectResponse
    {
        if (auth()->user()->hasReportingRole(User::ROLES)) {
            return view('Admin.ReportingDashboard.index');
        }

        return redirect()
            ->route('profile.show')
            ->with('warning', 'Akun Anda belum memiliki role SatuData. Hubungi administrator.');
    }
}
