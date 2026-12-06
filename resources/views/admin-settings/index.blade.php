
@extends('layouts.app')

@section('title', 'Admin Settings - Logistics Hub')
@section('page-title', 'Admin Settings')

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
    <h2 class="text-xl font-bold text-slate-900">
        Pengaturan Sistem
    </h2>
    <p class="text-sm text-slate-500 mt-1">
        Kelola konfigurasi master data Logistics Hub.
    </p>
</div>

<!-- STATISTIK -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">

    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <p class="text-xs font-semibold uppercase text-slate-400">
            Total Kategori
        </p>
        <p class="text-2xl font-bold text-slate-900 mt-2">
            {{ number_format($summary['total']) }}
        </p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <p class="text-xs font-semibold uppercase text-slate-400">
            Kategori Aktif
        </p>
        <p class="text-2xl font-bold text-emerald-600 mt-2">
            {{ number_format($summary['aktif']) }}
        </p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <p class="text-xs font-semibold uppercase text-slate-400">
            Kategori Nonaktif
        </p>
        <p class="text-2xl font-bold text-slate-500 mt-2">
            {{ number_format($summary['nonaktif']) }}
        </p>
    </div>

</div>

<!-- KATEGORI PRODUK -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

    <div class="px-6 py-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h3 class="font-bold text-slate-900">
                    Manajemen Kategori Produk
                </h3>
                <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-bold">
                    MASTER DATA
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Atur kategori yang tersedia pada menu Stok & Inventaris.
            </p>
        </div>

        <button type="button"
            onclick="document.getElementById('addCategoryModal').classList.remove('hidden'); document.getElementById('addCategoryModal').classList.add('flex')"
            class="px-4 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-500">
            + Tambah Kategori
        </button>
    </div>

    <div class="overflow-x-auto">

        <table class="w-full text-left text-sm whitespace-nowrap">

            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-4">Kategori</th>
                    <th class="px-5 py-4">Kode</th>
                    <th class="px-5 py-4">Prefix SKU</th>
                    <th class="px-5 py-4 text-center">Jumlah SKU</th>
                    <th class="px-5 py-4 text-center">Status</th>
                    <th class="px-5 py-4 text-right">Aksi</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">

                @forelse($categories as $category)

                    <tr class="hover:bg-slate-50">

                        <td class="px-5 py-4">
                            <div class="font-semibold text-slate-900">
                                {{ $category->name }}
                            </div>
                            <div class="text-xs text-slate-400 mt-1">
                                {{ $category->description ?: 'Tidak ada deskripsi' }}
                            </div>
                        </td>

                        <td class="px-5 py-4 font-mono text-xs text-slate-600">
                            {{ $category->code }}
                        </td>

                        <td class="px-5 py-4">
                            <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 font-mono text-xs font-bold">
                                {{ $category->sku_prefix }}
                            </span>
                        </td>

                        <td class="px-5 py-4 text-center font-semibold">
                            {{ number_format($category->inventory_items_count) }}
                        </td>

                        <td class="px-5 py-4 text-center">
                            @if($category->status === 'Aktif')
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
                            <div class="flex justify-end gap-2">

                                <button type="button"
                                    onclick="openEditCategory({{ $category->id }})"
                                    class="px-3 py-2 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-semibold hover:bg-indigo-100">
                                    Edit
                                </button>

                                @if($category->inventory_items_count === 0)
                                    <form action="{{ route('admin-settings.categories.destroy', $category) }}"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                            class="px-3 py-2 rounded-lg bg-rose-50 text-rose-700 text-xs font-semibold hover:bg-rose-100">
                                            Hapus
                                        </button>
                                    </form>
                                @endif

                            </div>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-slate-400">
                            Belum ada kategori produk.
                        </td>
                    </tr>

                @endforelse

            </tbody>
        </table>

    </div>

</div>

<!-- MODAL TAMBAH KATEGORI -->
<div id="addCategoryModal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">

    <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl overflow-hidden">

        <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center">
            <div>
                <h3 class="font-bold text-slate-900">Tambah Kategori Produk</h3>
                <p class="text-xs text-slate-500 mt-1">Buat kategori baru untuk inventaris.</p>
            </div>

            <button type="button"
                onclick="closeCategoryModal('addCategoryModal')"
                class="text-slate-400 text-xl">
                &times;
            </button>
        </div>

        <form action="{{ route('admin-settings.categories.store') }}"
            method="POST" class="p-6 space-y-4">

            @csrf

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                    Nama Kategori *
                </label>
                <input type="text" name="name" required
                    value="{{ old('name') }}"
                    placeholder="Contoh: Peralatan Kebersihan"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none">
                <p class="text-[11px] text-slate-400 mt-1">
                    Kode kategori akan dibuat otomatis dari nama.
                </p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                    Prefix SKU *
                </label>
                <input type="text" name="sku_prefix" required maxlength="10"
                    placeholder="Contoh: KBR"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm uppercase focus:border-indigo-500 focus:outline-none">
                <p class="text-[11px] text-slate-400 mt-1">
                    Digunakan untuk membuat kode SKU otomatis.
                </p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                    Deskripsi
                </label>
                <textarea name="description" rows="3"
                    placeholder="Deskripsi kategori..."
                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button"
                    onclick="closeCategoryModal('addCategoryModal')"
                    class="px-4 py-2 rounded-xl border border-slate-200 text-sm text-slate-600">
                    Batal
                </button>

                <button type="submit"
                    class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold">
                    Simpan Kategori
                </button>
            </div>

        </form>
    </div>
</div>

<!-- MODAL EDIT KATEGORI -->
@foreach($categories as $category)

<div id="editCategoryModal{{ $category->id }}"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">

    <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl overflow-hidden">

        <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center">
            <div>
                <h3 class="font-bold text-slate-900">Edit Kategori</h3>
                <p class="text-xs text-slate-500 mt-1">
                    Kode: {{ $category->code }}
                </p>
            </div>

            <button type="button"
                onclick="closeCategoryModal('editCategoryModal{{ $category->id }}')"
                class="text-slate-400 text-xl">
                &times;
            </button>
        </div>

        <form action="{{ route('admin-settings.categories.update', $category) }}"
            method="POST" class="p-6 space-y-4">

            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                    Nama Kategori *
                </label>
                <input type="text" name="name" required
                    value="{{ $category->name }}"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                    Kode Kategori
                </label>
                <input type="text" value="{{ $category->code }}" disabled
                    class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3 py-2.5 text-sm text-slate-500">
                <p class="text-[11px] text-slate-400 mt-1">
                    Kode tidak dapat diubah karena menjadi referensi SKU.
                </p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                    Prefix SKU *
                </label>
                <input type="text" name="sku_prefix" required maxlength="10"
                    value="{{ $category->sku_prefix }}"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm uppercase">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                    Status *
                </label>
                <select name="status" required
                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                    <option value="Aktif" @selected($category->status === 'Aktif')>Aktif</option>
                    <option value="Nonaktif" @selected($category->status === 'Nonaktif')>Nonaktif</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                    Deskripsi
                </label>
                <textarea name="description" rows="3"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">{{ $category->description }}</textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button"
                    onclick="closeCategoryModal('editCategoryModal{{ $category->id }}')"
                    class="px-4 py-2 rounded-xl border border-slate-200 text-sm text-slate-600">
                    Batal
                </button>

                <button type="submit"
                    class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold">
                    Simpan Perubahan
                </button>
            </div>

        </form>
    </div>
</div>

@endforeach

<script>
    function closeCategoryModal(id) {
        const modal = document.getElementById(id);
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function openEditCategory(id) {
        const modal = document.getElementById('editCategoryModal' + id);
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    document.querySelectorAll('[id^="addCategoryModal"], [id^="editCategoryModal"]')
        .forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    closeCategoryModal(modal.id);
                }
            });
        });
</script>

@endsection
