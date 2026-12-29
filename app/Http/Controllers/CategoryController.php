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
        abort_unless($group->isAccessibleBy(auth()->user()), 403);

        return view('Admin.Category.show', compact('group'));
    }
}
