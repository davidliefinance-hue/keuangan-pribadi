@extends('layouts.app')

@section('title', 'Verifikasi Pembayaran')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <p class="text-sm text-slate-500">
            @if ($pendingCount > 0)
                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-700">{{ $pendingCount }} menunggu</span>
                pembayaran perlu diverifikasi.
            @else
                Tidak ada pembayaran yang menunggu verifikasi. ✅
            @endif
        </p>
    </div>

    <div class="overflow-x-auto rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
        <table id="tabel-pembayaran" class="w-full min-w-[64rem] text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-3 py-2">Tanggal</th>
                    <th class="px-3 py-2">Pengguna</th>
                    <th class="px-3 py-2">Jenis</th>
                    <th class="px-3 py-2 text-right">Harga</th>
                    <th class="px-3 py-2 text-right">Diskon</th>
                    <th class="px-3 py-2 text-right">Total</th>
                    <th class="px-3 py-2">Bukti</th>
                    <th class="px-3 py-2">Status</th>
                    <th class="px-3 py-2 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($payments as $payment)
                    <tr class="border-t border-slate-100">
                        <td class="px-3 py-2 whitespace-nowrap" data-order="{{ $payment->created_at->timestamp }}">
                            {{ $payment->created_at->format('d/m/Y H:i') }}
                        </td>
                        <td class="px-3 py-2">
                            <p class="font-medium">{{ $payment->user->name }}</p>
                            <p class="text-xs text-slate-400">{{ $payment->user->email }}</p>
                        </td>
                        <td class="px-3 py-2">{{ \App\Models\Payment::TYPES[$payment->type] }}</td>
                        <td class="px-3 py-2 text-right">{{ rupiah($payment->amount_due) }}</td>
                        <td class="px-3 py-2 text-right text-emerald-600">
                            @if ($payment->discount_amount > 0)
                                − {{ rupiah($payment->discount_amount) }}
                                <p class="text-[10px] text-slate-400">{{ $payment->voucher_code }}</p>
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right font-semibold">{{ rupiah($payment->amount_final) }}</td>
                        <td class="px-3 py-2">
                            @if ($payment->proof_path)
                                <a href="{{ route('admin.pembayaran.bukti', $payment) }}" target="_blank"
                                   class="rounded-md border border-sky-200 bg-sky-50 px-2.5 py-1 text-xs font-medium text-sky-700 hover:bg-sky-100">
                                    Lihat Bukti
                                </a>
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            @php
                                $badge = ['pending' => 'bg-amber-100 text-amber-700', 'approved' => 'bg-emerald-100 text-emerald-700', 'rejected' => 'bg-rose-100 text-rose-700'][$payment->status];
                            @endphp
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $badge }}">
                                {{ \App\Models\Payment::STATUSES[$payment->status] }}
                            </span>
                            @if ($payment->admin_note)
                                <p class="mt-0.5 text-[10px] text-slate-400" title="Catatan admin">{{ $payment->admin_note }}</p>
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            @if ($payment->status === 'pending')
                                <div class="flex items-center justify-end gap-1.5">
                                    <form method="POST" action="{{ route('admin.pembayaran.setujui', $payment) }}"
                                          data-confirm="Setujui pembayaran {{ rupiah($payment->amount_final) }} dari {{ $payment->user->name }}? Akun akan aktif/diperpanjang.">
                                        @csrf
                                        <button type="submit"
                                                class="rounded-md bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-700">
                                            Setujui
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.pembayaran.tolak', $payment) }}" class="form-tolak"
                                          data-user="{{ $payment->user->name }}">
                                        @csrf
                                        <input type="hidden" name="admin_note" value="">
                                        <button type="submit"
                                                class="rounded-md border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50">
                                            Tolak
                                        </button>
                                    </form>
                                </div>
                            @else
                                <p class="text-right text-xs text-slate-400">
                                    {{ $payment->approver?->name ?? '—' }}
                                </p>
                            @endif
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
            window.initDataTable?.('#tabel-pembayaran', {
                order: [[0, 'desc']],
                columnDefs: [{ orderable: false, targets: [6, 8] }],
            });

            // Tolak dengan alasan via dialog input.
            document.addEventListener('submit', (e) => {
                const form = e.target;
                if (!form.matches('.form-tolak') || form.dataset.confirmed === '1') return;
                e.preventDefault();
                e.stopPropagation();

                Swal.fire({
                    title: 'Tolak pembayaran ' + form.dataset.user + '?',
                    input: 'text',
                    inputLabel: 'Alasan penolakan (ditampilkan ke pengguna)',
                    inputPlaceholder: 'cth: bukti transfer tidak terbaca / nominal kurang',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    confirmButtonText: 'Tolak',
                    cancelButtonText: 'Batal',
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.querySelector('input[name="admin_note"]').value = result.value || '';
                        form.dataset.confirmed = '1';
                        form.requestSubmit();
                    }
                });
            }, true);
        });
    </script>
@endpush
