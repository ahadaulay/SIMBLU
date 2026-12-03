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
        return view('Admin.Period.show', compact('period'));
    }
}
