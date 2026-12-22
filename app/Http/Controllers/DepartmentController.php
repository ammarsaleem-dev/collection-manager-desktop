<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'manager', 403);
        $data = $request->validate(['name' => ['required','string','max:150','unique:departments,name']]);
        Department::create($data);
        return back()->with('success','تم إضافة القسم.');
    }
}
