@extends('layouts.app')

@section('title', 'Scrap Management')
@section('page-title', 'Scrap Management')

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
                Kelola pengajuan barang rusak, tidak layak pakai, dan proses persetujuannya.
            </p>
        </div>

        <button type="button"
                id="openScrapModalBtn"
                class="px-4 py-2.5 bg-indigo-600 rounded-xl text-sm font-semibold text-white hover:bg-indigo-500 transition shadow-sm inline-flex items-center gap-2 self-start cursor-pointer">

            <svg class="w-4 h-4" fill="none" stroke="currentColor"
                 stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M12 4v16m8-8H4"/>
            </svg>

            Buat Pengajuan Scrap
        </button>
    </div>

    {{-- Summary --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-6">

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                Menunggu Persetujuan
            </p>
            <p class="text-2xl font-bold text-amber-600 mt-1">
                {{ number_format($summary['pending']) }}
            </p>
            <p class="text-xs text-slate-500 mt-1">Pengajuan belum diproses</p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                Disetujui
            </p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">
                {{ number_format($summary['approved']) }}
            </p>
            <p class="text-xs text-slate-500 mt-1">Stok sudah dikurangi</p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                Ditolak
            </p>
            <p class="text-2xl font-bold text-rose-600 mt-1">
                {{ number_format($summary['rejected']) }}
            </p>
            <p class="text-xs text-slate-500 mt-1">Stok tidak berubah</p>
        </div>

    </div>

    {{-- Tabel Scrap --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">

        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 class="font-bold text-slate-900">Riwayat Pengajuan Scrap</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Seluruh pengajuan dan keputusan persetujuan.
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
                        <th class="py-3 px-5 font-semibold">No. Scrap</th>
                        <th class="py-3 px-5 font-semibold">Barang / SKU</th>
                        <th class="py-3 px-5 font-semibold">Jumlah</th>
                        <th class="py-3 px-5 font-semibold">Alasan</th>
                        <th class="py-3 px-5 font-semibold">Pengaju</th>
                        <th class="py-3 px-5 font-semibold">Status</th>
                        <th class="py-3 px-5 font-semibold text-right">Tindakan</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100 text-sm">

                    @forelse ($transactions as $tx)

                        <tr class="hover:bg-slate-50/80 transition">

                            <td class="py-3.5 px-5">
                                <span class="font-mono text-xs font-semibold text-slate-900">
                                    {{ $tx->transaction_number }}
                                </span>
                                <span class="block text-[11px] text-slate-400 mt-1">
                                    {{ $tx->created_at?->format('d/m/Y H:i') }}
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
                                <div class="text-slate-700 text-xs">
                                    {{ $tx->reason }}
                                </div>
                                @if($tx->description)
                                    <div class="text-[11px] text-slate-400 mt-1 max-w-48">
                                        {{ $tx->description }}
                                    </div>
                                @endif
                            </td>

                            <td class="py-3.5 px-5 text-xs text-slate-600">
                                {{ $tx->creator?->name ?? 'Sistem' }}
                                <span class="block text-[11px] text-slate-400 mt-1">
                                    {{ $tx->reviewer?->name ? 'Reviewer: '.$tx->reviewer->name : 'Belum direview' }}
                                </span>
                            </td>

                            <td class="py-3.5 px-5">

                                @if($tx->status === 'pending')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700">
                                        Menunggu Approval
                                    </span>
                                @elseif($tx->status === 'approved')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">
                                        Disetujui
                                    </span>
                                @elseif($tx->status === 'rejected')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-rose-50 text-rose-700">
                                        Ditolak
                                    </span>
                                @endif

                                @if($tx->review_notes)
                                    <span class="block text-[11px] text-slate-400 mt-1 max-w-40">
                                        {{ $tx->review_notes }}
                                    </span>
                                @endif

                            </td>

                            <td class="py-3.5 px-5 text-right">

                                @if(
                                    $tx->status === 'pending' &&
                                    in_array(auth()->user()->role, ['Kepala Gudang', 'IT Administrator'], true) &&
                                    (int) $tx->created_by !== (int) auth()->id()
                                )

                                    <div class="inline-flex flex-col gap-2 min-w-36">

                                        <form action="{{ route('scrap.approve', $tx) }}"
                                              method="POST"
                                              onsubmit="return confirm('Setujui scrap ini dan kurangi stok barang?')">
                                            @csrf
                                            @method('PATCH')

                                            <input type="hidden"
                                                   name="review_notes"
                                                   value="Disetujui">

                                            <button type="submit"
                                                    class="w-full px-3 py-2 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-500 cursor-pointer">
                                                Setujui
                                            </button>
                                        </form>

                                        <form action="{{ route('scrap.reject', $tx) }}"
                                              method="POST"
                                              class="flex gap-1">
                                            @csrf
                                            @method('PATCH')

                                            <input type="text"
                                                   name="review_notes"
                                                   required
                                                   placeholder="Alasan penolakan"
                                                   class="w-32 rounded-lg border border-slate-200 px-2 py-1.5 text-xs">

                                            <button type="submit"
                                                    onclick="return confirm('Tolak pengajuan scrap ini?')"
                                                    class="px-2 py-1.5 rounded-lg bg-rose-600 text-white text-xs font-semibold cursor-pointer">
                                                Tolak
                                            </button>
                                        </form>

                                    </div>

                                @elseif($tx->status === 'pending')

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
                                Belum ada pengajuan scrap.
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

    {{-- Modal Pengajuan Scrap --}}
    <div id="scrapModal"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">

        <div class="w-full max-w-lg rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden">

            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">

                <div>
                    <h3 class="font-bold text-slate-900">Pengajuan Scrap Barang</h3>
                    <p class="text-xs text-slate-500 mt-1">Menunggu persetujuan sebelum stok dikurangi.</p>
                </div>

                <button type="button"
                        id="closeScrapModalBtn"
                        class="text-slate-400 hover:text-slate-700 text-xl cursor-pointer">
                    &times;
                </button>

            </div>

            <form action="{{ route('scrap.store') }}"
                  method="POST"
                  class="p-6 space-y-4">

                @csrf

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

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Jumlah Scrap
                    </label>

                    <input type="number"
                           name="quantity"
                           min="1"
                           value="{{ old('quantity') }}"
                           required
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Alasan Scrap
                    </label>

                    <select name="reason"
                            required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm">

                        <option value="">-- Pilih Alasan --</option>
                        <option value="Barang rusak">Barang rusak</option>
                        <option value="Barang cacat">Barang cacat</option>
                        <option value="Kedaluwarsa">Kedaluwarsa</option>
                        <option value="Hilang">Barang hilang</option>
                        <option value="Tidak layak pakai">Tidak layak pakai</option>
                        <option value="Lainnya">Lainnya</option>

                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Keterangan Tambahan
                    </label>

                    <textarea name="description"
                              rows="3"
                              class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm"
                              placeholder="Jelaskan kondisi barang...">{{ old('description') }}</textarea>
                </div>

                <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">

                    <button type="button"
                            id="cancelScrapModalBtn"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-sm text-slate-600 cursor-pointer">
                        Batal
                    </button>

                    <button type="submit"
                            class="px-5 py-2 rounded-xl bg-indigo-600 text-sm font-semibold text-white hover:bg-indigo-500 cursor-pointer">
                        Ajukan Scrap
                    </button>

                </div>

            </form>

        </div>

    </div>

    <script>
        const scrapModal = document.getElementById('scrapModal');

        document.getElementById('openScrapModalBtn')?.addEventListener('click', () => {
            scrapModal.classList.remove('hidden');
            scrapModal.classList.add('flex');
        });

        ['closeScrapModalBtn', 'cancelScrapModalBtn'].forEach(id => {
            document.getElementById(id)?.addEventListener('click', () => {
                scrapModal.classList.add('hidden');
                scrapModal.classList.remove('flex');
            });
        });

        @if($errors->any())
            scrapModal.classList.remove('hidden');
            scrapModal.classList.add('flex');
        @endif
    </script>

@endsection