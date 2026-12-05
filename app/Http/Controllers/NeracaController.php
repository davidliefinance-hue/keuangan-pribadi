<?php

namespace App\Http\Controllers;

use App\Models\FamilyProfile;
use App\Models\NeracaItem;
use App\Models\CheckupSession;
use App\Services\NeracaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NeracaController extends Controller
{
    /** Baris kustom (tambahan user) diberi sort_order mulai dari sini. */
    private const CUSTOM_SORT_BASE = 100;

    public function __construct(private readonly NeracaService $neracaService) {}

    public function edit(CheckupSession $checkup): View
    {
        $items = $checkup->neracaItems;
        $profile = FamilyProfile::with('children')->first();
        $summary = $this->neracaService->summary($checkup, $profile);

        return view('checkup.neraca', [
            'session' => $checkup,
            'summary' => $summary,
            'assetBuckets' => [
                'likuid' => $items->where('side', 'asset')->where('bucket', 'likuid'),
                'arus_kas_plus' => $items->where('side', 'asset')->where('bucket', 'arus_kas_plus'),
                'arus_kas_minus' => $items->where('side', 'asset')->where('bucket', 'arus_kas_minus'),
            ],
            'liabilities' => $items->where('side', 'liability'),
            'customSortBase' => self::CUSTOM_SORT_BASE,
        ]);
    }

    public function update(Request $request, CheckupSession $checkup): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['nullable', 'array'],
            'items.*.amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'new' => ['nullable', 'array'],
            'new.*.*.name' => ['nullable', 'string', 'max:100'],
            'new.*.*.amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
        ]);

        DB::transaction(function () use ($validated, $checkup) {
            $existing = $checkup->neracaItems->keyBy('id');
            $submittedIds = [];

            foreach ($validated['items'] ?? [] as $id => $row) {
                $item = $existing->get((int) $id);
                if (! $item) {
                    continue;
                }

                $item->update(['amount' => (float) ($row['amount'] ?? 0)]);
                $submittedIds[] = $item->id;
            }

            // Baris kustom yang dihapus dari form ikut terhapus.
            $existing
                ->filter(fn (NeracaItem $item) => $item->sort_order >= self::CUSTOM_SORT_BASE)
                ->reject(fn (NeracaItem $item) => in_array($item->id, $submittedIds, true))
                ->each
                ->delete();

            // Baris kustom baru: new[side|bucket][n][name, amount]
            foreach ($validated['new'] ?? [] as $section => $rows) {
                [$side, $bucket] = str_contains($section, ':')
                    ? explode(':', $section, 2)
                    : [$section, null];

                if (! in_array($side, ['asset', 'liability'], true)) {
                    continue;
                }

                if ($side === 'asset' && ! in_array($bucket, ['likuid', 'arus_kas_plus', 'arus_kas_minus'], true)) {
                    continue;
                }

                $nextSort = max(
                    self::CUSTOM_SORT_BASE,
                    (int) $checkup->neracaItems()->max('sort_order') + 1,
                );

                foreach ($rows as $row) {
                    $name = trim((string) ($row['name'] ?? ''));
                    if ($name === '') {
                        continue;
                    }

                    NeracaItem::create([
                        'checkup_session_id' => $checkup->id,
                        'side' => $side,
                        'bucket' => $side === 'asset' ? $bucket : null,
                        'name' => $name,
                        'amount' => (float) ($row['amount'] ?? 0),
                        'sort_order' => $nextSort++,
                    ]);
                }
            }
        });

        return redirect()
            ->route('checkup.neraca.edit', $checkup)
            ->with('success', 'Neraca '.$checkup->year.' berhasil disimpan.');
    }
}
