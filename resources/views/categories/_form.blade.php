@php
    $isSystem = isset($category) && $category->is_system;
    $currentKind = old('kind', isset($category) ? ($category->is_group ? 'group' : 'leaf') : 'leaf');
    $currentType = old('type', $category->type ?? 'expense');
    $currentParent = old('parent_id', $category->parent_id ?? '');
@endphp

<div class="space-y-4">
    <div>
        <label for="name" class="mb-1 block text-sm font-medium text-slate-700">Nama Kategori</label>
        <input id="name" type="text" name="name" value="{{ old('name', $category->name ?? '') }}" required
               class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
        @error('name')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    @if ($isSystem)
        <div class="rounded-md bg-amber-50 px-3 py-2 text-xs text-amber-700 ring-1 ring-amber-200">
            Kategori bawaan sistem — hanya nama yang dapat diubah agar struktur laporan tetap konsisten.
        </div>
        <input type="hidden" name="type" value="{{ $category->type }}">
        <input type="hidden" name="kind" value="{{ $category->is_group ? 'group' : 'leaf' }}">
        <input type="hidden" name="parent_id" value="{{ $category->parent_id }}">
    @else
        <div>
            <label for="type" class="mb-1 block text-sm font-medium text-slate-700">Tipe</label>
            <select id="type" name="type"
                    class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                @foreach (\App\Models\Category::TYPES as $value => $label)
                    <option value="{{ $value }}" @selected($currentType === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('type')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <span class="mb-1 block text-sm font-medium text-slate-700">Jenis</span>
            <div class="flex gap-4 text-sm text-slate-600">
                <label class="flex items-center gap-2">
                    <input type="radio" name="kind" value="leaf" @checked($currentKind === 'leaf')
                           class="border-slate-300 text-brand-600 focus:ring-brand-500">
                    Sub-pos (bisa dipakai transaksi)
                </label>
                <label class="flex items-center gap-2">
                    <input type="radio" name="kind" value="group" @checked($currentKind === 'group')
                           class="border-slate-300 text-brand-600 focus:ring-brand-500">
                    Pos induk (grup)
                </label>
            </div>
            @error('kind')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div id="parent-wrapper">
            <label for="parent_id" class="mb-1 block text-sm font-medium text-slate-700">Pos Induk</label>
            <select id="parent_id" name="parent_id"
                    class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <option value="">— pilih pos induk —</option>
                @foreach ($groups as $group)
                    <option value="{{ $group->id }}" data-type="{{ $group->type }}" @selected((string) $currentParent === (string) $group->id)>
                        {{ $group->name }} ({{ \App\Models\Category::TYPES[$group->type] }})
                    </option>
                @endforeach
            </select>
            @error('parent_id')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    @endif
</div>

@unless ($isSystem)
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const typeSelect = document.getElementById('type');
                const parentWrapper = document.getElementById('parent-wrapper');
                const parentSelect = document.getElementById('parent_id');
                const kindRadios = document.querySelectorAll('input[name="kind"]');

                const sync = () => {
                    const kind = document.querySelector('input[name="kind"]:checked')?.value;
                    const type = typeSelect.value;
                    const needParent = kind === 'leaf' && type !== 'income';
                    parentWrapper.style.display = needParent ? '' : 'none';

                    [...parentSelect.options].forEach((opt) => {
                        if (!opt.value) return;
                        opt.hidden = opt.dataset.type !== type;
                    });
                    const selected = parentSelect.selectedOptions[0];
                    if (selected && selected.value && selected.hidden) parentSelect.value = '';
                };

                typeSelect.addEventListener('change', sync);
                kindRadios.forEach((r) => r.addEventListener('change', sync));
                sync();
            });
        </script>
    @endpush
@endunless
