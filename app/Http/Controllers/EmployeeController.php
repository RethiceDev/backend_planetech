<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function index()
    {
        $employees = User::where('role', 'employee')
            ->orderBy('name')
            ->orderBy('prenoms')
            ->get();

        return view('admin.employees', [
            'employees' => $employees,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:120'],
            'prenoms'   => ['required', 'string', 'max:150'],
            'email'     => ['required', 'email', 'max:150', 'unique:users,email'],
            'matricule' => ['nullable', 'string', 'max:50', 'unique:users,matricule'],
            'password'  => ['nullable', 'string', 'min:6', 'max:100'],
        ]);

        User::create([
            'name'      => $data['name'],
            'prenoms'   => $data['prenoms'],
            'email'     => $data['email'],
            'matricule' => $data['matricule'] ?? null,
            'password'  => $data['password'] ?: 'Employe#2026',
            'role'      => 'employee',
        ]);

        return redirect()
            ->route('employees.index')
            ->with('success', 'Employé enregistré.');
    }

    public function edit(int $id)
    {
        $employee = User::where('role', 'employee')->findOrFail($id);

        $employees = User::where('role', 'employee')
            ->orderBy('name')
            ->orderBy('prenoms')
            ->get();

        return view('admin.employees', [
            'employees' => $employees,
            'employee'  => $employee,
        ]);
    }

    public function update(Request $request, int $id)
    {
        $employee = User::where('role', 'employee')->findOrFail($id);

        $data = $request->validate([
            'name'      => ['required', 'string', 'max:120'],
            'prenoms'   => ['required', 'string', 'max:150'],
            'email'     => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($employee->id)],
            'matricule' => ['nullable', 'string', 'max:50', Rule::unique('users', 'matricule')->ignore($employee->id)],
            'password'  => ['nullable', 'string', 'min:6', 'max:100'],
        ]);

        $payload = [
            'name'      => $data['name'],
            'prenoms'   => $data['prenoms'],
            'email'     => $data['email'],
            'matricule' => $data['matricule'] ?? null,
        ];

        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        $employee->update($payload);

        return redirect()
            ->route('employees.index')
            ->with('success', 'Employé mis à jour.');
    }

    public function destroy(int $id)
    {
        $employee = User::where('role', 'employee')->findOrFail($id);
        $employee->delete();

        return redirect()
            ->route('employees.index')
            ->with('success', 'Employé supprimé.');
    }
}
