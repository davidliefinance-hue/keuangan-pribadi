<?php

namespace App\Http\Controllers;

use App\Models\CheckupSession;
use App\Services\NeracaService;
use App\Services\CheckupSessionFactory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CheckupSessionController extends Controller
{
    public function __construct(
        private readonly NeracaService $neracaService,
        private readonly CheckupSessionFactory $factory,
    ) {}

    public function index(): View
    {
        $sessions = CheckupSession::query()
            ->with('neracaItems')
            ->orderByDesc('year')
            ->get()
            ->map(function (CheckupSession $session) {
                $summary = $this->neracaService->summary($session);
                $session->setAttribute('net_worth', $summary['net_worth']);

                return $session;
            });

        return view('checkup.index', compact('sessions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year' => [
                'required', 'integer', 'between:2000,2100',
                Rule::unique('checkup_sessions', 'year')->where('user_id', $request->user()->id),
            ],
            'label' => ['nullable', 'string', 'max:100'],
        ], [
            'year.unique' => 'Check-Up Tahunan untuk tahun tersebut sudah ada.',
        ], [
            'year' => 'tahun',
        ]);

        $session = $this->factory->create(
            $request->user(),
            (int) $validated['year'],
            $validated['label'] ?? null,
        );

        return redirect()
            ->route('checkup.neraca.edit', $session)
            ->with('success', 'Check-Up Tahunan '.$session->year.' dibuat. Mulai dengan mengisi Neraca.');
    }

    public function destroy(CheckupSession $checkup): RedirectResponse
    {
        $year = $checkup->year;
        $checkup->delete();

        return redirect()->route('checkup.index')
            ->with('success', "Check-Up Tahunan {$year} beserta seluruh datanya dihapus.");
    }
}
