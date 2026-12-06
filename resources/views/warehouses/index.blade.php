
@extends('layouts.app')

@section('title', 'Warehouse Management - Logistics Hub')
@section('page-title', 'Warehouse Management')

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
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h2 class="text-xl font-bold text-slate-900">Daftar Warehouse</h2>
        <p class="text-sm text-slate-500 mt-1">
            Kelola seluruh lokasi gudang dan distribusi inventaris.
        </p>
    </div>

    <button onclick="openWarehouseModal()"
        class="px-4 py-2.5 bg-indigo-600 text-white rounded-xl text-sm font-semibold hover:bg-indigo-500 shadow-sm">
        + Tambah Warehouse
    </button>
</div>

<!-- STATISTIK -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">

    <div class="bg-white rounded-2xl p-5 border border-slate-200">
        <p class="text-xs font-semibold uppercase text-slate-400">Total Warehouse</p>
        <h3 class="text-2xl font-bold text-slate-900 mt-2">
            {{ number_format($summary['total']) }}
        </h3>
        <p class="text-xs text-slate-500 mt-1">Gudang terdaftar</p>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200">
        <p class="text-xs font-semibold uppercase text-slate-400">Warehouse Aktif</p>
        <h3 class="text-2xl font-bold text-emerald-600 mt-2">
            {{ number_format($summary['aktif']) }}
        </h3>
        <p class="text-xs text-slate-500 mt-1">Siap digunakan</p>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200">
        <p class="text-xs font-semibold uppercase text-slate-400">Total SKU</p>
        <h3 class="text-2xl font-bold text-indigo-600 mt-2">
            {{ number_format($summary['total_sku']) }}
        </h3>
        <p class="text-xs text-slate-500 mt-1">Item inventaris</p>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200">
        <p class="text-xs font-semibold uppercase text-slate-400">Total Stok</p>
        <h3 class="text-2xl font-bold text-slate-900 mt-2">
            {{ number_format($summary['total_stock']) }}
        </h3>
        <p class="text-xs text-slate-500 mt-1">
            {{ number_format($summary['total_shipments']) }} pengiriman tercatat
        </p>
    </div>

</div>

<!-- FILTER DAN PENCARIAN -->
<div class="bg-white rounded-2xl border border-slate-200 p-4 mb-5">

    <form method="GET" action="{{ route('warehouses.index') }}"
        class="flex flex-col md:flex-row gap-3">

        <div class="flex-1">
            <input type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Cari kode, nama warehouse, kota, atau PIC..."
                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
        </div>

        <select name="status"
            class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm">
            <option value="">Semua Status</option>
            <option value="Aktif" @selected($status === 'Aktif')>Aktif</option>
            <option value="Nonaktif" @selected($status === 'Nonaktif')>Nonaktif</option>
        </select>

        <button type="submit"
            class="px-5 py-2.5 bg-slate-900 text-white rounded-xl text-sm font-semibold">
            Cari
        </button>

        <a href="{{ route('warehouses.index') }}"
            class="px-5 py-2.5 bg-slate-100 text-slate-600 rounded-xl text-sm font-semibold text-center">
            Reset
        </a>

    </form>
</div>

<!-- TABEL WAREHOUSE -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

    <div class="px-5 py-4 border-b border-slate-100 flex justify-between items-center">
        <div>
            <h3 class="font-bold text-slate-900">Master Data Warehouse</h3>
            <p class="text-xs text-slate-500 mt-1">
                Daftar seluruh gudang yang terdaftar dalam sistem.
            </p>
        </div>
        <span class="text-xs text-slate-500">
            {{ $warehouses->total() }} Warehouse
        </span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm whitespace-nowrap">

            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-4">Warehouse</th>
                    <th class="px-5 py-4">Lokasi</th>
                    <th class="px-5 py-4">PIC</th>
                    <th class="px-5 py-4 text-center">SKU</th>
                    <th class="px-5 py-4 text-center">Total Stok</th>
                    <th class="px-5 py-4 text-center">Pengiriman</th>
                    <th class="px-5 py-4 text-center">Status</th>
                    <th class="px-5 py-4 text-right">Aksi</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">

                @forelse($warehouses as $warehouse)

                    <tr class="hover:bg-slate-50 transition">

                        <td class="px-5 py-4">
                            <div class="font-bold text-slate-900">
                                {{ $warehouse->name }}
                            </div>
                            <div class="text-xs text-slate-500 font-mono mt-1">
                                {{ $warehouse->warehouse_code }}
                            </div>
                            <div class="text-xs text-indigo-600 mt-1">
                                {{ $warehouse->type }}
                            </div>
                        </td>

                        <td class="px-5 py-4">
                            <div class="text-slate-700">
                                {{ $warehouse->city ?: '-' }}
                            </div>
                            <div class="text-xs text-slate-400 max-w-48 truncate">
                                {{ $warehouse->address ?: 'Alamat belum tersedia' }}
                            </div>
                        </td>

                        <td class="px-5 py-4">
                            <div class="text-slate-700">
                                {{ $warehouse->contact_person ?: '-' }}
                            </div>
                            <div class="text-xs text-slate-400">
                                {{ $warehouse->phone ?: '-' }}
                            </div>
                        </td>

                        <td class="px-5 py-4 text-center font-semibold">
                            {{ number_format($warehouse->inventory_items_count) }}
                        </td>

                        <td class="px-5 py-4 text-center font-semibold">
                            {{ number_format($warehouse->total_stock ?? 0) }}
                        </td>

                        <td class="px-5 py-4 text-center">
                            {{ number_format($warehouse->shipments_count) }}
                        </td>

                        <td class="px-5 py-4 text-center">
                            @if($warehouse->status === 'Aktif')
                                <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold">
                                    Aktif
                                </span>
                            @else
                                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-500 text-xs font-semibold">
                                    Nonaktif
                                </span>
                            @endif
                        </td>

                        <td class="px-5 py-4 text-right">
                            <a href="{{ route('warehouses.show', $warehouse) }}"
                                class="inline-flex items-center px-3 py-2 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-semibold hover:bg-indigo-100">
                                Detail →
                            </a>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="8" class="px-5 py-16 text-center">
                            <div class="text-slate-400 text-sm">
                                Belum ada data warehouse.
                            </div>
                            <p class="text-xs text-slate-400 mt-1">
                                Tambahkan warehouse pertama melalui tombol di atas.
                            </p>
                        </td>
                    </tr>

                @endforelse

            </tbody>
        </table>
    </div>

    <div class="p-5 border-t border-slate-100">
        {{ $warehouses->links() }}
    </div>

</div>

<!-- MODAL TAMBAH WAREHOUSE -->
<div id="warehouseModal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">

    <div class="bg-white w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl shadow-2xl">

        <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center sticky top-0 bg-white z-10">
            <div>
                <h3 class="font-bold text-slate-900">Tambah Warehouse</h3>
                <p class="text-xs text-slate-500 mt-1">Masukkan informasi warehouse baru.</p>
            </div>

            <button type="button" onclick="closeWarehouseModal()"
                class="text-slate-400 hover:text-slate-700 text-xl">
                &times;
            </button>
        </div>

        <form action="{{ route('warehouses.store') }}" method="POST" class="p-6 space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Kode Warehouse *
                    </label>
                    <input type="text" name="warehouse_code" required
                        value="{{ old('warehouse_code') }}"
                        placeholder="WH-JKT-02"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm uppercase">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Nama Warehouse *
                    </label>
                    <input type="text" name="name" required
                        value="{{ old('name') }}"
                        placeholder="Gudang Jakarta"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Tipe Warehouse *
                    </label>
                    <select name="type" required
                        class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                        <option value="Gudang Utama">Gudang Utama</option>
                        <option value="Gudang Cabang">Gudang Cabang</option>
                        <option value="Gudang Transit">Gudang Transit</option>
                        <option value="Gudang Distribusi">Gudang Distribusi</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Kota
                    </label>
                    <input type="text" name="city"
                        value="{{ old('city') }}"
                        placeholder="Jakarta"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Nama PIC
                    </label>
                    <input type="text" name="contact_person"
                        value="{{ old('contact_person') }}"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Nomor Telepon
                    </label>
                    <input type="text" name="phone"
                        value="{{ old('phone') }}"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Email
                    </label>
                    <input type="email" name="email"
                        value="{{ old('email') }}"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Kapasitas (Unit)
                    </label>
                    <input type="number" name="capacity" min="1"
                        value="{{ old('capacity') }}"
                        placeholder="Contoh: 10000"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                </div>

            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                    Alamat
                </label>
                <textarea name="address" rows="2"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">{{ old('address') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                    Deskripsi
                </label>
                <textarea name="description" rows="2"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">{{ old('description') }}</textarea>
            </div>

            <input type="hidden" name="status" value="Aktif">

            <div class="flex justify-end gap-2 pt-4 border-t border-slate-100">
                <button type="button" onclick="closeWarehouseModal()"
                    class="px-4 py-2 rounded-xl border border-slate-200 text-sm text-slate-600">
                    Batal
                </button>

                <button type="submit"
                    class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-500">
                    Simpan Warehouse
                </button>
            </div>

        </form>
    </div>
</div>

<script>
    function openWarehouseModal() {
        const modal = document.getElementById('warehouseModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeWarehouseModal() {
        const modal = document.getElementById('warehouseModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    @if($errors->any() && old('warehouse_code'))
        openWarehouseModal();
    @endif
</script>

@endsection
