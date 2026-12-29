<?php

namespace App\Http\Controllers;

use App\Models\ReportingPeriod;
use Illuminate\View\View;

class PeriodController extends Controller
{
    public function index(): View
    {
        return view('Admin.Period.index');
    }

    public function show(ReportingPeriod $period): View
    {
        abort_unless($period->isAccessibleBy(auth()->user()), 403);

        return view('Admin.Period.show', compact('period'));
    }
}
