@extends('layouts.app')

@section('title', 'Assembly Log')
@section('page-title', 'Assembly Log')

@section('content')

<div class="space-y-6">

    @if(session('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-700">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <section class="bg-white rounded-2xl border border-slate-200 overflow-hidden">

        <div class="px-6 py-4 bg-slate-50 border-b">
            <h3 class="font-bold text-slate-900">
                Buat Assembly Baru
            </h3>
            <p class="text-xs text-slate-500 mt-1">
                Komponen diambil berdasarkan BOM produk dan stok otomatis disesuaikan.
            </p>
        </div>

        <form method="POST"
              action="{{ route('assembly.store') }}"
              class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4">

            @csrf

            <div>
                <label class="block text-xs font-semibold mb-2">
                    Produk Hasil Assembly
                </label>

                <select name="product_item_id" required
                        class="w-full rounded-xl border border-slate-200 px-3 py-3 text-sm">

                    <option value="">Pilih produk</option>

                    @foreach($items as $item)
                        @if($item->assemblyComponents->isNotEmpty())
                            <option value="{{ $item->id }}">
                                {{ $item->sku_code }} — {{ $item->name }}
                                ({{ $item->brand ?: 'Tanpa Brand' }})
                            </option>
                        @endif
                    @endforeach

                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold mb-2">
                    Jumlah Produksi
                </label>

                <input type="number"
                       name="quantity"
                       min="1"
                       max="100000"
                       value="1"
                       required
                       class="w-full rounded-xl border border-slate-200 px-3 py-3 text-sm">
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs font-semibold mb-2">
                    Catatan
                </label>

                <textarea name="notes"
                          rows="2"
                          class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
            </div>

            <div class="md:col-span-2">
                <button type="submit"
                        class="px-5 py-3 rounded-xl bg-indigo-600 text-white text-sm font-semibold">
                    Posting Assembly
                </button>
            </div>

        </form>
    </section>

    <section class="bg-white rounded-2xl border border-slate-200 overflow-hidden">

        <div class="px-6 py-4 border-b">
            <h3 class="font-bold">Riwayat Assembly</h3>
        </div>

        <div class="overflow-x-auto">

            <table class="w-full text-sm text-left">

                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nomor</th>
                        <th class="px-5 py-3">Produk Jadi</th>
                        <th class="px-5 py-3">Komponen</th>
                        <th class="px-5 py-3">Jumlah</th>
                        <th class="px-5 py-3">Total HPP Komponen</th>
                        <th class="px-5 py-3">Petugas</th>
                        <th class="px-5 py-3">Tanggal</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($transactions as $tx)

                        <tr>
                            <td class="px-5 py-4 font-mono text-xs">
                                {{ $tx->transaction_number }}
                            </td>

                            <td class="px-5 py-4">
                                <strong>{{ $tx->product_sku_snapshot }}</strong>
                                <span class="block text-xs text-slate-500">
                                    {{ $tx->product_name_snapshot }}
                                </span>
                                <span class="block text-xs text-slate-400">
                                    {{ $tx->product_brand_snapshot ?: 'Tanpa Brand' }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-xs">
                                @foreach($tx->items as $component)
                                    <div class="mb-1">
                                        <strong>{{ $component->sku_snapshot }}</strong>
                                        <span class="text-slate-500">
                                            {{ $component->quantity }} {{ $component->unit }}
                                        </span>
                                        <span class="block text-slate-400">
                                            {{ $component->brand_snapshot ?: 'Tanpa Brand' }}
                                        </span>
                                    </div>
                                @endforeach
                            </td>

                            <td class="px-5 py-4 font-semibold">
                                {{ number_format($tx->quantity) }} {{ $tx->unit }}
                            </td>

                            <td class="px-5 py-4">
                                Rp {{ number_format($tx->total_component_cost, 0, ',', '.') }}
                            </td>

                            <td class="px-5 py-4 text-xs">
                                {{ $tx->creator?->name ?? 'Sistem' }}
                            </td>

                            <td class="px-5 py-4 text-xs text-slate-500">
                                {{ $tx->created_at?->format('d/m/Y H:i') }}
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="text-center py-10 text-slate-400">
                                Belum ada transaksi assembly.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="px-5 py-4">
            {{ $transactions->links() }}
        </div>

    </section>

</div>

@endsection