<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\InventoryCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminSettingsController extends Controller
{
    /**
     * Pastikan hanya IT Administrator yang dapat mengakses.
     */
    private function authorizeAdministrator(): void
    {
        abort_unless(
            auth()->user()?->role === 'IT Administrator',
            403,
            'Halaman ini hanya dapat diakses oleh IT Administrator.'
        );
    }

    /**
     * Halaman utama Admin Settings.
     */
    public function index()
    {
        $this->authorizeAdministrator();

        $categories = InventoryCategory::withCount('inventoryItems')
            ->orderBy('name')
            ->get();

        $summary = [
            'total' => InventoryCategory::count(),
            'aktif' => InventoryCategory::where('status', 'Aktif')->count(),
            'nonaktif' => InventoryCategory::where('status', 'Nonaktif')->count(),
        ];

        return view('admin-settings.index', compact(
            'categories',
            'summary'
        ));
    }

    /**
     * Tambah kategori.
     */
    public function store(Request $request)
    {
        $this->authorizeAdministrator();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                'unique:inventory_categories,name',
            ],
            'sku_prefix' => [
                'required',
                'string',
                'max:10',
                'regex:/^[A-Za-z0-9]+$/',
                'unique:inventory_categories,sku_prefix',
            ],
            'description' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $code = Str::slug($validated['name']);

        if ($code === '') {
            return back()->withErrors([
                'name' => 'Nama kategori tidak menghasilkan kode yang valid.',
            ])->withInput();
        }

        if (InventoryCategory::where('code', $code)->exists()) {
            return back()->withErrors([
                'name' => 'Kode kategori sudah digunakan. Gunakan nama kategori yang berbeda.',
            ])->withInput();
        }

        $category = InventoryCategory::create([
            'code' => $code,
            'name' => trim($validated['name']),
            'sku_prefix' => strtoupper($validated['sku_prefix']),
            'status' => 'Aktif',
            'description' => $validated['description'] ?? null,
        ]);

        ActivityLog::record(
            title: 'Kategori Produk Baru Ditambahkan',
            description: "Kategori {$category->name} ({$category->code}) dengan prefix {$category->sku_prefix}.",
            type: 'success'
        );

        return redirect()
            ->route('admin-settings.index')
            ->with('success', "Kategori {$category->name} berhasil ditambahkan.");
    }

    /**
     * Edit kategori.
     * Kode kategori tidak berubah agar SKU lama tetap terhubung.
     */
    public function update(Request $request, InventoryCategory $category)
    {
        $this->authorizeAdministrator();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('inventory_categories', 'name')
                    ->ignore($category->id),
            ],
            'sku_prefix' => [
                'required',
                'string',
                'max:10',
                'regex:/^[A-Za-z0-9]+$/',
                Rule::unique('inventory_categories', 'sku_prefix')
                    ->ignore($category->id),
            ],
            'status' => [
                'required',
                Rule::in(['Aktif', 'Nonaktif']),
            ],
            'description' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $category->update([
            'name' => trim($validated['name']),
            'sku_prefix' => strtoupper($validated['sku_prefix']),
            'status' => $validated['status'],
            'description' => $validated['description'] ?? null,
        ]);

        ActivityLog::record(
            title: 'Kategori Produk Diperbarui',
            description: "Kategori {$category->name} ({$category->code}) diperbarui.",
            type: 'info'
        );

        return redirect()
            ->route('admin-settings.index')
            ->with('success', "Kategori {$category->name} berhasil diperbarui.");
    }

    /**
     * Hapus kategori yang belum digunakan.
     */
    public function destroy(InventoryCategory $category)
    {
        $this->authorizeAdministrator();

        if ($category->inventoryItems()->exists()) {
            return back()->withErrors([
                'category' => "Kategori {$category->name} masih digunakan oleh SKU. Nonaktifkan kategori jika sudah tidak digunakan.",
            ]);
        }

        $name = $category->name;
        $code = $category->code;

        $category->delete();

        ActivityLog::record(
            title: 'Kategori Produk Dihapus',
            description: "Kategori {$name} ({$code}) dihapus.",
            type: 'warning'
        );

        return redirect()
            ->route('admin-settings.index')
            ->with('success', "Kategori {$name} berhasil dihapus.");
    }
}
