@extends('layouts.app')

@section('title', 'Dana Pendidikan Anak (DPA) '.$session->year)

@section('content')
    @include('checkup._subnav')

    @if ($rows->isEmpty())
        <div class="rounded-xl bg-white p-10 text-center shadow-sm ring-1 ring-slate-200">
            <p class="font-medium text-slate-600">Belum ada data anak.</p>
            <p class="mt-1 text-sm text-slate-400">
                Tambahkan data anak di
                <a href="{{ route('profil-keluarga.edit') }}" class="font-medium text-brand-600">Profil Keluarga</a>
                terlebih dahulu untuk menghitung dana pendidikannya (maks. 4 anak).
            </p>
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($rows as $row)
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-semibold text-slate-800">{{ $row['child']->name }}</h3>
                            <p class="text-xs text-slate-400">
                                Usia {{ $row['child']->ageInYears() }} tahun ({{ $row['child']->ageInMonths() }} bulan)
                            </p>
                        </div>
                        <a href="{{ route('checkup.dpa.edit', ['checkup' => $session, 'child' => $row['child']]) }}"
                           class="rounded-md bg-brand-600 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">
                            {{ $row['plan'] ? 'Buka' : 'Mulai Hitung' }}
                        </a>
                    </div>

                    @if ($row['summary'])
                        <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-slate-100 pt-3 text-sm">
                            <div>
                                <dt class="text-xs text-slate-400">Total kebutuhan (nilai yad)</dt>
                                <dd class="font-semibold">{{ rupiah($row['summary']['future_cost']) }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-400">Total cicilan / bulan</dt>
                                <dd class="font-semibold text-brand-700">{{ rupiah($row['summary']['monthly_installment']) }}</dd>
                            </div>
                        </dl>
                    @else
                        <p class="mt-4 border-t border-slate-100 pt-3 text-sm text-slate-400">Belum dihitung untuk check-up {{ $session->year }}.</p>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
@endsection
