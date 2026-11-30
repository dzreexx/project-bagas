@extends('layouts.app')

@section('title', 'Return Management')
@section('page-title', 'Return Management')

@section('content')

    {{-- Notifikasi --}}
    @if (session('success'))
        <div class="mb-6 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
            <ul class="list-disc list-inside text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Header --}}
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">
                Kelola pengembalian barang dari customer dan pengembalian barang kepada supplier.
            </p>
        </div>

        <button type="button"
                id="openReturnModalBtn"
                class="px-4 py-2.5 bg-indigo-600 rounded-xl text-sm font-semibold text-white hover:bg-indigo-500 transition shadow-sm inline-flex items-center gap-2 self-start cursor-pointer">

            <svg class="w-4 h-4" fill="none" stroke="currentColor"
                 stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M12 4v16m8-8H4"/>
            </svg>

            Buat Transaksi Return
        </button>
    </div>

    {{-- Summary --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-6">

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                Menunggu Inspeksi
            </p>
            <p class="text-2xl font-bold text-amber-600 mt-1">
                {{ number_format($summary['inspection']) }}
            </p>
            <p class="text-xs text-slate-500 mt-1">Customer return</p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                Menunggu Approval
            </p>
            <p class="text-2xl font-bold text-indigo-600 mt-1">
                {{ number_format($summary['approval']) }}
            </p>
            <p class="text-xs text-slate-500 mt-1">Supplier return</p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                Siap Diposting
            </p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">
                {{ number_format($summary['approved']) }}
            </p>
            <p class="text-xs text-slate-500 mt-1">Supplier return disetujui</p>
        </div>

    </div>

    {{-- Tabel Return --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">

        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 class="font-bold text-slate-900">Riwayat Return Barang</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Monitoring inspeksi, persetujuan, dan posting pengembalian.
                </p>
            </div>

            <span class="text-xs text-slate-500">
                {{ $transactions->total() }} transaksi
            </span>
        </div>

        <div class="overflow-x-auto">

            <table class="w-full text-left border-collapse">

                <thead>
                    <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200">
                        <th class="py-3 px-5 font-semibold">No. Return</th>
                        <th class="py-3 px-5 font-semibold">Jenis Return</th>
                        <th class="py-3 px-5 font-semibold">Barang / SKU</th>
                        <th class="py-3 px-5 font-semibold">Jumlah</th>
                        <th class="py-3 px-5 font-semibold">Status</th>
                        <th class="py-3 px-5 font-semibold">Petugas</th>
                        <th class="py-3 px-5 font-semibold text-right">Tindakan</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100 text-sm">

                    @forelse ($transactions as $tx)

                        <tr class="hover:bg-slate-50/80 transition align-top">

                            <td class="py-3.5 px-5">
                                <span class="font-mono text-xs font-semibold text-slate-900">
                                    {{ $tx->transaction_number }}
                                </span>

                                <span class="block text-[11px] text-slate-400 mt-1">
                                    {{ $tx->created_at?->format('d/m/Y H:i') }}
                                </span>
                            </td>

                            <td class="py-3.5 px-5">

                                @if($tx->return_type === 'customer_return')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700">
                                        Dari Customer
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700">
                                        Ke Supplier
                                    </span>
                                @endif

                                <span class="block text-xs text-slate-600 mt-2">
                                    {{ $tx->partner_name }}
                                </span>

                                <span class="block text-[11px] text-slate-400 mt-1">
                                    {{ $tx->reason }}
                                </span>

                            </td>

                            <td class="py-3.5 px-5">
                                <div class="font-medium text-slate-900">
                                    {{ $tx->name_snapshot }}
                                </div>

                                <div class="text-xs font-mono text-slate-400">
                                    {{ $tx->sku_snapshot }}
                                </div>

                                <div class="text-[11px] text-indigo-500">
                                    {{ $tx->brand_snapshot ?: 'Tanpa Brand' }}
                                </div>
                            </td>

                            <td class="py-3.5 px-5 font-semibold text-slate-800">
                                {{ number_format($tx->quantity) }}
                                {{ $tx->unit }}
                            </td>

                            <td class="py-3.5 px-5">

                                @switch($tx->status)

                                    @case('pending_inspection')
                                        <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700">
                                            Menunggu Inspeksi
                                        </span>
                                        @break

                                    @case('pending_approval')
                                        <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700">
                                            Menunggu Approval
                                        </span>
                                        @break

                                    @case('accepted')
                                        <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">
                                            Diterima
                                        </span>
                                        @break

                                    @case('approved')
                                        <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700">
                                            Disetujui
                                        </span>
                                        @break

                                    @case('posted')
                                        <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">
                                            Sudah Diposting
                                        </span>
                                        @break

                                    @case('rejected')
                                        <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-rose-50 text-rose-700">
                                            Ditolak
                                        </span>
                                        @break

                                    @default
                                        <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600">
                                            {{ ucfirst(str_replace('_', ' ', $tx->status)) }}
                                        </span>

                                @endswitch

                                @if($tx->review_notes)
                                    <span class="block text-[11px] text-slate-400 mt-2 max-w-40">
                                        {{ $tx->review_notes }}
                                    </span>
                                @endif

                            </td>

                            <td class="py-3.5 px-5 text-xs text-slate-600">
                                {{ $tx->creator?->name ?? 'Sistem' }}

                                <span class="block text-[11px] text-slate-400 mt-1">
                                    Reviewer: {{ $tx->reviewer?->name ?? '-' }}
                                </span>
                            </td>

                            <td class="py-3.5 px-5 text-right">

                                @php
                                    $canApprove = in_array(
                                        auth()->user()->role,
                                        ['Kepala Gudang', 'IT Administrator'],
                                        true
                                    ) && (int) $tx->created_by !== (int) auth()->id();
                                @endphp

                                @if($canApprove)

                                    @if(
                                        $tx->return_type === 'customer_return' &&
                                        $tx->status === 'pending_inspection'
                                    )

                                        <div class="inline-flex flex-col gap-2 min-w-40">

                                            <form action="{{ route('returns.customer-review', $tx) }}"
                                                  method="POST"
                                                  onsubmit="return confirm('Terima barang customer dan tambahkan ke stok?')">

                                                @csrf
                                                @method('PATCH')

                                                <input type="hidden" name="decision" value="accept">
                                                <input type="hidden" name="review_notes" value="Lolos inspeksi">

                                                <button type="submit"
                                                        class="w-full px-3 py-2 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-500 cursor-pointer">
                                                    Terima &amp; Tambah Stok
                                                </button>

                                            </form>

                                            <form action="{{ route('returns.customer-review', $tx) }}"
                                                  method="POST"
                                                  class="space-y-1">

                                                @csrf
                                                @method('PATCH')

                                                <input type="hidden" name="decision" value="reject">

                                                <input type="text"
                                                       name="review_notes"
                                                       required
                                                       placeholder="Alasan penolakan"
                                                       class="w-full rounded-lg border border-slate-200 px-2 py-1.5 text-xs">

                                                <button type="submit"
                                                        onclick="return confirm('Tolak barang customer ini?')"
                                                        class="w-full px-3 py-2 rounded-lg bg-rose-600 text-white text-xs font-semibold hover:bg-rose-500 cursor-pointer">
                                                    Tolak Return
                                                </button>

                                            </form>

                                        </div>

                                    @elseif(
                                        $tx->return_type === 'supplier_return' &&
                                        $tx->status === 'pending_approval'
                                    )

                                        <div class="inline-flex flex-col gap-2 min-w-40">

                                            <form action="{{ route('returns.supplier-review', $tx) }}"
                                                  method="POST">

                                                @csrf
                                                @method('PATCH')

                                                <input type="hidden" name="decision" value="approve">
                                                <input type="hidden" name="review_notes" value="Disetujui">

                                                <button type="submit"
                                                        class="w-full px-3 py-2 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-500 cursor-pointer">
                                                    Setujui Return
                                                </button>

                                            </form>

                                            <form action="{{ route('returns.supplier-review', $tx) }}"
                                                  method="POST"
                                                  class="space-y-1">

                                                @csrf
                                                @method('PATCH')

                                                <input type="hidden" name="decision" value="reject">

                                                <input type="text"
                                                       name="review_notes"
                                                       required
                                                       placeholder="Alasan penolakan"
                                                       class="w-full rounded-lg border border-slate-200 px-2 py-1.5 text-xs">

                                                <button type="submit"
                                                        onclick="return confirm('Tolak return supplier ini?')"
                                                        class="w-full px-3 py-2 rounded-lg bg-rose-600 text-white text-xs font-semibold hover:bg-rose-500 cursor-pointer">
                                                    Tolak Return
                                                </button>

                                            </form>

                                        </div>

                                    @elseif(
                                        $tx->return_type === 'supplier_return' &&
                                        $tx->status === 'approved'
                                    )

                                        <form action="{{ route('returns.supplier-post', $tx) }}"
                                              method="POST"
                                              onsubmit="return confirm('Posting pengembalian ke supplier dan kurangi stok?')">

                                            @csrf
                                            @method('PATCH')

                                            <button type="submit"
                                                    class="px-3 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-500 cursor-pointer">
                                                Posting Pengiriman
                                            </button>

                                        </form>

                                    @else

                                        <span class="text-xs text-slate-400">
                                            Tidak ada tindakan
                                        </span>

                                    @endif

                                @elseif(
                                    in_array($tx->status, [
                                        'pending_inspection',
                                        'pending_approval',
                                        'approved'
                                    ], true)
                                )

                                    <span class="text-xs text-slate-400">
                                        Menunggu reviewer
                                    </span>

                                @else

                                    <span class="text-xs text-slate-400">
                                        Sudah diproses
                                    </span>

                                @endif

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="py-10 px-6 text-center text-xs text-slate-400">
                                Belum ada transaksi return.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="px-6 py-4 border-t border-slate-100">
            {{ $transactions->links() }}
        </div>

    </div>

    {{-- Modal Return --}}
    <div id="returnModal"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">

        <div class="w-full max-w-xl rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden">

            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">

                <div>
                    <h3 class="font-bold text-slate-900">Input Return Barang</h3>
                    <p class="text-xs text-slate-500 mt-1">
                        Pilih jenis return sesuai arah pengembalian barang.
                    </p>
                </div>

                <button type="button"
                        id="closeReturnModalBtn"
                        class="text-slate-400 hover:text-slate-700 text-xl cursor-pointer">
                    &times;
                </button>

            </div>

            <form action="{{ route('returns.store') }}"
                  method="POST"
                  class="p-6 space-y-4">

                @csrf

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Jenis Return
                    </label>

                    <select name="return_type"
                            id="returnTypeSelect"
                            required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm">

                        <option value="customer_return">
                            Customer Return — Barang kembali dari customer
                        </option>

                        <option value="supplier_return">
                            Supplier Return — Barang dikembalikan ke supplier
                        </option>

                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Barang / SKU
                    </label>

                    <select name="inventory_item_id"
                            required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm">

                        <option value="">-- Pilih Barang --</option>

                        @foreach($items as $sku)
                            <option value="{{ $sku->id }}"
                                @selected(old('inventory_item_id') == $sku->id)>
                                {{ $sku->sku_code }} — {{ $sku->name }}
                                (Stok: {{ $sku->stock }} {{ $sku->unit }})
                            </option>
                        @endforeach

                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Jumlah
                        </label>

                        <input type="number"
                               name="quantity"
                               min="1"
                               value="{{ old('quantity', 1) }}"
                               required
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Nama Customer / Supplier
                        </label>

                        <input type="text"
                               name="partner_name"
                               value="{{ old('partner_name') }}"
                               required
                               maxlength="150"
                               placeholder="Nama perusahaan"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm">
                    </div>

                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Alasan Return
                    </label>

                    <select name="reason"
                            required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm">

                        <option value="">-- Pilih Alasan --</option>
                        <option value="Barang rusak">Barang rusak</option>
                        <option value="Barang tidak sesuai">Barang tidak sesuai</option>
                        <option value="Salah pengiriman">Salah pengiriman</option>
                        <option value="Kelebihan barang">Kelebihan barang</option>
                        <option value="Garansi">Garansi</option>
                        <option value="Lainnya">Lainnya</option>

                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Keterangan Tambahan
                    </label>

                    <textarea name="description"
                              rows="3"
                              placeholder="Keterangan kondisi atau alasan pengembalian..."
                              class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm">{{ old('description') }}</textarea>
                </div>

                <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">

                    <button type="button"
                            id="cancelReturnModalBtn"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-sm text-slate-600 cursor-pointer">
                        Batal
                    </button>

                    <button type="submit"
                            class="px-5 py-2 rounded-xl bg-indigo-600 text-sm font-semibold text-white hover:bg-indigo-500 cursor-pointer">
                        Simpan Return
                    </button>

                </div>

            </form>

        </div>

    </div>

    <script>
        const returnModal = document.getElementById('returnModal');

        document.getElementById('openReturnModalBtn')?.addEventListener('click', () => {
            returnModal.classList.remove('hidden');
            returnModal.classList.add('flex');
        });

        ['closeReturnModalBtn', 'cancelReturnModalBtn'].forEach(id => {
            document.getElementById(id)?.addEventListener('click', () => {
                returnModal.classList.add('hidden');
                returnModal.classList.remove('flex');
            });
        });

        @if($errors->any())
            returnModal.classList.remove('hidden');
            returnModal.classList.add('flex');
        @endif
    </script>

@endsection