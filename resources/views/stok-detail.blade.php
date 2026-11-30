@extends('layouts.app')

@section('title', "Detail {$item->sku_code} - {$item->name}")
@section('page-title', 'Detail Barang & Analisis SKU')

@section('content')
    @php
        $hpp = (float) ($item->hpp ?? 0);
        $sellingPrice = (float) ($item->selling_price ?? 0);
        $profitPerUnit = $sellingPrice - $hpp;
        $marginPercent = $sellingPrice > 0 ? ($profitPerUnit / $sellingPrice) * 100 : 0;
        $totalIn = $movements->where('type', 'IN')->sum('quantity');
        $totalOut = $movements->where('type', 'OUT')->sum('quantity');
        $st = $item->stock_status;
$brandOptions = \App\Models\Brand::where('status', 'Aktif')->orderBy('name')->get();
$brandName = $item->brand ?: 'Tanpa Brand';
    @endphp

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

    <!-- Breadcrumb & Header Produk -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <a href="{{ route('stok') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 hover:text-indigo-500 mb-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                <span>Kembali ke Daftar Stok &amp; Inventaris</span>
            </a>
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="px-2.5 py-1 rounded-lg bg-slate-900 text-white font-mono text-xs font-semibold">{{ $item->sku_code }}</span>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700 text-xs font-bold">
                    🏷️ {{ $brandName }}
                </span>
                <h2 class="text-xl font-bold text-slate-900">{{ $item->name }}</h2>
                @if ($st === 'habis')
                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-rose-50 text-rose-700">Stok Habis</span>
                @elseif ($st === 'menipis')
                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700">Stok Menipis</span>
                @else
                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">Stok Aman</span>
                @endif
            </div>
            <p class="text-xs text-slate-500 mt-1.5">
                Brand: <strong class="text-indigo-600">{{ $brandName }}</strong> &bull;
                Kategori: <strong>{{ $item->category_label }}</strong> &bull;
                Lokasi Rak: <strong>{{ $item->rack_location }}</strong>
                @if ($item->batch_or_note)
                    &bull; Catatan/Batch: <strong>{{ $item->batch_or_note }}</strong>
                @endif
            </p>
        </div>

        <div class="shrink-0">
            <button type="button" onclick="openEditSkuModal()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition cursor-pointer">
                <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                Edit Info &amp; Brand SKU
            </button>
        </div>
    </div>

    <!-- Ringkasan 4 Kartu Utama -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Stok Tersedia</p>
            <p class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($item->stock) }} <span class="text-xs font-normal text-slate-500">{{ $item->unit }}</span></p>
            <p class="text-xs text-slate-500 mt-1">Batas min. stok: {{ number_format($item->min_stock) }} {{ $item->unit }}</p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">HPP / Unit</p>
            <p class="text-2xl font-bold text-slate-900 mt-1">Rp {{ number_format($hpp, 0, ',', '.') }}</p>
            <p class="text-xs text-slate-500 mt-1">Nilai aset stok: Rp {{ number_format($hpp * $item->stock, 0, ',', '.') }}</p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Harga Jual / Unit</p>
            <p class="text-2xl font-bold text-indigo-600 mt-1">Rp {{ number_format($sellingPrice, 0, ',', '.') }}</p>
            <p class="text-xs {{ $profitPerUnit >= 0 ? 'text-emerald-600' : 'text-rose-600' }} font-medium mt-1">
                Margin: Rp {{ number_format($profitPerUnit, 0, ',', '.') }} ({{ number_format($marginPercent, 1) }}%)
            </p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Pergerakan</p>
            <div class="flex items-center gap-4 mt-1.5">
                <div>
                    <span class="text-xs text-slate-400 block">Masuk (In)</span>
                    <span class="text-lg font-bold text-emerald-600">+{{ number_format($totalIn) }}</span>
                </div>
                <div class="h-7 w-px bg-slate-200"></div>
                <div>
                    <span class="text-xs text-slate-400 block">Keluar (Out)</span>
                    <span class="text-lg font-bold text-rose-600">-{{ number_format($totalOut) }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Pengaturan HPP & Harga Jual + Grafik Pergerakan In/Out -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                <h3 class="font-bold text-slate-900">Pengaturan HPP &amp; Harga Jual</h3>
                <p class="text-xs text-slate-500">Atur harga pokok pembelian/produksi dan harga jual per {{ $item->unit }}.</p>
            </div>
            <form action="{{ route('stok.pricing', $item) }}" method="POST" class="p-6 space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="hppInput" class="block text-xs font-semibold text-slate-700 mb-1">Harga Pokok Penjualan / HPP (Rp)</label>
                    <input
                        id="hppInput"
                        name="hpp"
                        type="number"
                        step="0.01"
                        min="0"
                        required
                        value="{{ old('hpp', (int) $hpp) }}"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm font-semibold text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                    >
                    @if ($assemblyTotalHpp > 0)
                        <div class="mt-1.5 flex items-center justify-between text-[11px] text-indigo-700 bg-indigo-50 px-2.5 py-1.5 rounded-lg">
                            <span>Total HPP komponen assembly: <strong>Rp {{ number_format($assemblyTotalHpp, 0, ',', '.') }}</strong></span>
                            <button type="button" onclick="document.getElementById('hppInput').value = '{{ (int) $assemblyTotalHpp }}'; updateMarginPreview();" class="font-bold underline cursor-pointer">
                                Pakai Nilai Ini
                            </button>
                        </div>
                    @endif
                </div>

                <div>
                    <label for="sellingPriceInput" class="block text-xs font-semibold text-slate-700 mb-1">Harga Jual per {{ $item->unit }} (Rp)</label>
                    <input
                        id="sellingPriceInput"
                        name="selling_price"
                        type="number"
                        step="0.01"
                        min="0"
                        required
                        value="{{ old('selling_price', (int) $sellingPrice) }}"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm font-semibold text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                    >
                </div>

                <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5 flex items-center justify-between text-xs">
                    <span class="text-slate-500">Estimasi Laba Kotor / {{ $item->unit }}</span>
                    <span id="marginPreviewText" class="font-bold {{ $profitPerUnit >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                        Rp {{ number_format($profitPerUnit, 0, ',', '.') }} ({{ number_format($marginPercent, 1) }}%)
                    </span>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-500 transition shadow-sm cursor-pointer">
                    Simpan Pengaturan Harga
                </button>
            </form>
        </div>

        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden flex flex-col">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-slate-900">Grafik Pergerakan Stok (In / Out)</h3>
                    <p class="text-xs text-slate-500">Volume barang masuk dan keluar 14 hari terakhir ({{ $item->unit }})</p>
                </div>
                <div class="flex items-center gap-3 text-xs">
                    <span class="inline-flex items-center gap-1.5 font-medium text-emerald-700">
                        <span class="w-2.5 h-2.5 rounded-xs bg-emerald-500"></span> Barang Masuk
                    </span>
                    <span class="inline-flex items-center gap-1.5 font-medium text-rose-700">
                        <span class="w-2.5 h-2.5 rounded-xs bg-rose-500"></span> Barang Keluar
                    </span>
                </div>
            </div>

            <div class="p-6 flex-1 flex flex-col justify-center">
                <div id="inOutChartContainer" class="w-full h-64"></div>
            </div>
        </div>
    </div>

    <!-- Assembly / Bundling Produk -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden mb-6">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h3 class="font-bold text-slate-900">Assembly / Komposisi Produk (Bill of Materials)</h3>
                <p class="text-xs text-slate-500">Hubungkan produk ini dengan komponen/barang lain untuk perakitan atau paket bundling.</p>
            </div>

            @if ($item->assemblyComponents->isNotEmpty())
                <form action="{{ route('stok.assemblies.build', $item) }}" method="POST" class="flex items-center gap-2">
                    @csrf
                    <span class="text-xs text-slate-500">Maks. rakit: <strong>{{ $maxBuildable ?? 0 }}</strong></span>
                    <input
                        type="number"
                        name="build_qty"
                        min="1"
                        max="{{ max(1, (int) ($maxBuildable ?? 1)) }}"
                        value="1"
                        class="w-20 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-900"
                    >
                    <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-500 transition cursor-pointer">
                        Rakit Sekarang
                    </button>
                </form>
            @endif
        </div>

        <div class="p-6 space-y-5">
            <form action="{{ route('stok.assemblies.store', $item) }}" method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-3 bg-slate-50 p-4 rounded-xl border border-slate-200/80">
                @csrf
                <div class="md:col-span-5">
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Pilih Barang Komponen</label>
                    <select name="component_item_id" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800">
                        <option value="">-- Pilih Komponen SKU --</option>
                        @foreach ($availableComponents as $compOption)
                            <option value="{{ $compOption->id }}">
                                {{ $compOption->sku_code }} — {{ $compOption->name }} (Stok: {{ $compOption->stock }} {{ $compOption->unit }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Qty Dibutuhkan</label>
                    <input type="number" name="quantity_required" min="1" value="1" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900">
                </div>

                <div class="md:col-span-3">
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Catatan (Opsional)</label>
                    <input type="text" name="notes" placeholder="Contoh: Kabel power / kemasan" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900">
                </div>

                <div class="md:col-span-2 flex items-end">
                    <button type="submit" class="w-full py-2 px-3 rounded-xl bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-500 transition cursor-pointer">
                        + Tambah Komponen
                    </button>
                </div>
            </form>

            <div class="overflow-x-auto border border-slate-200/80 rounded-xl">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200">
                            <th class="py-2.5 px-4 font-semibold">SKU Komponen</th>
                            <th class="py-2.5 px-4 font-semibold">Nama Komponen</th>
                            <th class="py-2.5 px-4 font-semibold">Kebutuhan / 1 {{ $item->unit }}</th>
                            <th class="py-2.5 px-4 font-semibold">Stok Komponen</th>
                            <th class="py-2.5 px-4 font-semibold">Subtotal HPP</th>
                            <th class="py-2.5 px-4 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse ($item->assemblyComponents as $comp)
                            @php
                                $cItem = $comp->componentItem;
                                $subHpp = ($cItem?->hpp ?? 0) * $comp->quantity_required;
                            @endphp
                            <tr>
                                <td class="py-3 px-4 font-mono font-semibold text-slate-700">{{ $cItem?->sku_code ?? '-' }}</td>
                                <td class="py-3 px-4">
                                    <a href="{{ $cItem ? route('stok.show', $cItem) : '#' }}" class="font-semibold text-slate-900 hover:text-indigo-600">
                                        {{ $cItem?->name ?? '-' }}
                                    </a>
                                    @if ($comp->notes)
                                        <span class="block text-slate-400">{{ $comp->notes }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 font-semibold">{{ $comp->quantity_required }} {{ $cItem?->unit }}</td>
                                <td class="py-3 px-4">{{ number_format($cItem?->stock ?? 0) }} {{ $cItem?->unit }}</td>
                                <td class="py-3 px-4 font-medium text-slate-700">Rp {{ number_format($subHpp, 0, ',', '.') }}</td>
                                <td class="py-3 px-4 text-right">
                                    <form action="{{ route('stok.assemblies.destroy', [$item, $comp]) }}" method="POST" class="inline" onsubmit="return confirm('Hapus komponen ini dari assembly?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:text-rose-500 font-semibold cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 px-4 text-center text-slate-400">
                                    SKU ini belum memiliki daftar komponen assembly.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($item->usedInAssemblies->isNotEmpty())
                <div class="pt-2">
                    <p class="text-xs font-semibold text-slate-600 mb-2">Digunakan sebagai komponen pada produk:</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($item->usedInAssemblies as $parentRel)
                            @if ($parentRel->parentItem)
                                <a href="{{ route('stok.show', $parentRel->parentItem) }}" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-indigo-50 text-xs font-medium text-slate-700 hover:text-indigo-700 transition">
                                    <span class="font-mono font-bold">{{ $parentRel->parentItem->sku_code }}</span>
                                    <span>{{ $parentRel->parentItem->name }}</span>
                                    <span class="text-slate-400">({{ $parentRel->quantity_required }} {{ $item->unit }}/paket)</span>
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Riwayat Transaksi In / Out -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="font-bold text-slate-900">Riwayat Barang Masuk &amp; Keluar (In / Out)</h3>
                <p class="text-xs text-slate-500">Catatan seluruh transaksi penerimaan dan pengeluaran untuk {{ $item->sku_code }}</p>
            </div>
            <span class="text-xs text-slate-500">Total {{ $movements->count() }} transaksi</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50/60 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200">
                        <th class="py-3 px-6 font-semibold">Tanggal</th>
                        <th class="py-3 px-6 font-semibold">Tipe</th>
                        <th class="py-3 px-6 font-semibold">No. Referensi</th>
                        <th class="py-3 px-6 font-semibold">Supplier / Tujuan</th>
                        <th class="py-3 px-6 font-semibold">Jumlah</th>
                        <th class="py-3 px-6 font-semibold">Rak / Dock</th>
                        <th class="py-3 px-6 font-semibold">Status</th>
                        <th class="py-3 px-6 font-semibold">Oleh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($movements as $mv)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3 px-6 text-slate-500 whitespace-nowrap">{{ $mv['date']?->format('d M Y H:i') }}</td>
                            <td class="py-3 px-6">
                                @if ($mv['type'] === 'IN')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md font-bold bg-emerald-50 text-emerald-700">IN (Masuk)</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md font-bold bg-rose-50 text-rose-700">OUT (Keluar)</span>
                                @endif
                            </td>
                            <td class="py-3 px-6 font-mono font-semibold text-slate-800">{{ $mv['reference'] }}</td>
                            <td class="py-3 px-6 text-slate-700">{{ $mv['partner'] }}</td>
                            <td class="py-3 px-6 font-bold {{ $mv['type'] === 'IN' ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $mv['type'] === 'IN' ? '+' : '-' }}{{ number_format($mv['quantity']) }} {{ $mv['unit'] }}
                            </td>
                            <td class="py-3 px-6 text-slate-500">{{ $mv['location'] }}</td>
                            <td class="py-3 px-6 text-slate-700">{{ $mv['status'] }}</td>
                            <td class="py-3 px-6 text-slate-500">{{ $mv['actor'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 px-6 text-center text-slate-400">
                                Belum ada riwayat barang masuk maupun keluar untuk SKU ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Edit Info & Brand SKU -->
    <div id="editSkuModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full shadow-xl border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-800">Edit Informasi &amp; Brand SKU</h3>
                <button type="button" onclick="closeEditSkuModal()" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
            </div>

            <form action="{{ route('stok.update', $item->id) }}" method="POST" class="p-6 space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Kode SKU</label>
                        <input type="text" name="sku_code" value="{{ old('sku_code', $item->sku_code) }}" required
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-mono text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-indigo-600 mb-1">Brand Produk</label>
                        <input type="text" name="brand" value="{{ old('brand', $item->brand) }}" placeholder="Contoh: Lenovo / Unilever / Wings"
                               class="w-full px-3 py-2 rounded-xl border border-indigo-200 bg-indigo-50/30 text-sm font-semibold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Barang</label>
                    <input type="text" name="name" value="{{ old('name', $item->name) }}" required
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Kategori</label>
                        <input type="text" name="category" value="{{ old('category', $item->category) }}" required
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Lokasi Rak</label>
                        <input type="text" name="rack_location" value="{{ old('rack_location', $item->rack_location) }}" required
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Stok Saat Ini</label>
                        <input type="number" name="stock" value="{{ old('stock', $item->stock) }}" min="0" required
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Min. Stok</label>
                        <input type="number" name="min_stock" value="{{ old('min_stock', $item->min_stock) }}" min="0" required
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Satuan Unit</label>
                        <input type="text" name="unit" value="{{ old('unit', $item->unit) }}" required
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nomor Batch / Catatan</label>
                    <input type="text" name="batch_or_note" value="{{ old('batch_or_note', $item->batch_or_note) }}"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" onclick="closeEditSkuModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-semibold hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold shadow-sm cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditSkuModal() {
            const modal = document.getElementById('editSkuModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeEditSkuModal() {
            const modal = document.getElementById('editSkuModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function updateMarginPreview() {
            const hpp = parseFloat(document.getElementById('hppInput')?.value || 0);
            const sell = parseFloat(document.getElementById('sellingPriceInput')?.value || 0);
            const profit = sell - hpp;
            const pct = sell > 0 ? ((profit / sell) * 100).toFixed(1) : '0.0';
            const el = document.getElementById('marginPreviewText');
            if (!el) return;
            el.textContent = `Rp ${profit.toLocaleString('id-ID')} (${pct}%)`;
            el.className = `font-bold ${profit >= 0 ? 'text-emerald-600' : 'text-rose-600'}`;
        }

        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('hppInput')?.addEventListener('input', updateMarginPreview);
            document.getElementById('sellingPriceInput')?.addEventListener('input', updateMarginPreview);

            const labels = @json($chartLabels);
            const inData = @json($chartInData);
            const outData = @json($chartOutData);
            const container = document.getElementById('inOutChartContainer');

            if (container && labels.length > 0) {
                const maxVal = Math.max(10, ...inData, ...outData);
                const width = 760;
                const height = 240;
                const padLeft = 40;
                const padRight = 16;
                const padTop = 16;
                const padBottom = 34;
                const plotW = width - padLeft - padRight;
                const plotH = height - padTop - padBottom;
                const groupW = plotW / labels.length;
                const barW = Math.min(14, (groupW - 8) / 2);

                let gridSvg = '';
                for (let i = 0; i <= 4; i++) {
                    const y = padTop + (plotH * i) / 4;
                    const val = Math.round(maxVal - (maxVal * i) / 4);
                    gridSvg += `<line x1="${padLeft}" y1="${y}" x2="${width - padRight}" y2="${y}" stroke="#e2e8f0" stroke-dasharray="3 3" />`;
                    gridSvg += `<text x="${padLeft - 6}" y="${y + 4}" text-anchor="end" font-size="10" fill="#94a3b8">${val}</text>`;
                }

                let barsSvg = '';
                labels.forEach((label, idx) => {
                    const cx = padLeft + idx * groupW + groupW / 2;
                    const inH = (inData[idx] / maxVal) * plotH;
                    const outH = (outData[idx] / maxVal) * plotH;
                    const inY = padTop + plotH - inH;
                    const outY = padTop + plotH - outH;

                    barsSvg += `
                        <g>
                            <title>${label} — Masuk: ${inData[idx]}, Keluar: ${outData[idx]}</title>
                            <rect x="${cx - barW - 1}" y="${inY}" width="${barW}" height="${Math.max(inH, 1)}" rx="3" fill="#10b981" />
                            <rect x="${cx + 1}" y="${outY}" width="${barW}" height="${Math.max(outH, 1)}" rx="3" fill="#f43f5e" />
                            <text x="${cx}" y="${height - 10}" text-anchor="middle" font-size="9.5" fill="#64748b">${label}</text>
                        </g>
                    `;
                });

                container.innerHTML = `
                    <svg viewBox="0 0 ${width} ${height}" class="w-full h-full overflow-visible">
                        ${gridSvg}
                        ${barsSvg}
                    </svg>
                `;
            }
        });
    </script>
@endsection
