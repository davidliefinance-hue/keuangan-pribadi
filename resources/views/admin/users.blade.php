@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('content')
    <div class="overflow-x-auto rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
        <table id="tabel-pengguna" class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-3 py-2">Nama</th>
                    <th class="px-3 py-2">Email</th>
                    <th class="px-3 py-2">Status</th>
                    <th class="px-3 py-2">Aktif Sampai</th>
                    <th class="px-3 py-2 text-right">Pembayaran</th>
                    <th class="px-3 py-2">Peran</th>
                    <th class="px-3 py-2 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr class="border-t border-slate-100">
                        <td class="px-3 py-2 font-medium">{{ $user->name }}</td>
                        <td class="px-3 py-2 text-slate-500">{{ $user->email }}</td>
                        <td class="px-3 py-2">
                            @php
                                $badge = match (true) {
                                    $user->status === 'active' && ! $user->isSubscriptionExpired() => 'bg-emerald-100 text-emerald-700',
                                    $user->status === 'pending' => 'bg-amber-100 text-amber-700',
                                    default => 'bg-rose-100 text-rose-700',
                                };
                            @endphp
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $badge }}">{{ $user->statusLabel() }}</span>
                        </td>
                        <td class="px-3 py-2" data-order="{{ $user->active_until?->timestamp ?? 9999999999 }}">
                            {{ $user->active_until?->format('d/m/Y') ?? '∞' }}
                        </td>
                        <td class="px-3 py-2 text-right">{{ $user->payments_count }}</td>
                        <td class="px-3 py-2">
                            @if ($user->is_admin)
                                <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-medium text-indigo-700">Admin</span>
                            @else
                                <span class="text-xs text-slate-400">User</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right">
                            <a href="{{ route('admin.pengguna.edit', $user) }}"
                               class="rounded-md border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-50">Kelola</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            window.initDataTable?.('#tabel-pengguna', {
                columnDefs: [{ orderable: false, targets: [6] }],
            });
        });
    </script>
@endpush
