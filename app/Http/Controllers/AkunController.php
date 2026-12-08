<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AkunController extends Controller
{
    public function index()
    {
        $users = User::query()->latest()->get();

        return view('dashboard.admin.akun.index', compact('users'));
    }

    public function create(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(['admin', 'kabid', 'user'])],
        ]);

        User::create([
            'name' => $validated['nama'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
        ]);

        return redirect()
            ->route('akun.index')
            ->with('success', 'Akun berhasil dibuat.');
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', Rule::in(['admin', 'kabid', 'user'])],
        ]);

        if ($user->is($request->user()) && $user->hasRole('admin') && $validated['role'] !== 'admin') {
            return back()
                ->withInput($request->except('password'))
                ->withErrors(['role' => 'Role akun admin yang sedang digunakan tidak dapat diturunkan.']);
        }

        if ($user->hasRole('admin') && $validated['role'] !== 'admin' && $this->isLastAdmin()) {
            return back()
                ->withInput($request->except('password'))
                ->withErrors(['role' => 'Akun admin terakhir tidak dapat diubah role-nya.']);
        }

        $user->name = $validated['nama'];
        $user->email = $validated['email'];
        $user->role = $validated['role'];
        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }
        $user->save();

        return redirect()
            ->route('akun.index')
            ->with('success', 'Akun berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Akun yang sedang digunakan tidak dapat dihapus.');
        }

        if ($user->hasRole('admin') && $this->isLastAdmin()) {
            return back()->with('error', 'Akun admin terakhir tidak dapat dihapus.');
        }

        $user->delete();

        return redirect()
            ->route('akun.index')
            ->with('success', 'Akun berhasil dihapus.');
    }

    private function isLastAdmin(): bool
    {
        return User::query()->where('role', 'admin')->count() <= 1;
    }
}
