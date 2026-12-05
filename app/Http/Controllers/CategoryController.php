<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $incomeLeaves = Category::query()
            ->where('type', 'income')
            ->orderBy('sort_order')
            ->get();

        $groups = Category::query()
            ->with('children')
            ->where('is_group', true)
            ->orderBy('sort_order')
            ->get();

        return view('categories.index', compact('incomeLeaves', 'groups'));
    }

    public function create(): View
    {
        return view('categories.create', [
            'groups' => $this->groupOptions(),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Category::create([
            'name' => $data['name'],
            'type' => $data['type'],
            'is_group' => $data['kind'] === 'group',
            'parent_id' => $data['kind'] === 'leaf' ? ($data['parent_id'] ?: null) : null,
            'is_system' => false,
            'sort_order' => 99,
        ]);

        return redirect()->route('kategori.index')
            ->with('success', 'Kategori "'.$data['name'].'" berhasil ditambahkan.');
    }

    public function edit(Category $kategori): View
    {
        return view('categories.edit', [
            'category' => $kategori,
            'groups' => $this->groupOptions(),
        ]);
    }

    public function update(CategoryRequest $request, Category $kategori): RedirectResponse
    {
        $data = $request->validated();

        if ($kategori->is_system) {
            // Baris bawaan sistem: hanya nama yang boleh diubah agar struktur laporan konsisten.
            $kategori->update(['name' => $data['name']]);
        } else {
            $kategori->update([
                'name' => $data['name'],
                'type' => $data['type'],
                'is_group' => $data['kind'] === 'group',
                'parent_id' => $data['kind'] === 'leaf' ? ($data['parent_id'] ?: null) : null,
            ]);

            // Jaga konsistensi tipe anak saat tipe grup berubah.
            if ($kategori->is_group) {
                $kategori->children()->update(['type' => $kategori->type]);
            }
        }

        return redirect()->route('kategori.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    public function toggle(Category $kategori): RedirectResponse
    {
        $newState = ! $kategori->is_active;
        $kategori->update(['is_active' => $newState]);

        if ($kategori->is_group) {
            $kategori->children()->update(['is_active' => $newState]);
        }

        return redirect()->route('kategori.index')
            ->with('success', 'Kategori "'.$kategori->name.'" '.($newState ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    public function destroy(Category $kategori): RedirectResponse
    {
        if ($kategori->is_system) {
            return redirect()->route('kategori.index')
                ->with('error', 'Kategori bawaan sistem tidak dapat dihapus — nonaktifkan saja bila tidak dipakai.');
        }

        if ($kategori->children()->exists()) {
            return redirect()->route('kategori.index')
                ->with('error', 'Pos ini masih memiliki sub-pos. Hapus/pindahkan sub-pos terlebih dahulu.');
        }

        if ($kategori->transactions()->exists() || $kategori->budgets()->exists()) {
            return redirect()->route('kategori.index')
                ->with('error', 'Kategori sudah dipakai pada transaksi/anggaran. Nonaktifkan saja agar riwayat tetap utuh.');
        }

        $name = $kategori->name;
        $kategori->delete();

        return redirect()->route('kategori.index')
            ->with('success', 'Kategori "'.$name.'" berhasil dihapus.');
    }

    private function groupOptions()
    {
        return Category::query()
            ->where('is_group', true)
            ->where('is_active', true)
            ->orderBy('type')
            ->orderBy('sort_order')
            ->get(['id', 'name', 'type']);
    }
}
