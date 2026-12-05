<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\User;
use App\Services\SubscriptionService;
use App\Services\UserProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function __construct(private readonly SubscriptionService $subscription) {}

    public function create(): View
    {
        return view('auth.register', [
            'price' => $this->subscription->price(),
            'months' => $this->subscription->months(),
            'bankInfo' => $this->subscription->bankInfo(),
        ]);
    }

    public function store(Request $request, UserProvisioner $provisioner): RedirectResponse
    {
        $isPaid = $this->subscription->isPaid();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'voucher_code' => ['nullable', 'string', 'max:50'],
            'proof' => $isPaid
                ? ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096']
                : ['nullable'],
        ], [
            'proof.required' => 'Unggah bukti pembayaran untuk menyelesaikan pendaftaran.',
        ], [
            'name' => 'nama',
            'password' => 'kata sandi',
            'voucher_code' => 'kode voucher',
            'proof' => 'bukti pembayaran',
        ]);

        $info = $this->subscription->priceInfo($validated['voucher_code'] ?? null);

        if ($isPaid && $info['error']) {
            return back()->withErrors(['voucher_code' => $info['error']])->withInput();
        }

        $user = DB::transaction(function () use ($validated, $provisioner, $request, $isPaid, $info) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'status' => $isPaid ? 'pending' : 'active',
            ]);

            $provisioner->provision($user);

            if ($isPaid) {
                Payment::create([
                    'user_id' => $user->id,
                    'type' => 'registration',
                    'amount_due' => $info['price'],
                    'voucher_id' => $info['voucher']?->id,
                    'voucher_code' => $info['voucher']?->code,
                    'discount_amount' => $info['discount'],
                    'amount_final' => $info['final'],
                    'proof_path' => $request->file('proof')->store('bukti-pembayaran'),
                    'status' => 'pending',
                ]);
            }

            return $user;
        });

        // Mode gratis: langsung masuk. Mode berbayar: tunggu verifikasi admin.
        if (! $isPaid) {
            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->route('dashboard')
                ->with('success', 'Akun berhasil dibuat. Kategori pos keuangan standar sudah disiapkan untuk Anda.');
        }

        return redirect()->route('login')
            ->with('success', 'Pendaftaran diterima! Akun akan aktif setelah pembayaran diverifikasi admin — Anda tetap bisa login untuk memantau statusnya.');
    }
}
