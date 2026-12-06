
@extends('layouts.app')

@section('title', 'Detail Warehouse - Logistics Hub')
@section('page-title', 'Detail Warehouse')

@section('content')

@if(session('success'))
    <div class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700">
        {{ session('success') }}
    </div>
@endif

@if($errors->any())
    <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
        <ul class="list-disc list-inside">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<!-- HEADER -->
<div class="mb-6">
    <a href="{{ route('warehouses.index') }}"
        class="text-xs font-semibold text-indigo-600 hover:underline">
        ← Kembali ke Daftar Warehouse
    </a>

    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mt-3">

        <div>
            <div class="flex items-center gap-2 flex-wrap">
                <h2 class="text-2xl font-bold text-slate-900">
                    {{ $warehouse->name }}
                </h2>

                @if($warehouse->status === 'Aktif')
                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold">
                        Aktif
                    </span>
                @else
                    <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-500 text-xs font-semibold">
                        Nonaktif
                    </span>
                @endif
            </div>

            <p class="text-sm text-slate-500 mt-1">
                {{ $warehouse->warehouse_code }} · {{ $warehouse->type }}
            </p>
        </div>

        @if($warehouse->warehouse_code !== 'WH-BKS-01')
            <form action="{{ route('warehouses.destroy', $warehouse) }}"
                method="POST"
                onsubmit="return confirm('Yakin ingin menghapus warehouse ini?')">

                @csrf
                @method('DELETE')

                <button type="submit"
                    class="px-4 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm font-semibold hover:bg-rose-100">
                    Hapus Warehouse
                </button>
            </form>
        @endif

    </div>
</div>

<!-- STATISTIK -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">

    <div class="bg-white rounded-2xl p-5 border border-slate-200">
        <p class="text-xs font-semibold uppercase text-slate-400">Total SKU</p>
        <h3 class="text-2xl font-bold text-slate-900 mt-2">
            {{ number_format($stats['total_sku']) }}
        </h3>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200">
        <p class="text-xs font-semibold uppercase text-slate-400">Total Stok</p>
        <h3 class="text-2xl font-bold text-indigo-600 mt-2">
            {{ number_format($stats['total_stock']) }}
        </h3>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200">
        <p class="text-xs font-semibold uppercase text-slate-400">Total Pengiriman</p>
        <h3 class="text-2xl font-bold text-slate-900 mt-2">
            {{ number_format($stats['total_shipments']) }}
        </h3>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200">
        <p class="text-xs font-semibold uppercase text-slate-400">Stok Menipis</p>
        <h3 class="text-2xl font-bold text-amber-600 mt-2">
            {{ number_format($stats['low_stock_count']) }}
        </h3>
    </div>

</div>

<!-- INFORMASI DAN EDIT -->
<div class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-6">

    <!-- INFORMASI -->
    <div class="xl:col-span-1 bg-white rounded-2xl border border-slate-200 overflow-hidden">

        <div class="px-5 py-4 border-b border-slate-100">
            <h3 class="font-bold text-slate-900">Informasi Warehouse</h3>
            <p class="text-xs text-slate-500 mt-1">Informasi lokasi dan pengelola.</p>
        </div>

        <div class="p-5 space-y-4 text-sm">

            <div>
                <p class="text-xs text-slate-400">Kode Warehouse</p>
                <p class="font-semibold text-slate-800 mt-1 font-mono">
                    {{ $warehouse->warehouse_code }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400">Nama Warehouse</p>
                <p class="font-semibold text-slate-800 mt-1">
                    {{ $warehouse->name }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400">Tipe</p>
                <p class="font-semibold text-slate-800 mt-1">
                    {{ $warehouse->type }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400">Kota</p>
                <p class="font-semibold text-slate-800 mt-1">
                    {{ $warehouse->city ?: '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400">Alamat</p>
                <p class="text-slate-700 mt-1">
                    {{ $warehouse->address ?: '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400">Contact Person</p>
                <p class="font-semibold text-slate-800 mt-1">
                    {{ $warehouse->contact_person ?: '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400">Telepon</p>
                <p class="text-slate-700 mt-1">
                    {{ $warehouse->phone ?: '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400">Email</p>
                <p class="text-slate-700 mt-1">
                    {{ $warehouse->email ?: '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400">Kapasitas</p>
                <p class="font-semibold text-slate-800 mt-1">
                    {{ $warehouse->capacity ? number_format($warehouse->capacity) . ' Unit' : 'Belum ditentukan' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400">Deskripsi</p>
                <p class="text-slate-700 mt-1">
                    {{ $warehouse->description ?: '-' }}
                </p>
            </div>

        </div>
    </div>

    <!-- FORM EDIT -->
    <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 overflow-hidden">

        <div class="px-5 py-4 border-b border-slate-100">
            <h3 class="font-bold text-slate-900">Edit Warehouse</h3>
            <p class="text-xs text-slate-500 mt-1">
                Perbarui informasi warehouse.
            </p>
        </div>

        <form action="{{ route('warehouses.update', $warehouse) }}"
            method="POST"
            class="p-5 space-y-4">

            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Kode Warehouse *
                    </label>
                    <input type="text" name="warehouse_code"
                        value="{{ old('warehouse_code', $warehouse->warehouse_code) }}"
                        required
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm uppercase">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Nama Warehouse *
                    </label>
                    <input type="text" name="name"
                        value="{{ old('name', $warehouse->name) }}"
                        required
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Tipe Warehouse *
                    </label>
                    <select name="type" required
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm">

                        @foreach([
                            'Gudang Utama',
                            'Gudang Cabang',
                            'Gudang Transit',
                            'Gudang Distribusi'
                        ] as $type)

                            <option value="{{ $type }}"
                                @selected(old('type', $warehouse->type) === $type)>
                                {{ $type }}
                            </option>

                        @endforeach

                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Kota
                    </label>
                    <input type="text" name="city"
                        value="{{ old('city', $warehouse->city) }}"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Nama PIC
                    </label>
                    <input type="text" name="contact_person"
                        value="{{ old('contact_person', $warehouse->contact_person) }}"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Nomor Telepon
                    </label>
                    <input type="text" name="phone"
                        value="{{ old('phone', $warehouse->phone) }}"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Email
                    </label>
                    <input type="email" name="email"
                        value="{{ old('email', $warehouse->email) }}"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Kapasitas (Unit)
                    </label>
                    <input type="number" name="capacity" min="1"
                        value="{{ old('capacity', $warehouse->capacity) }}"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm">
                </div>

            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                    Alamat
                </label>
                <textarea name="address" rows="2"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm">{{ old('address', $warehouse->address) }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                    Deskripsi
                </label>
                <textarea name="description" rows="2"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm">{{ old('description', $warehouse->description) }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                    Status Warehouse *
                </label>

                <select name="status" required
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm">

                    <option value="Aktif"
                        @selected(old('status', $warehouse->status) === 'Aktif')>
                        Aktif
                    </option>

                    <option value="Nonaktif"
                        @selected(old('status', $warehouse->status) === 'Nonaktif')>
                        Nonaktif
                    </option>

                </select>
            </div>

            <div class="flex justify-end pt-3 border-t border-slate-100">
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-500">
                    Simpan Perubahan
                </button>
            </div>

        </form>
    </div>

</div>

<!-- DAFTAR BARANG -->
<div class="bg-white rounded-2xl border border-slate-200 overflow-hidden mb-6">

    <div class="px-5 py-4 border-b border-slate-100 flex justify-between items-center">
        <div>
            <h3 class="font-bold text-slate-900">Inventaris Warehouse</h3>
            <p class="text-xs text-slate-500 mt-1">
                Barang yang tersimpan di warehouse ini.
            </p>
        </div>

        <span class="text-xs font-semibold text-indigo-600">
            {{ $stats['total_sku'] }} SKU
        </span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left whitespace-nowrap">

            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3">Kode SKU</th>
                    <th class="px-5 py-3">Nama Barang</th>
                    <th class="px-5 py-3">Brand</th>
                    <th class="px-5 py-3">Lokasi Rak</th>
                    <th class="px-5 py-3 text-right">Stok</th>
                    <th class="px-5 py-3 text-center">Aksi</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">

                @forelse($items as $item)

                    <tr class="hover:bg-slate-50">

                        <td class="px-5 py-3 font-mono text-xs font-semibold">
                            {{ $item->sku_code }}
                        </td>

                        <td class="px-5 py-3">
                            <div class="font-semibold text-slate-800">
                                {{ $item->name }}
                            </div>
                            <div class="text-xs text-slate-400">
                                {{ $item->category }}
                            </div>
                        </td>

                        <td class="px-5 py-3">
                            {{ $item->brand ?: '-' }}
                        </td>

                        <td class="px-5 py-3">
                            {{ $item->rack_location ?: '-' }}
                        </td>

                        <td class="px-5 py-3 text-right font-semibold">
                            {{ number_format($item->stock) }} {{ $item->unit }}
                        </td>

                        <td class="px-5 py-3 text-center">
                            <a href="{{ route('stok.show', $item) }}"
                                class="text-indigo-600 font-semibold text-xs hover:underline">
                                Detail SKU →
                            </a>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-slate-400">
                            Belum ada inventaris pada warehouse ini.
                        </td>
                    </tr>

                @endforelse

            </tbody>
        </table>
    </div>

    <div class="p-4 border-t border-slate-100">
        {{ $items->links() }}
    </div>

</div>

<!-- RIWAYAT PENGIRIMAN -->
<div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">

    <div class="px-5 py-4 border-b border-slate-100">
        <h3 class="font-bold text-slate-900">Riwayat Pengiriman</h3>
        <p class="text-xs text-slate-500 mt-1">
            Seluruh pengiriman yang tercatat berasal dari warehouse ini.
        </p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left whitespace-nowrap">

            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3">Nomor Shipment</th>
                    <th class="px-5 py-3">Tujuan</th>
                    <th class="px-5 py-3">Armada</th>
                    <th class="px-5 py-3">Estimasi Tiba</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Tanggal</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">

                @forelse($shipments as $shipment)

                    <tr class="hover:bg-slate-50">

                        <td class="px-5 py-3 font-mono font-semibold text-xs">
                            {{ $shipment->shipment_number }}
                        </td>

                        <td class="px-5 py-3">
                            {{ $shipment->destination }}
                        </td>

                        <td class="px-5 py-3">
                            {{ $shipment->fleet?->vehicle_name ?? '-' }}
                        </td>

                        <td class="px-5 py-3">
                            {{ $shipment->eta_label }}
                        </td>

                        <td class="px-5 py-3">
                            @if($shipment->status === 'terkirim')
                                <span class="px-2 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold">
                                    Terkirim
                                </span>
                            @else
                                <span class="px-2 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-semibold">
                                    Dalam Perjalanan
                                </span>
                            @endif
                        </td>

                        <td class="px-5 py-3 text-xs text-slate-500">
                            {{ $shipment->created_at?->format('d/m/Y H:i') ?? '-' }}
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-slate-400">
                            Belum ada riwayat pengiriman.
                        </td>
                    </tr>

                @endforelse

            </tbody>
        </table>
    </div>

    <div class="p-4 border-t border-slate-100">
        {{ $shipments->links() }}
    </div>

</div>

@endsection
