<?php

namespace App\Http\Controllers;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Services\Ai\AiAssistant;
use App\Services\Ai\AiUsageTracker;
use App\Services\Ai\PendingTransactionResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiChatController extends Controller
{
    public function __construct(
        private readonly AiAssistant $ai,
        private readonly AiUsageTracker $usage,
        private readonly PendingTransactionResolver $resolver,
    ) {}

    public function index(): View
    {
        $user = auth()->user();

        $conversation = AiConversation::where('channel', 'web')
            ->whereNull('archived_at')
            ->latest('id')
            ->first();

        $messages = $conversation
            ? $conversation->messages()->reorder()->latest('id')->limit(40)->get()->reverse()->values()
            : collect();

        $quota = $this->usage->quotaPerMonth();

        return view('ai.chat', [
            'messages' => $messages,
            'aktif' => $this->ai->isConfigured(),
            'kuota' => $quota,
            'terpakai' => $this->usage->usedThisMonth($user),
            'sisa' => $quota === 0 ? null : $this->usage->remaining($user),
        ]);
    }

    public function send(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pesan' => ['required', 'string', 'max:2000'],
        ], [], ['pesan' => 'pesan']);

        $user = $request->user();

        if (! $this->ai->isConfigured()) {
            return response()->json([
                'ok' => false,
                'pesan' => 'Asisten AI belum diaktifkan oleh pengelola aplikasi.',
            ], 503);
        }

        if (! $this->usage->hasQuota($user)) {
            return response()->json([
                'ok' => false,
                'pesan' => 'Jatah tanya-jawab bulan ini sudah habis ('.$this->usage->quotaPerMonth().
                    ' pertanyaan). Jatah baru terbuka awal bulan depan.',
            ], 429);
        }

        try {
            $result = $this->ai->chat($user, 'web', $validated['pesan']);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'pesan' => 'Asisten sedang tidak bisa dihubungi. Coba lagi beberapa saat lagi.',
            ], 502);
        }

        return response()->json([
            'ok' => true,
            'balasan' => $result['reply'],
            'usulan' => $result['pending']->map(fn ($p) => [
                'id' => $p->id,
                'ringkasan' => $this->resolver->describe($p),
            ])->values(),
            'sisa' => $this->usage->quotaPerMonth() === 0 ? null : $this->usage->remaining($user),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $this->ai->resetConversation($request->user(), 'web');

        return redirect()->route('asisten')->with('success', 'Obrolan dimulai dari awal.');
    }

    public function approve(Request $request, int $pending): JsonResponse
    {
        $result = $this->resolver->approve($request->user(), $pending);

        return response()->json(['ok' => $result['ok'], 'pesan' => $result['message']]);
    }

    public function reject(Request $request, int $pending): JsonResponse
    {
        $result = $this->resolver->reject($request->user(), $pending);

        return response()->json(['ok' => $result['ok'], 'pesan' => $result['message']]);
    }
}
