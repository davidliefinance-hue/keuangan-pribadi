<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Voucher;
use App\Services\Ai\AiUsageTracker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingAdminController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings', [
            'price' => (float) Setting::get('subscription_price', 0),
            'months' => (int) Setting::get('subscription_months', 12),
            'bankInfo' => (string) Setting::get('subscription_bank_info', ''),
            'vouchers' => Voucher::orderByDesc('is_active')->orderBy('code')->get(),
            'telegramToken' => (string) Setting::get('telegram_bot_token', ''),
            'telegramUsername' => (string) Setting::get('telegram_bot_username', ''),
            'ocrApiKey' => (string) Setting::get('ocr_api_key', ''),
            'aiEnabled' => (bool) Setting::get('ai_enabled', true),
            'aiApiKey' => (string) Setting::get('anthropic_api_key', ''),
            'aiModelChat' => (string) Setting::get('ai_model_chat', 'claude-haiku-4-5'),
            'aiModelAnalysis' => (string) Setting::get('ai_model_analysis', 'claude-opus-5'),
            'aiQuota' => (int) Setting::get('ai_monthly_quota', 30),
            'aiAutoMonthly' => (bool) Setting::get('ai_auto_monthly', false),
            'aiModels' => AiUsageTracker::MODELS,
        ]);
    }

    public function updateAi(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'anthropic_api_key' => ['nullable', 'string', 'max:255'],
            'ai_model_chat' => ['required', Rule::in(array_keys(AiUsageTracker::MODELS))],
            'ai_model_analysis' => ['required', Rule::in(array_keys(AiUsageTracker::MODELS))],
            'ai_monthly_quota' => ['required', 'integer', 'between:0,10000'],
        ], [], [
            'anthropic_api_key' => 'API key Anthropic',
            'ai_model_chat' => 'model untuk chat',
            'ai_model_analysis' => 'model untuk analisa bulanan',
            'ai_monthly_quota' => 'kuota bulanan',
        ]);

        // Field key dibiarkan kosong = pertahankan key lama, supaya admin bisa
        // mengubah model/kuota tanpa harus menempelkan ulang API key-nya.
        $key = trim($validated['anthropic_api_key'] ?? '');

        if ($key !== '') {
            Setting::set('anthropic_api_key', $key);
        }

        Setting::set('ai_enabled', $request->boolean('ai_enabled'));
        Setting::set('ai_auto_monthly', $request->boolean('ai_auto_monthly'));
        Setting::set('ai_model_chat', $validated['ai_model_chat']);
        Setting::set('ai_model_analysis', $validated['ai_model_analysis']);
        Setting::set('ai_monthly_quota', $validated['ai_monthly_quota']);

        return redirect()->route('admin.pengaturan')
            ->with('success', 'Pengaturan asisten AI disimpan.');
    }

    public function clearAiKey(): RedirectResponse
    {
        Setting::set('anthropic_api_key', '');

        return redirect()->route('admin.pengaturan')
            ->with('success', 'API key Anthropic dihapus — asisten AI berhenti melayani permintaan baru.');
    }

    public function updateTelegram(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'telegram_bot_token' => ['nullable', 'string', 'max:200'],
            'telegram_bot_username' => ['nullable', 'string', 'max:100'],
            'ocr_api_key' => ['nullable', 'string', 'max:200'],
        ], [], [
            'telegram_bot_token' => 'token bot Telegram',
            'telegram_bot_username' => 'username bot',
            'ocr_api_key' => 'API key OCR',
        ]);

        Setting::set('telegram_bot_token', trim($validated['telegram_bot_token'] ?? ''));
        Setting::set('telegram_bot_username', ltrim(trim($validated['telegram_bot_username'] ?? ''), '@'));
        Setting::set('ocr_api_key', trim($validated['ocr_api_key'] ?? ''));

        return redirect()->route('admin.pengaturan')
            ->with('success', 'Pengaturan Telegram & OCR disimpan.');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subscription_price' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'subscription_months' => ['required', 'integer', 'between:1,60'],
            'subscription_bank_info' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'subscription_price' => 'harga langganan',
            'subscription_months' => 'durasi langganan',
            'subscription_bank_info' => 'info rekening pembayaran',
        ]);

        Setting::set('subscription_price', $validated['subscription_price']);
        Setting::set('subscription_months', $validated['subscription_months']);
        Setting::set('subscription_bank_info', $validated['subscription_bank_info'] ?? '');

        return redirect()->route('admin.pengaturan')
            ->with('success', 'Pengaturan langganan disimpan.');
    }

    public function storeVoucher(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('vouchers', 'code')],
            'discount_type' => ['required', Rule::in(['percent', 'fixed'])],
            'discount_value' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            'max_uses' => ['nullable', 'integer', 'between:1,65000'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:today'],
        ], [], [
            'code' => 'kode voucher',
            'discount_type' => 'jenis diskon',
            'discount_value' => 'nilai diskon',
            'max_uses' => 'maksimal pemakaian',
            'valid_until' => 'berlaku sampai',
        ]);

        if ($validated['discount_type'] === 'percent' && $validated['discount_value'] > 100) {
            return back()->withErrors(['discount_value' => 'Diskon persen maksimal 100.'])->withInput();
        }

        Voucher::create([
            'code' => mb_strtoupper($validated['code']),
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'max_uses' => $validated['max_uses'] ?? null,
            'valid_until' => $validated['valid_until'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->route('admin.pengaturan')
            ->with('success', 'Voucher '.mb_strtoupper($validated['code']).' dibuat.');
    }

    public function toggleVoucher(Voucher $voucher): RedirectResponse
    {
        $voucher->update(['is_active' => ! $voucher->is_active]);

        return redirect()->route('admin.pengaturan')
            ->with('success', 'Voucher '.$voucher->code.' '.($voucher->is_active ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    public function destroyVoucher(Voucher $voucher): RedirectResponse
    {
        if ($voucher->used_count > 0) {
            return redirect()->route('admin.pengaturan')
                ->with('error', 'Voucher sudah pernah dipakai — nonaktifkan saja agar riwayat tetap utuh.');
        }

        $voucher->delete();

        return redirect()->route('admin.pengaturan')
            ->with('success', 'Voucher dihapus.');
    }
}
