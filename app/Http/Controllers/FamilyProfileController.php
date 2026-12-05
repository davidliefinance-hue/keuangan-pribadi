<?php

namespace App\Http\Controllers;

use App\Http\Requests\FamilyProfileRequest;
use App\Models\Child;
use App\Models\FamilyProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FamilyProfileController extends Controller
{
    public function edit(): View
    {
        $profile = FamilyProfile::with('children')->firstOrCreate([]);

        return view('family.edit', compact('profile'));
    }

    public function update(FamilyProfileRequest $request): RedirectResponse
    {
        $profile = FamilyProfile::firstOrCreate([]);
        $data = $request->validated();
        $childrenInput = $data['children'] ?? [];
        unset($data['children']);

        // Input uang yang dikosongkan berarti 0 (kolom DB tidak nullable).
        foreach (['husband_income_monthly', 'wife_income_monthly', 'other_income_monthly'] as $field) {
            $data[$field] = $data[$field] ?? 0;
        }

        DB::transaction(function () use ($profile, $data, $childrenInput) {
            $profile->update($data);

            $keptIds = [];

            foreach (array_values($childrenInput) as $i => $childData) {
                $payload = [
                    'family_profile_id' => $profile->id,
                    'name' => $childData['name'],
                    'birth_date' => $childData['birth_date'],
                    'tk_entry_age_years' => $childData['tk_entry_age_years'],
                    'sort_order' => $i,
                ];

                if (! empty($childData['id'])) {
                    $child = Child::whereKey($childData['id'])->first();
                    if ($child) {
                        $child->update($payload);
                        $keptIds[] = $child->id;

                        continue;
                    }
                }

                $keptIds[] = Child::create($payload)->id;
            }

            // Anak yang dihapus dari form ikut menghapus rencana DPA-nya (cascade).
            Child::where('family_profile_id', $profile->id)
                ->whereNotIn('id', $keptIds)
                ->get()
                ->each
                ->delete();
        });

        return redirect()->route('profil-keluarga.edit')
            ->with('success', 'Profil keluarga berhasil disimpan.');
    }
}
