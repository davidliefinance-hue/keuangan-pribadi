<div class="space-y-4">
    <div>
        <label for="date" class="mb-1 block text-sm font-medium text-slate-700">Tanggal</label>
        <input id="date" type="date" name="date"
               value="{{ old('date', isset($transaction) ? $transaction->date->toDateString() : $defaultDate ?? now()->toDateString()) }}"
               required
               class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
        @error('date')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="category_id" class="mb-1 block text-sm font-medium text-slate-700">Kategori (Pos)</label>
        <select id="category_id" name="category_id" required
                class="searchable-select w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            <option value="">— pilih kategori —</option>
            @foreach ($categoryOptions as $groupName => $leaves)
                <optgroup label="{{ $groupName }}">
                    @foreach ($leaves as $leaf)
                        <option value="{{ $leaf->id }}" data-type="{{ $leaf->type }}"
                                @selected((string) old('category_id', $transaction->category_id ?? '') === (string) $leaf->id)>
                            {{ $leaf->name }}
                        </option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
        @error('category_id')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="amount" class="mb-1 block text-sm font-medium text-slate-700">Nominal (Rp)</label>
        <input id="amount" type="text" inputmode="numeric" name="amount"
               value="{{ old('amount', isset($transaction) ? (int) $transaction->amount : '') }}"
               required placeholder="cth: 150.000"
               class="money-input w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
        @error('amount')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    @if (! isset($transaction))
        <div id="recurring-wrapper">
            <label for="recurring_months" class="mb-1 block text-sm font-medium text-slate-700">Recurring Cost (Biaya Berulang)</label>
            <select id="recurring_months" name="recurring_months"
                    class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <option value="">Bukan</option>
                @for ($n = 2; $n <= 12; $n++)
                    <option value="{{ $n }}" @selected((string) old('recurring_months') === (string) $n)>{{ $n }} bulan</option>
                @endfor
            </select>
            <p id="recurring-hint" class="mt-1 text-xs text-slate-400">
                Untuk biaya besar yang jatuh temponya masih jauh: isi <b>Tanggal</b> dengan tanggal jatuh tempo pembayaran
                dan <b>Nominal</b> dengan total-nya. Biaya akan dibagi rata N bulan <b>ke belakang</b> sampai bulan jatuh tempo.
                Contoh: asuransi 12 juta jatuh tempo Desember, pilih 12 bulan → tercatat 1 juta/bulan dari Januari s/d Desember.
            </p>
            @error('recurring_months')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    @elseif ($transaction->isRecurring())
        <div class="rounded-md bg-sky-50 px-3 py-2 text-xs text-sky-700 ring-1 ring-sky-200">
            Transaksi ini bagian dari seri biaya berulang (cicilan {{ $transaction->recurring_index }}/{{ $transaction->recurring_months }}).
            Perubahan di sini hanya memengaruhi baris bulan ini.
        </div>
    @endif

    <div>
        <label for="note" class="mb-1 block text-sm font-medium text-slate-700">Catatan <span class="text-slate-400">(opsional)</span></label>
        <input id="note" type="text" name="note" value="{{ old('note', $transaction->note ?? '') }}" maxlength="255"
               class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
        @error('note')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>

@if (! isset($transaction))
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const categorySelect = document.getElementById('category_id');
                const wrapper = document.getElementById('recurring-wrapper');
                const recurringSelect = document.getElementById('recurring_months');

                // Biaya berulang hanya relevan untuk non-pemasukan.
                const sync = () => {
                    const type = categorySelect.selectedOptions[0]?.dataset.type;
                    const isIncome = type === 'income';
                    wrapper.style.display = isIncome ? 'none' : '';
                    if (isIncome) recurringSelect.value = '';
                };

                categorySelect.addEventListener('change', sync);
                sync();
            });
        </script>
    @endpush
@endif
