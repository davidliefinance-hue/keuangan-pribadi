<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserAdminController extends Controller
{
    public function index(): View
    {
        $users = User::withCount('payments')->orderBy('name')->get();

        return view('admin.users', compact('users'));
    }

    public function edit(User $user): View
    {
        $payments = $user->payments()->with('voucher')->latest()->get();

        return view('admin.user-edit', compact('user', 'payments'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(User::STATUSES))],
            'active_until' => ['nullable', 'date'],
            'is_admin' => ['sometimes', 'boolean'],
            'password' => ['nullable', Password::min(8)],
        ], [], [
            'status' => 'status akun',
            'active_until' => 'aktif sampai',
            'password' => 'kata sandi baru',
        ]);

        $isAdmin = $request->boolean('is_admin');

        // Jangan sampai admin terakhir mencabut haknya sendiri.
        if ($user->id === $request->user()->id && ! $isAdmin) {
            return back()->with('error', 'Anda tidak dapat mencabut hak admin akun sendiri.');
        }

        $data = [
            'status' => $validated['status'],
            'active_until' => $validated['active_until'] ?: null,
            'is_admin' => $isAdmin,
        ];

        // Reset kata sandi hanya bila kolom diisi.
        $passwordChanged = filled($validated['password'] ?? null);
        if ($passwordChanged) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return redirect()->route('admin.pengguna')
            ->with('success', 'Akun '.$user->name.' berhasil diperbarui.'
                .($passwordChanged ? ' Kata sandi baru sudah aktif — sampaikan ke pengguna secara aman.' : ''));
    }
}
