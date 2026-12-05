<?php

use App\Http\Controllers\Admin\AiUsageAdminController;
use App\Http\Controllers\Admin\PaymentAdminController;
use App\Http\Controllers\Admin\SettingAdminController;
use App\Http\Controllers\Admin\UserAdminController;
use App\Http\Controllers\AiChatController;
use App\Http\Controllers\AssetAllocationController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DpaController;
use App\Http\Controllers\DpsController;
use App\Http\Controllers\FamilyProfileController;
use App\Http\Controllers\FinancialGoalController;
use App\Http\Controllers\InvestmentReturnController;
use App\Http\Controllers\KprCalculatorController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\NeracaController;
use App\Http\Controllers\CheckupSessionController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TelegramLinkController;
use App\Http\Controllers\TelegramWebhookController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\VoucherCheckController;
use Illuminate\Support\Facades\Route;

// ---------- Publik ----------
Route::get('/', LandingController::class)->name('landing');

Route::post('/voucher/cek', VoucherCheckController::class)
    ->middleware('throttle:15,1')->name('voucher.cek');

// Webhook Telegram — diverifikasi lewat secret token, tanpa sesi/CSRF.
Route::post('/telegram/webhook', TelegramWebhookController::class)->name('telegram.webhook');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:10,1');
});

// ---------- Login (status langganan bebas) ----------
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/langganan', [SubscriptionController::class, 'show'])->name('langganan');
    Route::post('/langganan', [SubscriptionController::class, 'renew'])->name('langganan.renew');

    Route::get('/ubah-kata-sandi', [PasswordController::class, 'edit'])->name('kata-sandi.edit');
    Route::put('/ubah-kata-sandi', [PasswordController::class, 'update'])->name('kata-sandi.update');
});

// Hubungkan Telegram — butuh langganan aktif (bot menolak akun non-aktif).
Route::middleware(['auth', 'subscription'])->group(function () {
    Route::get('/telegram', [TelegramLinkController::class, 'show'])->name('telegram.link');
    Route::post('/telegram', [TelegramLinkController::class, 'generate'])->name('telegram.generate');
    Route::delete('/telegram', [TelegramLinkController::class, 'disconnect'])->name('telegram.disconnect');
});

// ---------- Asisten AI ----------
Route::middleware(['auth', 'subscription'])->group(function () {
    Route::get('/asisten', [AiChatController::class, 'index'])->name('asisten');
    Route::post('/asisten/kirim', [AiChatController::class, 'send'])
        ->middleware('throttle:20,1')->name('asisten.kirim');
    Route::post('/asisten/reset', [AiChatController::class, 'reset'])->name('asisten.reset');
    Route::post('/asisten/usulan/{pending}/setujui', [AiChatController::class, 'approve'])
        ->whereNumber('pending')->name('asisten.usulan.setujui');
    Route::post('/asisten/usulan/{pending}/tolak', [AiChatController::class, 'reject'])
        ->whereNumber('pending')->name('asisten.usulan.tolak');
});

// ---------- Modul aplikasi (butuh langganan aktif) ----------
Route::middleware(['auth', 'subscription'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::post('/kategori/{kategori}/toggle', [CategoryController::class, 'toggle'])->name('kategori.toggle');
    Route::resource('kategori', CategoryController::class)
        ->except('show')
        ->parameters(['kategori' => 'kategori']);

    Route::delete('/transaksi/seri/{group}', [TransactionController::class, 'destroySeries'])
        ->whereUuid('group')->name('transaksi.destroy-seri');
    Route::resource('transaksi', TransactionController::class)
        ->except('show')
        ->parameters(['transaksi' => 'transaksi']);

    Route::prefix('anggaran/{year}/{month}')->whereNumber(['year', 'month'])->group(function () {
        Route::get('/', [BudgetController::class, 'index'])->name('anggaran.index');
        Route::put('/', [BudgetController::class, 'upsert'])->name('anggaran.upsert');
        Route::post('/salin', [BudgetController::class, 'copyFromPreviousMonth'])->name('anggaran.salin');
    });

    Route::get('/laporan/anggaran-vs-aktual/{year}/{month}', [ReportController::class, 'budgetVsActual'])
        ->whereNumber(['year', 'month'])->name('laporan.anggaran');
    Route::get('/laporan/rasio/{year}/{month}', [ReportController::class, 'ratios'])
        ->whereNumber(['year', 'month'])->name('laporan.rasio');

    Route::get('/cetak/anggaran/{year}/{month}', [PrintController::class, 'anggaran'])
        ->whereNumber(['year', 'month'])->name('cetak.anggaran');
    Route::get('/cetak/checkup/{checkup}', [PrintController::class, 'checkup'])->name('cetak.checkup');

    Route::get('/profil-keluarga', [FamilyProfileController::class, 'edit'])->name('profil-keluarga.edit');
    Route::put('/profil-keluarga', [FamilyProfileController::class, 'update'])->name('profil-keluarga.update');

    Route::resource('tujuan', FinancialGoalController::class)
        ->except('show')
        ->parameters(['tujuan' => 'tujuan']);

    Route::get('/checkup', [CheckupSessionController::class, 'index'])->name('checkup.index');
    Route::post('/checkup', [CheckupSessionController::class, 'store'])->name('checkup.store');
    Route::delete('/checkup/{checkup}', [CheckupSessionController::class, 'destroy'])->name('checkup.destroy');

    Route::prefix('checkup/{checkup}')->group(function () {
        Route::get('/neraca', [NeracaController::class, 'edit'])->name('checkup.neraca.edit');
        Route::put('/neraca', [NeracaController::class, 'update'])->name('checkup.neraca.update');

        Route::get('/alokasi-aset/{variant?}', [AssetAllocationController::class, 'edit'])->name('checkup.alokasi.edit');
        Route::put('/alokasi-aset/{variant?}', [AssetAllocationController::class, 'update'])->name('checkup.alokasi.update');

        Route::get('/dps', [DpsController::class, 'edit'])->name('checkup.dps.edit');
        Route::put('/dps', [DpsController::class, 'update'])->name('checkup.dps.update');

        Route::get('/dpa', [DpaController::class, 'index'])->name('checkup.dpa.index');
        Route::get('/dpa/{child}', [DpaController::class, 'edit'])->name('checkup.dpa.edit');
        Route::put('/dpa/{child}', [DpaController::class, 'update'])->name('checkup.dpa.update');

        Route::get('/imbal-hasil', [InvestmentReturnController::class, 'edit'])->name('checkup.imbal-hasil.edit');
        Route::put('/imbal-hasil', [InvestmentReturnController::class, 'update'])->name('checkup.imbal-hasil.update');
    });

    Route::get('/kalkulator/kpr', [KprCalculatorController::class, 'show'])->name('kalkulator.kpr');
});

// ---------- Panel admin ----------
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::redirect('/', '/admin/pembayaran');

    Route::get('/pembayaran', [PaymentAdminController::class, 'index'])->name('admin.pembayaran');
    Route::get('/pembayaran/{payment}/bukti', [PaymentAdminController::class, 'proof'])->name('admin.pembayaran.bukti');
    Route::post('/pembayaran/{payment}/setujui', [PaymentAdminController::class, 'approve'])->name('admin.pembayaran.setujui');
    Route::post('/pembayaran/{payment}/tolak', [PaymentAdminController::class, 'reject'])->name('admin.pembayaran.tolak');

    Route::get('/pengguna', [UserAdminController::class, 'index'])->name('admin.pengguna');
    Route::get('/pengguna/{user}', [UserAdminController::class, 'edit'])->name('admin.pengguna.edit');
    Route::put('/pengguna/{user}', [UserAdminController::class, 'update'])->name('admin.pengguna.update');

    Route::get('/pengaturan', [SettingAdminController::class, 'edit'])->name('admin.pengaturan');
    Route::put('/pengaturan', [SettingAdminController::class, 'update'])->name('admin.pengaturan.update');
    Route::put('/pengaturan/telegram', [SettingAdminController::class, 'updateTelegram'])->name('admin.pengaturan.telegram');
    Route::put('/pengaturan/ai', [SettingAdminController::class, 'updateAi'])->name('admin.pengaturan.ai');
    Route::delete('/pengaturan/ai-key', [SettingAdminController::class, 'clearAiKey'])->name('admin.pengaturan.ai-key');
    Route::get('/pemakaian-ai', AiUsageAdminController::class)->name('admin.ai');
    Route::post('/pengaturan/voucher', [SettingAdminController::class, 'storeVoucher'])->name('admin.voucher.store');
    Route::post('/pengaturan/voucher/{voucher}/toggle', [SettingAdminController::class, 'toggleVoucher'])->name('admin.voucher.toggle');
    Route::delete('/pengaturan/voucher/{voucher}', [SettingAdminController::class, 'destroyVoucher'])->name('admin.voucher.destroy');
});
