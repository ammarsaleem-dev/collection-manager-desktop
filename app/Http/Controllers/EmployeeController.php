<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    private function authorizeManager(Request $request): void
    {
        abort_unless($request->user()->role === 'manager', 403);
    }

    public function index(Request $request): Response
    {
        $this->authorizeManager($request);
        return Inertia::render('Employees/Index', [
            'employees' => User::with('department')->orderBy('name')->get(['id','name','username','role','phone','department_id','supervisor_id','is_active']),
            'departments' => Department::where('is_active', true)->orderBy('name')->get(['id','name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManager($request);
        $data = $request->validate([
            'name' => ['required','string','max:255'],
            'username' => ['required','alpha_dash','max:80','unique:users,username'],
            'password' => ['required','string','min:8'],
            'role' => ['required','in:manager,supervisor,representative'],
            'phone' => ['nullable','string','max:30'],
            'department_id' => ['nullable','exists:departments,id'],
            'supervisor_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'supervisor')],
        ]);
        $data['password'] = Hash::make($data['password']);
        User::create($data);
        return back()->with('success','تم إنشاء حساب الموظف.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorizeManager($request);
        $data = $request->validate([
            'name' => ['required','string','max:255'],
            'role' => ['required','in:manager,supervisor,representative'],
            'phone' => ['nullable','string','max:30'],
            'department_id' => ['nullable','exists:departments,id'],
            'supervisor_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'supervisor'), 'not_in:'.$user->id],
            'is_active' => ['required','boolean'],
            'password' => ['nullable','string','min:8'],
        ]);
        if (empty($data['password'])) unset($data['password']); else $data['password'] = Hash::make($data['password']);
        $user->update($data);
        return back()->with('success','تم تحديث حساب الموظف.');
    }
}
