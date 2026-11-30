@extends('layouts.app')

@section('title', 'Manajemen Brand - Logistics Hub')
@section('page-title', 'Administrator Access — Manajemen Brand')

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
            <p class="font-semibold mb-1">Gagal menyimpan data Brand:</p>
            <ul class="list-disc list-inside text-xs space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Header & Tombol Tambah Brand -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">Kelola master data Brand prinsipal, informasi PIC, serta pantau jumlah SKU dan stok per Brand.</p>
        </div>
        <div>
            <button
                type="button"
                onclick="openCreateBrandModal()"
                class="px-4 py-2.5 bg-indigo-600 rounded-xl text-sm font-semibold text-white hover:bg-indigo-500 transition shadow-sm inline-flex items-center gap-2 cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Brand Baru</span>
            </button>
        </div>
    </div>

    <!-- 3 Kartu Ringkasan Brand -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-6">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Brand Terdaftar</p>
                <p class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($summary['total']) }} <span class="text-xs font-normal text-slate-500">Brand</span></p>
            </div>
            <span class="p-3 rounded-xl bg-indigo-50 text-indigo-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                </svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Brand Aktif</p>
                <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($summary['aktif']) }} <span class="text-xs font-normal text-slate-500">Brand</span></p>
            </div>
            <span class="p-3 rounded-xl bg-emerald-50 text-emerald-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Brand Nonaktif</p>
                <p class="text-2xl font-bold text-slate-500 mt-1">{{ number_format($summary['nonaktif']) }} <span class="text-xs font-normal text-slate-400">Brand</span></p>
            </div>
            <span class="p-3 rounded-xl bg-slate-100 text-slate-500">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                </svg>
            </span>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <form method="GET" action="{{ route('brands.index') }}" class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-4 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-7 relative">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari nama brand, kode brand, nama PT prinsipal, atau PIC..."
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 pl-9 pr-4 py-2 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>

            <div class="md:col-span-3">
                <select name="status" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 focus:bg-white focus:border-indigo-500 focus:outline-none">
                    <option value="">Semua Status</option>
                    <option value="Aktif" @selected($status === 'Aktif')>Aktif</option>
                    <option value="Nonaktif" @selected($status === 'Nonaktif')>Nonaktif</option>
                </select>
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition cursor-pointer">
                    Filter
                </button>
                @if ($search !== '' || $status !== '')
                    <a href="{{ route('brands.index') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-600 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </div>
        </div>
    </form>

    <!-- Tabel List Brand -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="font-bold text-slate-900">Daftar Master Brand</h2>
            <span class="text-xs text-slate-500">Menampilkan {{ $brands->firstItem() ?? 0 }}–{{ $brands->lastItem() ?? 0 }} dari {{ $brands->total() }} Brand</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200">
                        <th class="py-3 px-6 font-semibold">Kode Brand</th>
                        <th class="py-3 px-6 font-semibold">Nama Brand &amp; Perusahaan</th>
                        <th class="py-3 px-6 font-semibold">PIC / Kontak</th>
                        <th class="py-3 px-6 font-semibold text-center">Jumlah SKU</th>
                        <th class="py-3 px-6 font-semibold text-right">Total Stok Unit</th>
                        <th class="py-3 px-6 font-semibold text-center">Status</th>
                        <th class="py-3 px-6 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($brands as $brand)
                        @php
                            $bStat = $skuStats[$brand->name] ?? ['total_sku' => 0, 'total_stock' => 0];
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-6 font-mono text-xs font-semibold text-indigo-600">
                                <a href="{{ route('brands.show', $brand) }}" class="hover:underline">
                                    {{ $brand->brand_code }}
                                </a>
                            </td>
                            <td class="py-3.5 px-6">
                                <a href="{{ route('brands.show', $brand) }}" class="font-bold text-slate-900 hover:text-indigo-600 transition">
                                    {{ $brand->name }}
                                </a>
                                <div class="text-xs text-slate-400">
                                    {{ $brand->company_name ?: 'Perusahaan belum diisi' }} &bull; {{ $brand->origin_country }}
                                </div>
                            </td>
                            <td class="py-3.5 px-6 text-xs text-slate-600">
                                <div class="font-medium text-slate-800">{{ $brand->pic_name ?: '-' }}</div>
                                <div class="text-slate-400">{{ $brand->pic_Contact ?: ($brand->email ?: '-') }}</div>
                            </td>
                            <td class="py-3.5 px-6 text-center">
                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-semibold text-xs">
                                    {{ number_format($bStat['total_sku']) }} SKU
                                </span>
                            </td>
                            <td class="py-3.5 px-6 text-right font-semibold text-slate-800">
                                {{ number_format($bStat['total_stock']) }} Unit
                            </td>
                            <td class="py-3.5 px-6 text-center">
                                @if ($brand->status === 'Aktif')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                <a
                                    href="{{ route('brands.show', $brand) }}"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-indigo-50 text-xs font-semibold text-indigo-600 hover:bg-indigo-100 transition"
                                >
                                    <span>Detail &amp; Edit</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 px-6 text-center text-sm text-slate-400">
                                Belum ada data Brand yang terdaftar. Klik <strong>Tambah Brand Baru</strong> untuk membuat data.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($brands->hasPages())
            <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200">
                {{ $brands->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL TAMBAH BRAND BARU -->
    <div id="createBrandModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">
        <div class="w-full max-w-lg rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-slate-900">Tambah Brand Baru</h3>
                    <p class="text-[11px] text-slate-500">Daftarkan brand baru agar otomatis muncul di pemilih Brand Sidebar dan SKU.</p>
                </div>
                <button type="button" onclick="closeCreateBrandModal()" class="text-slate-400 hover:text-slate-700 cursor-pointer">&times;</button>
            </div>

            <form action="{{ route('brands.store') }}" method="POST" class="p-6 space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Brand</label>
                        <input
                            type="text"
                            id="newBrandName"
                            name="name"
                            required
                            oninput="autoGenerateBrandCode()"
                            placeholder="Contoh: Unilever / Samsung"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none"
                        >
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-semibold text-slate-700">Kode Brand (Otomatis)</label>
                            <button type="button" onclick="autoGenerateBrandCode()" class="text-[11px] font-semibold text-indigo-600 hover:underline cursor-pointer">Acak</button>
                        </div>
                        <input
                            type="text"
                            id="newBrandCode"
                            name="brand_code"
                            required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm font-mono focus:bg-white focus:border-indigo-500 focus:outline-none"
                        >
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Perusahaan Prinsipal</label>
                        <input type="text" name="company_name" placeholder="Contoh: PT Unilever Indonesia Tbk" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Negara Asal</label>
                        <input type="text" name="origin_country" value="Indonesia" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama PIC</label>
                        <input type="text" name="pic_name" placeholder="Budi Santoso" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">No. Telepon / WA</label>
                        <input type="text" name="pic_Contact" placeholder="0812xxxx" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Status Brand</label>
                        <select name="status" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
                            <option value="Aktif">Aktif</option>
                            <option value="Nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email Prinsipal / Support</label>
                    <input type="email" name="email" placeholder="partner@brand.co.id" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi / Catatan Penanganan Brand</label>
                    <textarea name="description" rows="2" placeholder="Catatan khusus penyimpanan atau SLA pengiriman brand ini..." class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none"></textarea>
                </div>

                <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                    <button type="button" onclick="closeCreateBrandModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium text-slate-600 hover:bg-slate-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 text-sm font-semibold text-white hover:bg-indigo-500 transition cursor-pointer">
                        Simpan Brand
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function autoGenerateBrandCode() {
            const nameEl = document.getElementById('newBrandName');
            const codeEl = document.getElementById('newBrandCode');
            const raw = (nameEl?.value || 'BRD').replace(/[^a-zA-Z]/g, '').substring(0, 3).toUpperCase().padEnd(3, 'X');
            const rand = Math.floor(100 + Math.random() * 900);
            if (codeEl) {
                codeEl.value = `BRD-${raw}-${rand}`;
            }
        }

        function openCreateBrandModal() {
            autoGenerateBrandCode();
            const modal = document.getElementById('createBrandModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeCreateBrandModal() {
            const modal = document.getElementById('createBrandModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
@endsection
