<div class="space-y-4">
    <div>
        <label for="description" class="mb-1 block text-sm font-medium text-slate-700">Nama Tujuan / Mimpi</label>
        <input id="description" type="text" name="description" value="{{ old('description', $goal->description ?? '') }}"
               required placeholder="cth: DP rumah, kuliah anak, liburan besar"
               class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
        @error('description')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <span class="mb-1 block text-sm font-medium text-slate-700">Kelompok</span>
            <div class="flex gap-4 text-sm text-slate-600">
                @foreach (\App\Models\FinancialGoal::NEED_TYPES as $value => $label)
                    <label class="flex items-center gap-2">
                        <input type="radio" name="need_type" value="{{ $value }}"
                               @checked(old('need_type', $goal->need_type ?? 'kebutuhan') === $value)
                               class="border-slate-300 text-brand-600 focus:ring-brand-500">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            @error('need_type')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <span class="mb-1 block text-sm font-medium text-slate-700">Sifat</span>
            <div class="flex gap-4 text-sm text-slate-600">
                @foreach (\App\Models\FinancialGoal::NATURES as $value => $label)
                    <label class="flex items-center gap-2">
                        <input type="radio" name="nature" value="{{ $value }}"
                               @checked(old('nature', $goal->nature ?? 'produktif') === $value)
                               class="border-slate-300 text-brand-600 focus:ring-brand-500">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            @error('nature')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="amount_today" class="mb-1 block text-sm font-medium text-slate-700">Nilai Saat Ini (Rp)</label>
            <input id="amount_today" type="text" inputmode="numeric" name="amount_today"
                   value="{{ old('amount_today', isset($goal) ? (int) $goal->amount_today : '') }}" required
                   class="money-input w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            @error('amount_today')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="existing_fund" class="mb-1 block text-sm font-medium text-slate-700">Dana yang Sudah Ada (Rp)</label>
            <input id="existing_fund" type="text" inputmode="numeric" name="existing_fund"
                   value="{{ old('existing_fund', isset($goal) ? (int) $goal->existing_fund : '') }}"
                   class="money-input w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            @error('existing_fund')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="sm:col-span-2">
            <label for="target_months" class="mb-1 block text-sm font-medium text-slate-700">Target Waktu (bulan)</label>
            <input id="target_months" type="number" name="target_months"
                   value="{{ old('target_months', $goal->target_months ?? '') }}" min="1" max="600" required
                   class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            <p id="horizon-hint" class="mt-1 text-xs text-slate-400"></p>
            @error('target_months')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div>
        <label for="product" class="mb-1 block text-sm font-medium text-slate-700">Produk Investasi <span class="text-slate-400">(opsional)</span></label>
        <input id="product" type="text" name="product" value="{{ old('product', $goal->product ?? '') }}"
               placeholder="cth: Reksadana Saham XYZ"
               class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
    </div>

    <div>
        <label for="notes" class="mb-1 block text-sm font-medium text-slate-700">Saran / Catatan <span class="text-slate-400">(opsional)</span></label>
        <textarea id="notes" name="notes" rows="2"
                  class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">{{ old('notes', $goal->notes ?? '') }}</textarea>
    </div>

    @isset($goal)
        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="hidden" name="is_achieved" value="0">
            <input type="checkbox" name="is_achieved" value="1" @checked(old('is_achieved', $goal->is_achieved))
                   class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
            Tandai sudah tercapai
        </label>
    @endisset
</div>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const months = document.getElementById('target_months');
            const hint = document.getElementById('horizon-hint');
            const products = @json($products);

            const sync = () => {
                const m = parseInt(months.value || '0', 10);
                if (!m) { hint.textContent = ''; return; }
                const horizon = m <= 24 ? 'pendek' : (m <= 60 ? 'menengah' : 'panjang');
                const info = products[horizon];
                const label = { pendek: 'Jangka Pendek (1-2 thn)', menengah: 'Jangka Menengah (3-5 thn)', panjang: 'Jangka Panjang (>5 thn)' }[horizon];
                hint.textContent = `${label} — saran produk: ${info.label}, asumsi imbal hasil ${info.return_pct}% p.a. (otomatis)`;
            };

            months.addEventListener('input', sync);
            sync();
        });
    </script>
@endpush
