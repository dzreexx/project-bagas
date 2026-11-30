<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Brand;
use App\Models\InventoryItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class BrandController extends Controller
{
    public function index(Request $request)
    {
        // Sinkronisasi awal: jika ada nama brand di inventory_items yang belum masuk tabel brands, buat otomatis
        if (Schema::hasTable('brands') && Schema::hasColumn('inventory_items', 'brand')) {
            $existingBrandNames = InventoryItem::withoutGlobalScope('active_brand')
                ->whereNotNull('brand')
                ->where('brand', '!=', '')
                ->distinct()
                ->pluck('brand');

            foreach ($existingBrandNames as $bName) {
                Brand::firstOrCreate(
                    ['name' => $bName],
                    [
                        'brand_code' => 'BRD-' . strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $bName), 0, 3)) . '-' . rand(100, 999),
                        'company_name' => 'PT ' . $bName . ' Indonesia',
                        'status' => 'Aktif',
                    ]
                );
            }
        }

        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $query = Brand::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('brand_code', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%")
                  ->orWhere('pic_name', 'like', "%{$search}%");
            });
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        $brands = $query->orderBy('name')->paginate(10)->withQueryString();

        // Hitung statistik SKU dan stok per brand
        $skuStats = [];
        if (Schema::hasColumn('inventory_items', 'brand')) {
            $rawStats = InventoryItem::withoutGlobalScope('active_brand')
                ->selectRaw('brand, COUNT(*) as total_sku, COALESCE(SUM(stock), 0) as total_stock')
                ->whereNotNull('brand')
                ->groupBy('brand')
                ->get()
                ->keyBy('brand');

            foreach ($rawStats as $bName => $stat) {
                $skuStats[$bName] = [
                    'total_sku' => (int) $stat->total_sku,
                    'total_stock' => (int) $stat->total_stock,
                ];
            }
        }

        $summary = [
            'total' => Brand::count(),
            'aktif' => Brand::where('status', 'Aktif')->count(),
            'nonaktif' => Brand::where('status', 'Nonaktif')->count(),
        ];

        return view('brands', compact('brands', 'skuStats', 'summary', 'search', 'status'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'brand_code' => ['required', 'string', 'max:40', 'unique:brands,brand_code'],
            'name' => ['required', 'string', 'max:100', 'unique:brands,name'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'pic_name' => ['nullable', 'string', 'max:100'],
            'pic_Contact' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:120'],
            'origin_country' => ['nullable', 'string', 'max:80'],
            'status' => ['required', Rule::in(['Aktif', 'Nonaktif'])],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['origin_country'] = $validated['origin_country'] ?: 'Indonesia';

        $brand = Brand::create($validated);

        if (class_exists(ActivityLog::class) && Schema::hasTable('activity_logs')) {
            ActivityLog::create([
                'user_id' => auth()->id(),
                'actor_name' => auth()->user()?->name ?? 'System',
                'type' => 'brand',
                'title' => 'Brand Baru Ditambahkan',
                'description' => "Menambahkan brand {$brand->name} ({$brand->brand_code})",
            ]);
        }

        return redirect()->route('brands.index')->with('success', "Brand {$brand->name} berhasil ditambahkan.");
    }

    public function show(Brand $brand)
    {
        $items = collect();
        if (Schema::hasColumn('inventory_items', 'brand')) {
            $items = InventoryItem::withoutGlobalScope('active_brand')
                ->where('brand', $brand->name)
                ->orderBy('name')
                ->get();
        }

        $stats = [
            'total_sku' => $items->count(),
            'total_units' => $items->sum('stock'),
            'total_asset_value' => $items->sum(fn ($i) => ((float) ($i->hpp ?? 0)) * ((int) $i->stock)),
            'low_stock_count' => $items->filter(fn ($i) => $i->stock > 0 && $i->stock <= $i->min_stock)->count(),
        ];

        return view('brand-detail', compact('brand', 'items', 'stats'));
    }

    public function update(Request $request, Brand $brand)
    {
        $validated = $request->validate([
            'brand_code' => ['required', 'string', 'max:40', Rule::unique('brands', 'brand_code')->ignore($brand->id)],
            'name' => ['required', 'string', 'max:100', Rule::unique('brands', 'name')->ignore($brand->id)],
            'company_name' => ['nullable', 'string', 'max:150'],
            'pic_name' => ['nullable', 'string', 'max:100'],
            'pic_Contact' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:120'],
            'origin_country' => ['nullable', 'string', 'max:80'],
            'status' => ['required', Rule::in(['Aktif', 'Nonaktif'])],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $oldName = $brand->name;
        $brand->update($validated);

        // Jika nama brand berubah, sinkronkan ke semua SKU inventory_items dan session active_brand
        if ($oldName !== $brand->name && Schema::hasColumn('inventory_items', 'brand')) {
            InventoryItem::withoutGlobalScope('active_brand')
                ->where('brand', $oldName)
                ->update(['brand' => $brand->name]);

            if (session('active_brand') === $oldName) {
                session(['active_brand' => $brand->name]);
            }
        }

        if (class_exists(ActivityLog::class) && Schema::hasTable('activity_logs')) {
            ActivityLog::create([
                'user_id' => auth()->id(),
                'actor_name' => auth()->user()?->name ?? 'System',
                'type' => 'brand',
                'title' => 'Data Brand Diperbarui',
                'description' => "Memperbarui informasi brand {$brand->name} ({$brand->brand_code})",
            ]);
        }

        return back()->with('success', "Data brand {$brand->name} berhasil diperbarui.");
    }
}
