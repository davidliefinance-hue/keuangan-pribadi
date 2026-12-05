@php
    $badge = [
        'income' => 'bg-emerald-100 text-emerald-700',
        'expense' => 'bg-amber-100 text-amber-700',
        'investment' => 'bg-sky-100 text-sky-700',
        'debt' => 'bg-rose-100 text-rose-700',
    ][$cat->type] ?? 'bg-slate-100 text-slate-600';
@endphp

<tr class="border-t border-slate-100 {{ $cat->is_active ? '' : 'opacity-50' }}">
    <td class="px-3 py-2 {{ $isChild ? 'pl-8' : 'font-semibold text-slate-700' }}">
        {{ $cat->name }}
        @if ($cat->is_system)
            <span class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">bawaan</span>
        @endif
    </td>
    <td class="px-3 py-2">
        <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $badge }}">{{ $cat->typeLabel() }}</span>
    </td>
    <td class="px-3 py-2">
        @if ($cat->is_active)
            <span class="text-xs font-medium text-emerald-600">Aktif</span>
        @else
            <span class="text-xs font-medium text-slate-400">Nonaktif</span>
        @endif
    </td>
    <td class="px-3 py-2">
        <div class="flex items-center justify-end gap-1.5">
            <a href="{{ route('kategori.edit', $cat) }}"
               class="rounded-md border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-50">Ubah</a>

            <form method="POST" action="{{ route('kategori.toggle', $cat) }}">
                @csrf
                <button type="submit"
                        class="rounded-md border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-50">
                    {{ $cat->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                </button>
            </form>

            @unless ($cat->is_system)
                <form method="POST" action="{{ route('kategori.destroy', $cat) }}"
                      data-confirm="Kategori {{ $cat->name }} akan dihapus permanen.">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="rounded-md border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50">
                        Hapus
                    </button>
                </form>
            @endunless
        </div>
    </td>
</tr>
