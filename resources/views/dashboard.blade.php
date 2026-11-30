@extends('layouts.app')

@section('title', 'Dashboard Gudang')
@section('page-title', 'Ringkasan Operasional Gudang')

@section('content')

<div class="space-y-6">

    {{-- HEADER DAN FILTER TANGGAL --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">

        <div>
            <h2 class="text-lg font-bold text-slate-900">
                Dashboard Operasional
            </h2>

            <p class="text-sm text-slate-500 mt-1">
                Pantau kondisi inventaris dan aktivitas gudang secara langsung.
            </p>

            <p class="text-xs text-indigo-600 font-semibold mt-2">
                Brand aktif:
                {{ $activeBrand ?: 'Semua Brand' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">

            <form action="{{ route('dashboard') }}"
                  method="GET"
                  class="flex items-center gap-2">

                <input type="date"
                       name="date"
                       value="{{ $dateString }}"
                       required
                       class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-indigo-500 focus:outline-none">

                <button type="submit"
                        class="px-4 py-2.5 rounded-xl bg-white border border-slate-200 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Terapkan
                </button>

            </form>

            <a href="{{ route('dashboard.export', ['date' => $dateString]) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-500 transition">

                <svg class="w-4 h-4" fill="none" stroke="currentColor"
                     stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M12 3v12m0 0 4-4m-4 4-4-4m-3 7v2a2 2 0 002 2h10a2 2 0 002-2v-2"/>
                </svg>

                Export CSV

            </a>

        </div>

    </div>


    {{-- QUICK ACTIONS --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">

        <a href="{{ route('barang-masuk') }}"
           class="flex items-center gap-3 bg-white border border-slate-200 rounded-xl p-4 hover:border-indigo-300 hover:shadow-sm transition">

            <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">

                <svg class="w-5 h-5" fill="none" stroke="currentColor"
                     stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M12 19V5m-7 7 7-7 7 7"/>
                </svg>

            </span>

            <span>
                <strong class="block text-sm text-slate-900">
                    Catat Barang Masuk
                </strong>
                <span class="text-xs text-slate-500">
                    Input penerimaan barang
                </span>
            </span>

        </a>

        <a href="{{ route('barang-keluar') }}"
           class="flex items-center gap-3 bg-white border border-slate-200 rounded-xl p-4 hover:border-indigo-300 hover:shadow-sm transition">

            <span class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">

                <svg class="w-5 h-5" fill="none" stroke="currentColor"
                     stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M12 5v14m7-7-7 7-7-7"/>
                </svg>

            </span>

            <span>
                <strong class="block text-sm text-slate-900">
                    Catat Barang Keluar
                </strong>
                <span class="text-xs text-slate-500">
                    Input pengeluaran barang
                </span>
            </span>

        </a>

        <a href="{{ route('stok') }}"
           class="flex items-center gap-3 bg-white border border-slate-200 rounded-xl p-4 hover:border-indigo-300 hover:shadow-sm transition">

            <span class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">

                <svg class="w-5 h-5" fill="none" stroke="currentColor"
                     stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M4 7h16M4 12h16M4 17h16"/>
                </svg>

            </span>

            <span>
                <strong class="block text-sm text-slate-900">
                    Kelola Inventaris
                </strong>
                <span class="text-xs text-slate-500">
                    Lihat seluruh SKU
                </span>
            </span>

        </a>

    </div>


    {{-- STATISTIK UTAMA --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">

        {{-- TOTAL SKU --}}
        <a href="{{ route('stok') }}"
           class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs hover:shadow-sm transition">

            <div class="flex items-center justify-between mb-3">

                <span class="text-sm font-medium text-slate-500">
                    Total SKU Barang
                </span>

                <span class="p-2 rounded-lg bg-indigo-50 text-indigo-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor"
                         stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M20 7l-8-4-8 4m16 0-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </span>

            </div>

            <p class="text-3xl font-bold text-slate-900 tabular-nums">
                {{ number_format($stats['total_sku']) }}
            </p>

            <p class="text-xs text-slate-500 mt-2">
                Seluruh SKU pada brand aktif
            </p>

        </a>


        {{-- INBOUND --}}
        <a href="{{ route('barang-masuk') }}"
           class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs hover:shadow-sm transition">

            <div class="flex items-center justify-between mb-3">

                <span class="text-sm font-medium text-slate-500">
                    Barang Masuk
                </span>

                <span class="p-2 rounded-lg bg-emerald-50 text-emerald-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor"
                         stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M19 14l-7 7m0 0-7-7m7 7V3"/>
                    </svg>
                </span>

            </div>

            <p class="text-3xl font-bold text-slate-900 tabular-nums">
                {{ number_format($stats['inbound_quantity']) }}
            </p>

            <p class="text-xs text-emerald-600 font-medium mt-2">
                {{ number_format($stats['inbound_count']) }} transaksi selesai
            </p>

        </a>


        {{-- OUTBOUND --}}
        <a href="{{ route('barang-keluar') }}"
           class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs hover:shadow-sm transition">

            <div class="flex items-center justify-between mb-3">

                <span class="text-sm font-medium text-slate-500">
                    Barang Keluar
                </span>

                <span class="p-2 rounded-lg bg-amber-50 text-amber-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor"
                         stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M5 10l7-7m0 0 7 7m-7-7v18"/>
                    </svg>
                </span>

            </div>

            <p class="text-3xl font-bold text-slate-900 tabular-nums">
                {{ number_format($stats['outbound_quantity']) }}
            </p>

            <p class="text-xs text-amber-600 font-medium mt-2">
                {{ number_format($stats['outbound_count']) }} transaksi diposting
            </p>

        </a>


        {{-- SHIPMENT --}}
        <a href="{{ route('pengiriman') }}"
           class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs hover:shadow-sm transition">

            <div class="flex items-center justify-between mb-3">

                <span class="text-sm font-medium text-slate-500">
                    Pengiriman Aktif
                </span>

                <span class="p-2 rounded-lg bg-sky-50 text-sky-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor"
                         stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M3 7h13v10H3zM16 10h3l3 3v4h-6zM7 20a2 2 0 100-4 2 2 0 000 4zm12 0a2 2 0 100-4 2 2 0 000 4z"/>
                    </svg>
                </span>

            </div>

            <p class="text-3xl font-bold text-slate-900 tabular-nums">
                {{ number_format($stats['active_shipments']) }}
            </p>

            <p class="text-xs text-sky-600 font-medium mt-2">
                Pengiriman dalam perjalanan
            </p>

        </a>

    </div>


    {{-- STATISTIK STOK --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">

        <div class="bg-white rounded-2xl border border-slate-200/80 p-5">
            <p class="text-xs uppercase tracking-wider font-semibold text-slate-400">
                Total Kuantitas Stok
            </p>
            <p class="text-2xl font-bold text-slate-900 mt-2">
                {{ number_format($stats['total_units']) }}
            </p>
            <p class="text-xs text-slate-500 mt-1">
                Gabungan jumlah unit sesuai satuan SKU
            </p>
        </div>

        <a href="{{ route('stok', ['status' => 'menipis']) }}"
           class="bg-white rounded-2xl border border-slate-200/80 p-5 hover:border-amber-300 transition">
            <p class="text-xs uppercase tracking-wider font-semibold text-slate-400">
                Stok Menipis
            </p>
            <p class="text-2xl font-bold text-amber-600 mt-2">
                {{ number_format($stats['low_stock']) }}
            </p>
            <p class="text-xs text-slate-500 mt-1">
                SKU di bawah batas minimum
            </p>
        </a>

        <a href="{{ route('stok', ['status' => 'habis']) }}"
           class="bg-white rounded-2xl border border-slate-200/80 p-5 hover:border-rose-300 transition">
            <p class="text-xs uppercase tracking-wider font-semibold text-slate-400">
                Stok Habis
            </p>
            <p class="text-2xl font-bold text-rose-600 mt-2">
                {{ number_format($stats['out_of_stock']) }}
            </p>
            <p class="text-xs text-slate-500 mt-1">
                SKU dengan saldo nol
            </p>
        </a>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-5">
            <p class="text-xs uppercase tracking-wider font-semibold text-slate-400">
                Nilai Persediaan
            </p>
            <p class="text-xl font-bold text-indigo-600 mt-2">
                Rp {{ number_format($stats['inventory_value'], 0, ',', '.') }}
            </p>
            <p class="text-xs text-slate-500 mt-1">
                Berdasarkan stok dikalikan HPP
            </p>
        </div>

    </div>


    {{-- GRAFIK PERGERAKAN STOK --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">

        <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">

            <div>
                <h2 class="font-bold text-slate-900">
                    Pergerakan Barang Masuk dan Keluar
                </h2>

                <p class="text-xs text-slate-500 mt-1">
                    Rekap tujuh hari sampai {{ $date->translatedFormat('d F Y') }}
                </p>
            </div>

            <div class="flex items-center gap-4 text-xs">

                <span class="flex items-center gap-1.5 text-emerald-700">
                    <span class="w-2.5 h-2.5 rounded-sm bg-emerald-500"></span>
                    Masuk
                </span>

                <span class="flex items-center gap-1.5 text-amber-700">
                    <span class="w-2.5 h-2.5 rounded-sm bg-amber-500"></span>
                    Keluar
                </span>

            </div>

        </div>

        <div class="p-6">

            <div class="grid grid-cols-7 gap-2 sm:gap-5 items-end h-56">

                @foreach($chart as $day)

                    <div class="flex flex-col items-center justify-end h-full gap-2">

                        <div class="flex items-end justify-center gap-1 h-40 w-full">

                            <div class="w-3 sm:w-5 bg-emerald-500 rounded-t-md transition-all"
                                 title="Masuk: {{ $day['inbound'] }}"
                                 style="height: {{ max(3, ($day['inbound'] / $chartMax) * 100) }}%">
                            </div>

                            <div class="w-3 sm:w-5 bg-amber-500 rounded-t-md transition-all"
                                 title="Keluar: {{ $day['outbound'] }}"
                                 style="height: {{ max(3, ($day['outbound'] / $chartMax) * 100) }}%">
                            </div>

                        </div>

                        <span class="text-[10px] sm:text-xs text-slate-500">
                            {{ $day['label'] }}
                        </span>

                    </div>

                @endforeach

            </div>

            <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4">

                <div class="rounded-xl bg-emerald-50 p-4">
                    <p class="text-xs text-emerald-700">Total barang masuk selama periode grafik</p>
                    <p class="text-xl font-bold text-emerald-800 mt-1">
                        {{ number_format($chart->sum('inbound')) }}
                    </p>
                </div>

                <div class="rounded-xl bg-amber-50 p-4">
                    <p class="text-xs text-amber-700">Total barang keluar selama periode grafik</p>
                    <p class="text-xl font-bold text-amber-800 mt-1">
                        {{ number_format($chart->sum('outbound')) }}
                    </p>
                </div>

            </div>

        </div>

    </div>


    {{-- STOK MENIPIS --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">

        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">

            <div>
                <h2 class="font-bold text-slate-900">
                    Peringatan Stok Minimum
                </h2>

                <p class="text-xs text-slate-500 mt-1">
                    SKU yang perlu mendapatkan perhatian.
                </p>
            </div>

            <a href="{{ route('stok', ['status' => 'menipis']) }}"
               class="text-xs font-semibold text-indigo-600 hover:text-indigo-500">
                Lihat Inventaris
            </a>

        </div>

        <div class="overflow-x-auto">

            <table class="w-full text-left">

                <thead>
                    <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200">
                        <th class="px-5 py-3">SKU</th>
                        <th class="px-5 py-3">Nama Barang</th>
                        <th class="px-5 py-3">Brand</th>
                        <th class="px-5 py-3">Stok</th>
                        <th class="px-5 py-3">Minimum</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100 text-sm">

                    @forelse($lowStockItems as $item)

                        <tr class="hover:bg-slate-50/80">

                            <td class="px-5 py-3 font-mono text-xs font-semibold">
                                {{ $item->sku_code }}
                            </td>

                            <td class="px-5 py-3">
                                <a href="{{ route('stok.show', $item) }}"
                                   class="font-medium text-slate-900 hover:text-indigo-600">
                                    {{ $item->name }}
                                </a>
                            </td>

                            <td class="px-5 py-3 text-xs text-slate-500">
                                {{ $item->brand ?: '-' }}
                            </td>

                            <td class="px-5 py-3 font-bold text-amber-600">
                                {{ number_format($item->stock) }} {{ $item->unit }}
                            </td>

                            <td class="px-5 py-3 text-slate-600">
                                {{ number_format($item->min_stock) }} {{ $item->unit }}
                            </td>

                            <td class="px-5 py-3">

                                @if($item->stock <= 0)
                                    <span class="px-2 py-1 rounded-full text-xs bg-rose-50 text-rose-700">
                                        Habis
                                    </span>
                                @else
                                    <span class="px-2 py-1 rounded-full text-xs bg-amber-50 text-amber-700">
                                        Menipis
                                    </span>
                                @endif

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-400">
                                Tidak ada SKU dengan stok menipis.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>


    {{-- APPROVAL --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">

        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">

            <div>
                <h2 class="font-bold text-slate-900">
                    Approval dan Tindakan Tertunda
                </h2>

                <p class="text-xs text-slate-500 mt-1">
                    Pengajuan yang masih memerlukan pemeriksaan atau persetujuan.
                </p>
            </div>

            <span class="px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 text-xs font-bold">
                {{ number_format($pendingApprovals['total']) }} tertunda
            </span>

        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 p-5">

            <a href="{{ route('scrap.index') }}"
               class="rounded-xl border border-slate-200 p-4 hover:border-indigo-300 transition">

                <div class="flex justify-between items-center">
                    <span class="text-xs font-semibold text-slate-500">
                        Scrap
                    </span>
                    <span class="text-amber-600">
    <svg class="w-5 h-5" fill="none" stroke="currentColor"
         stroke-width="2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round"
              d="M12 9v4m0 4h.01M10.3 3.8 2.7 17a2 2 0 0 0 1.7 3h15.2a2 2 0 0 0 1.7-3L13.7 3.8a2 2 0 0 0-3.4 0z"/>
    </svg>
</span>
                    <span class="text-amber-600">
                        {{ $pendingApprovals['scrap'] }}
                    </span>
                </div>

                <p class="text-sm font-semibold text-slate-900 mt-2">
                    Menunggu Approval
                </p>

            </a>

            <a href="{{ route('returns.index') }}"
               class="rounded-xl border border-slate-200 p-4 hover:border-indigo-300 transition">

                <p class="text-xs font-semibold text-slate-500">
                    Customer Return
                </p>

                <p class="text-2xl font-bold text-amber-600 mt-2">
                    {{ $pendingApprovals['customer_return'] }}
                </p>

                <p class="text-xs text-slate-500 mt-1">
                    Menunggu inspeksi
                </p>

            </a>

            <a href="{{ route('returns.index') }}"
               class="rounded-xl border border-slate-200 p-4 hover:border-indigo-300 transition">

                <p class="text-xs font-semibold text-slate-500">
                    Supplier Return
                </p>

                <p class="text-2xl font-bold text-indigo-600 mt-2">
                    {{ $pendingApprovals['supplier_return'] }}
                </p>

                <p class="text-xs text-slate-500 mt-1">
                    Menunggu persetujuan
                </p>

            </a>

            <a href="{{ route('returns.index') }}"
               class="rounded-xl border border-slate-200 p-4 hover:border-indigo-300 transition">

                <p class="text-xs font-semibold text-slate-500">
                    Supplier Return
                </p>

                <p class="text-2xl font-bold text-emerald-600 mt-2">
                    {{ $pendingApprovals['supplier_posting'] }}
                </p>

                <p class="text-xs text-slate-500 mt-1">
                    Siap diposting
                </p>

            </a>

        </div>

    </div>


    {{-- STATUS OPERASIONAL --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">

            <div class="px-6 py-4 border-b border-slate-200">
                <h2 class="font-bold text-slate-900">
                    Status Gudang dan Armada
                </h2>
            </div>

            <div class="p-6 space-y-5">

                <div class="flex items-center justify-between">
                    <span class="text-sm text-slate-600">Total Armada</span>
                    <strong class="text-slate-900">
                        {{ number_format($stats['total_fleet']) }}
                    </strong>
                </div>

                <div class="flex items-center justify-between">
                    <span class="text-sm text-slate-600">Standby</span>
                    <strong class="text-emerald-600">
                        {{ number_format($fleetSummary['standby'] ?? 0) }}
                    </strong>
                </div>

                <div class="flex items-center justify-between">
                    <span class="text-sm text-slate-600">Dalam Perjalanan</span>
                    <strong class="text-indigo-600">
                        {{ number_format($fleetSummary['dalam_perjalanan'] ?? 0) }}
                    </strong>
                </div>

                <div class="flex items-center justify-between">
                    <span class="text-sm text-slate-600">Dalam Perawatan</span>
                    <strong class="text-rose-600">
                        {{ number_format($fleetSummary['perawatan'] ?? 0) }}
                    </strong>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-between text-xs">
                    <span class="text-slate-500">Inbound menunggu QC</span>
                    <strong>{{ number_format($stats['pending_inbound']) }}</strong>
                </div>

                <div class="flex justify-between text-xs">
                    <span class="text-slate-500">Outbound menunggu proses</span>
                    <strong>{{ number_format($stats['pending_outbound']) }}</strong>
                </div>

                <a href="{{ route('pengiriman') }}"
                   class="inline-flex text-xs font-semibold text-indigo-600 hover:text-indigo-500">
                    Kelola Pengiriman dan Armada &rarr;
                </a>

            </div>

        </div>


        {{-- ACTIVITY LOG --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">

            <div class="px-6 py-4 border-b border-slate-200">
                <h2 class="font-bold text-slate-900">
                    Aktivitas Pengguna Terbaru
                </h2>
                <p class="text-xs text-slate-500 mt-1">
                    Riwayat aktivitas yang tercatat dalam sistem.
                </p>
            </div>

            <div class="divide-y divide-slate-100">

                @forelse($activities as $activity)

                    <div class="px-5 py-4 flex gap-3">

                        <span class="w-2 h-2 mt-1.5 rounded-full shrink-0
                            {{ $activity->type === 'success' ? 'bg-emerald-500' : ($activity->type === 'warning' ? 'bg-amber-500' : 'bg-indigo-500') }}">
                        </span>

                        <div class="min-w-0 flex-1">

                            <p class="text-sm font-semibold text-slate-800">
                                {{ $activity->title }}
                            </p>

                            <p class="text-xs text-slate-500 mt-1">
                                {{ $activity->description }}
                            </p>

                            <div class="flex items-center justify-between mt-2">

                                <span class="text-[11px] text-slate-400">
                                    {{ $activity->actor_name ?? 'Sistem' }}
                                </span>

                                <span class="text-[11px] text-slate-400">
                                    {{ $activity->created_at?->format('d/m/Y H:i') }}
                                </span>

                            </div>

                        </div>

                    </div>

                @empty

                    <div class="py-10 text-center text-sm text-slate-400">
                        Belum ada aktivitas pengguna.
                    </div>

                @endforelse

            </div>

        </div>

    </div>


    {{-- RIWAYAT PERGERAKAN STOK --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">

        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">

            <div>
                <h2 class="font-bold text-slate-900">
                    Aktivitas Keluar dan Masuk Terbaru
                </h2>

                <p class="text-xs text-slate-500 mt-1">
                    Gabungan transaksi gudang dan pergerakan stok terbaru.
                </p>
            </div>

            <a href="{{ route('stok') }}"
               class="text-xs font-semibold text-indigo-600 hover:text-indigo-500">
                Lihat Inventaris &rarr;
            </a>

        </div>

        <div class="overflow-x-auto">

            <table class="w-full text-left border-collapse">

                <thead>
                    <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200">
                        <th class="py-3 px-5 font-semibold">No. Referensi</th>
                        <th class="py-3 px-5 font-semibold">Nama Barang</th>
                        <th class="py-3 px-5 font-semibold">Brand</th>
                        <th class="py-3 px-5 font-semibold">Tipe</th>
                        <th class="py-3 px-5 font-semibold">Jumlah</th>
                        <th class="py-3 px-5 font-semibold">Lokasi</th>
                        <th class="py-3 px-5 font-semibold">Status</th>
                        <th class="py-3 px-5 font-semibold">Tanggal</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100 text-xs">

                    @forelse($recentMovements as $movement)

                        <tr class="hover:bg-slate-50/80 transition">

                            <td class="py-3 px-5 font-mono font-semibold text-slate-800">
                                {{ $movement['reference'] }}
                            </td>

                            <td class="py-3 px-5">
                                <span class="font-semibold text-slate-800">
                                    {{ $movement['item'] }}
                                </span>
                                <span class="block text-slate-400 font-mono mt-1">
                                    {{ $movement['sku'] }}
                                </span>
                            </td>

                            <td class="py-3 px-5 text-slate-500">
                                {{ $movement['brand'] }}
                            </td>

                            <td class="py-3 px-5">

                                @if($movement['type'] === 'IN')
                                    <span class="px-2 py-1 rounded-md bg-emerald-50 text-emerald-700 font-semibold">
                                        Masuk
                                    </span>
                                @else
                                    <span class="px-2 py-1 rounded-md bg-amber-50 text-amber-700 font-semibold">
                                        Keluar
                                    </span>
                                @endif

                            </td>

                            <td class="py-3 px-5 font-bold text-slate-800">
                                {{ number_format($movement['quantity']) }}
                                {{ $movement['unit'] }}
                            </td>

                            <td class="py-3 px-5 text-slate-500">
                                {{ $movement['location'] }}
                            </td>

                            <td class="py-3 px-5 text-slate-600">
                                {{ $movement['status'] }}
                            </td>

                            <td class="py-3 px-5 text-slate-500 whitespace-nowrap">
                                {{ $movement['date']?->format('d/m/Y H:i') }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" class="py-10 px-5 text-center text-slate-400">
                                Belum ada transaksi barang masuk atau keluar.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</div>

@endsection