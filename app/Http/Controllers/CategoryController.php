<?php

namespace App\Http\Controllers;

use App\Models\IndicatorGroup;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('Admin.Category.index');
    }

    public function show(IndicatorGroup $group): View
    {
        return view('Admin.Category.show', compact('group'));
    }
}
