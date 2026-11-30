@extends('layouts.app')

@section('title', "Detail Brand {$brand->name} - Logistics Hub")
@section('page-title', 'Detail & Pengaturan Brand')

@section('content')
    @if (session('success'))
        <div class="mb-6 flex items-center gap-3 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-medium text-emerald-800">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
            <ul class="list-disc list-inside text-xs space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Breadcrumb & Header Brand -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <a href="{{ route('brands.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 hover:text-indigo-500 mb-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                <span>Kembali ke Daftar Brand</span>
            </a>
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="px-2.5 py-1 rounded-lg bg-slate-900 text-white font-mono text-xs font-semibold">{{ $brand->brand_code }}</span>
                <h2 class="text-xl font-bold text-slate-900">{{ $brand->name }}</h2>
                @if ($brand->status === 'Aktif')
                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">Aktif</span>
                @else
                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600">Nonaktif</span>
                @endif
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Perusahaan: <strong>{{ $brand->company_name ?: '-' }}</strong> &bull;
                Negara Asal: <strong>{{ $brand->origin_country }}</strong> &bull;
                PIC: <strong>{{ $brand->pic_name ?: '-' }} ({{ $brand->pic_Contact ?: '-' }})</strong>
            </p>
        </div>

        <!-- Tombol Jadikan Brand Aktif di Sidebar -->
        <div class="flex items-center gap-2">
            <form action="{{ route('brand.switch') }}" method="POST">
                @csrf
                <input type="hidden" name="brand" value="{{ $brand->name }}">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold border border-indigo-200 transition cursor-pointer">
                    🏷️ Fokuskan Sidebar ke Brand Ini
                </button>
            </form>
        </div>
    </div>

    <!-- 4 Kartu Statistik Brand -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total SKU Brand Ini</p>
            <p class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($stats['total_sku']) }} <span class="text-xs font-normal text-slate-500">SKU</span></p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Stok Fisik</p>
            <p class="text-2xl font-bold text-indigo-600 mt-1">{{ number_format($stats['total_units']) }} <span class="text-xs font-normal text-slate-500">Unit</span></p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Nilai Aset (HPP)</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">Rp {{ number_format($stats['total_asset_value'], 0, ',', '.') }}</p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">SKU Stok Menipis</p>
            <p class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($stats['low_stock_count']) }} <span class="text-xs font-normal text-slate-500">SKU</span></p>
        </div>
    </div>

    <!-- Grid: Form Ubah Data Brand (Kiri) & Daftar SKU Brand (Kanan) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Form Edit Data Brand -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                <h3 class="font-bold text-slate-900">Ubah Informasi Brand</h3>
                <p class="text-xs text-slate-500">Jika Nama Brand diubah, seluruh SKU di bawah brand ini otomatis ikut diperbarui.</p>
            </div>

            <form action="{{ route('brands.update', $brand) }}" method="POST" class="p-6 space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Brand</label>
                        <input type="text" name="brand_code" value="{{ old('brand_code', $brand->brand_code) }}" required
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm font-mono focus:bg-white focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                        <select name="status" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
                            <option value="Aktif" @selected(old('status', $brand->status) === 'Aktif')>Aktif</option>
                            <option value="Nonaktif" @selected(old('status', $brand->status) === 'Nonaktif')>Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Brand</label>
                    <input type="text" name="name" value="{{ old('name', $brand->name) }}" required
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm font-semibold focus:bg-white focus:border-indigo-500 focus:outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Perusahaan</label>
                        <input type="text" name="company_name" value="{{ old('company_name', $brand->company_name) }}"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Negara Asal</label>
                        <input type="text" name="origin_country" value="{{ old('origin_country', $brand->origin_country) }}"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama PIC</label>
                        <input type="text" name="pic_name" value="{{ old('pic_name', $brand->pic_name) }}"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kontak / Telepon PIC</label>
                        <input type="text" name="pic_Contact" value="{{ old('pic_Contact', $brand->pic_Contact) }}"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email Resmi</label>
                    <input type="email" name="email" value="{{ old('email', $brand->email) }}"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi / Catatan Brand</label>
                    <textarea name="description" rows="3"
                              class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">{{ old('description', $brand->description) }}</textarea>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-500 transition shadow-sm cursor-pointer">
                    Simpan Perubahan Brand
                </button>
            </form>
        </div>

        <!-- Daftar SKU di Bawah Brand Ini -->
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden flex flex-col">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-slate-900">Daftar Barang SKU — Brand {{ $brand->name }}</h3>
                    <p class="text-xs text-slate-500">Seluruh item inventaris yang terhubung dengan brand ini</p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-semibold">
                    {{ $items->count() }} SKU
                </span>
            </div>

            <div class="overflow-x-auto flex-1">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50/70 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200">
                            <th class="py-3 px-4 font-semibold">Kode SKU</th>
                            <th class="py-3 px-4 font-semibold">Nama Barang</th>
                            <th class="py-3 px-4 font-semibold">Rak</th>
                            <th class="py-3 px-4 font-semibold text-right">Stok</th>
                            <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse ($items as $sku)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3 px-4 font-mono font-semibold text-slate-700">{{ $sku->sku_code }}</td>
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-slate-900">{{ $sku->name }}</div>
                                    <div class="text-slate-400">{{ $sku->category_label }}</div>
                                </td>
                                <td class="py-3 px-4 text-slate-600">{{ $sku->rack_location }}</td>
                                <td class="py-3 px-4 text-right font-semibold text-slate-800">
                                    {{ number_format($sku->stock) }} {{ $sku->unit }}
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <a href="{{ route('stok.show', $sku) }}" class="text-indigo-600 hover:underline font-semibold">
                                        Detail SKU &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 px-4 text-center text-slate-400">
                                    Belum ada SKU untuk brand <strong>{{ $brand->name }}</strong>. Anda dapat menambahkannya melalui menu <strong>Stok &amp; Inventaris</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
