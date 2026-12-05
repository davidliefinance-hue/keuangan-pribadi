<?php

namespace App\Services;

use App\Models\Category;
use App\Models\FamilyProfile;
use App\Models\User;
use App\Support\DefaultCategories;
use Illuminate\Support\Facades\DB;

/**
 * Menyiapkan data awal untuk user baru: salinan kategori default
 * dan profil keluarga kosong. Dipanggil saat registrasi dan oleh seeder.
 */
class UserProvisioner
{
    public function provision(User $user): void
    {
        DB::transaction(function () use ($user) {
            $this->seedCategories($user);

            FamilyProfile::withoutGlobalScopes()->firstOrCreate(['user_id' => $user->id]);
        });
    }

    private function seedCategories(User $user): void
    {
        if (Category::withoutGlobalScopes()->where('user_id', $user->id)->exists()) {
            return;
        }

        $groupOrder = 0;

        foreach (DefaultCategories::tree() as $groupName => $definition) {
            $type = $definition['type'];
            $parentId = null;

            // Pemasukan berupa leaf tanpa induk; pos lain punya baris grup.
            if ($groupName !== '_income') {
                $parent = Category::withoutGlobalScopes()->create([
                    'user_id' => $user->id,
                    'parent_id' => null,
                    'name' => $groupName,
                    'type' => $type,
                    'is_group' => true,
                    'is_system' => true,
                    'sort_order' => $groupOrder,
                ]);
                $parentId = $parent->id;
            }

            foreach ($definition['children'] as $i => $childName) {
                Category::withoutGlobalScopes()->create([
                    'user_id' => $user->id,
                    'parent_id' => $parentId,
                    'name' => $childName,
                    'type' => $type,
                    'is_group' => false,
                    'is_system' => true,
                    'sort_order' => $i,
                ]);
            }

            $groupOrder++;
        }
    }
}
