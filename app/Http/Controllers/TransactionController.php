<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionRequest;
use App\Models\Category;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $year = (int) $request->query('year', now()->year);
        $month = (int) $request->query('month', now()->month);
        $month = min(max($month, 1), 12);

        // Mode rentang tanggal (dari–sampai) menggantikan filter bulan bila diisi.
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $from = $request->query('from');
        $to = $request->query('to');
        $rangeMode = (bool) ($from || $to);

        if ($rangeMode) {
            $fromDate = Carbon::parse($from ?: $to)->startOfDay();
            $toDate = Carbon::parse($to ?: $from)->startOfDay();

            if ($fromDate->gt($toDate)) {
                [$fromDate, $toDate] = [$toDate, $fromDate];
            }
        }

        $transactions = Transaction::query()
            ->with('category.parent')
            // Batas atas sampai akhir hari — lihat catatan di FinancialToolset.
            ->when($rangeMode, fn ($q) => $q->whereBetween('date', [
                $fromDate->toDateString().' 00:00:00',
                $toDate->toDateString().' 23:59:59',
            ]))
            ->unless($rangeMode, fn ($q) => $q->whereYear('date', $year)->whereMonth('date', $month))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        $filter = [
            'mode' => $rangeMode ? 'range' : 'month',
            'from' => $rangeMode ? $fromDate->toDateString() : null,
            'to' => $rangeMode ? $toDate->toDateString() : null,
            'label' => $rangeMode
                ? $fromDate->format('d/m/Y').' – '.$toDate->format('d/m/Y')
                : nama_bulan($month).' '.$year,
        ];

        $byType = $transactions->groupBy(fn ($t) => $t->category->type)
            ->map(fn ($group) => (float) $group->sum('amount'));

        $totals = [
            'income' => $byType->get('income', 0.0),
            'expense' => $byType->get('expense', 0.0),
            'debt' => $byType->get('debt', 0.0),
            'investment' => $byType->get('investment', 0.0),
        ];
        $totals['outflow'] = $totals['expense'] + $totals['debt'] + $totals['investment'];
        $totals['balance'] = $totals['income'] - $totals['outflow'];

        // Total biaya asli tiap seri berulang yang tampil bulan ini (untuk mark di tabel).
        $recurringGroups = $transactions->pluck('recurring_group')->filter()->unique();
        $recurringTotals = $recurringGroups->isEmpty()
            ? collect()
            : Transaction::query()
                ->whereIn('recurring_group', $recurringGroups)
                ->selectRaw('recurring_group, SUM(amount) AS total')
                ->groupBy('recurring_group')
                ->pluck('total', 'recurring_group');

        return view('transactions.index', compact('transactions', 'totals', 'year', 'month', 'recurringTotals', 'filter'));
    }

    public function create(Request $request): View
    {
        return view('transactions.create', [
            'categoryOptions' => $this->categoryOptions(),
            'defaultDate' => now()->toDateString(),
        ]);
    }

    public function store(TransactionRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $months = (int) ($data['recurring_months'] ?? 0);
        unset($data['recurring_months']);

        $category = Category::findOrFail($data['category_id']);

        // Biaya berulang hanya untuk non-pemasukan. Tanggal transaksi = tanggal
        // jatuh tempo pembayaran; total dibagi rata N bulan KE BELAKANG sampai
        // bulan jatuh tempo (menabung menjelang pembayaran). Contoh: jatuh tempo
        // Desember, 12 bulan → tercatat Januari s/d Desember tahun itu.
        if ($months >= 2 && $category->type !== 'income') {
            $group = (string) Str::uuid();
            $dueDate = Carbon::parse($data['date']);
            $startDate = $dueDate->copy()->subMonthsNoOverflow($months - 1);

            // Bagi dalam sen agar jumlah seluruh cicilan persis sama dengan total.
            $totalCents = (int) round((float) $data['amount'] * 100);
            $perCents = intdiv($totalCents, $months);
            $remainderCents = $totalCents - $perCents * $months;

            for ($i = 0; $i < $months; $i++) {
                Transaction::create([
                    'category_id' => $data['category_id'],
                    'date' => $startDate->copy()->addMonthsNoOverflow($i)->toDateString(),
                    'amount' => ($perCents + ($i === 0 ? $remainderCents : 0)) / 100,
                    'note' => $data['note'] ?? null,
                    'recurring_group' => $group,
                    'recurring_months' => $months,
                    'recurring_index' => $i + 1,
                ]);
            }

            return redirect()
                ->route('transaksi.index', [
                    'year' => $startDate->year,
                    'month' => $startDate->month,
                ])
                ->with('success', 'Biaya berulang dicatat: '.rupiah((float) $data['amount'])
                    ." dibagi rata menjadi {$months} transaksi bulanan dari "
                    .nama_bulan($startDate->month).' '.$startDate->year.' s/d '
                    .nama_bulan($dueDate->month).' '.$dueDate->year.' (jatuh tempo).');
        }

        $transaction = Transaction::create($data);

        return redirect()
            ->route('transaksi.index', [
                'year' => $transaction->date->year,
                'month' => $transaction->date->month,
            ])
            ->with('success', 'Transaksi berhasil dicatat.');
    }

    public function edit(Transaction $transaksi): View
    {
        return view('transactions.edit', [
            'transaction' => $transaksi,
            'categoryOptions' => $this->categoryOptions(),
        ]);
    }

    public function update(TransactionRequest $request, Transaction $transaksi): RedirectResponse
    {
        // Edit hanya menyentuh baris ini — struktur seri berulang tidak berubah.
        $data = $request->validated();
        unset($data['recurring_months']);

        $transaksi->update($data);

        return redirect()
            ->route('transaksi.index', [
                'year' => $transaksi->date->year,
                'month' => $transaksi->date->month,
            ])
            ->with('success', 'Transaksi berhasil diperbarui.');
    }

    public function destroy(Transaction $transaksi): RedirectResponse
    {
        $year = $transaksi->date->year;
        $month = $transaksi->date->month;
        $transaksi->delete();

        return redirect()
            ->route('transaksi.index', ['year' => $year, 'month' => $month])
            ->with('success', 'Transaksi berhasil dihapus.');
    }

    public function destroySeries(string $group): RedirectResponse
    {
        $series = Transaction::where('recurring_group', $group)->get();

        abort_if($series->isEmpty(), 404);

        $first = $series->sortBy('date')->first();
        $count = $series->count();
        $series->each->delete();

        return redirect()
            ->route('transaksi.index', ['year' => $first->date->year, 'month' => $first->date->month])
            ->with('success', "Seri biaya berulang ({$count} transaksi) berhasil dihapus.");
    }

    /**
     * Opsi kategori leaf aktif, dikelompokkan per pos untuk <optgroup>.
     *
     * @return array<string, \Illuminate\Support\Collection<int, Category>>
     */
    private function categoryOptions(): array
    {
        $options = [];

        $income = Category::leaves()->active()
            ->where('type', 'income')
            ->orderBy('sort_order')
            ->get();

        if ($income->isNotEmpty()) {
            $options['Pemasukan'] = $income;
        }

        $groups = Category::query()
            ->with(['children' => fn ($q) => $q->where('is_group', false)->where('is_active', true)->orderBy('sort_order')])
            ->where('is_group', true)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        foreach ($groups as $group) {
            if ($group->children->isNotEmpty()) {
                $options[$group->name] = $group->children;
            }
        }

        return $options;
    }
}
