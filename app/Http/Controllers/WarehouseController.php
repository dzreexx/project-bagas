<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WarehouseController extends Controller
{
    /**
     * Menampilkan daftar warehouse.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status', '');

        $query = Warehouse::query()
            ->withCount([
                'inventoryItems',
                'shipments',
            ])
            ->withSum('inventoryItems as total_stock', 'stock')
            ->withSum(
                'inventoryItems as total_asset_value',
                'hpp'
            );

        // Pencarian warehouse
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('warehouse_code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('contact_person', 'like', "%{$search}%");
            });
        }

        // Filter status
        if (in_array($status, ['Aktif', 'Nonaktif'], true)) {
            $query->where('status', $status);
        }

        $warehouses = $query
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        // Statistik keseluruhan
        $summary = [
            'total' => Warehouse::count(),

            'aktif' => Warehouse::where(
                'status',
                'Aktif'
            )->count(),

            'nonaktif' => Warehouse::where(
                'status',
                'Nonaktif'
            )->count(),

            'total_sku' => \App\Models\InventoryItem::withoutGlobalScope('active_brand')
                ->count(),

            'total_stock' => \App\Models\InventoryItem::withoutGlobalScope('active_brand')
                ->sum('stock'),

            'total_shipments' => \App\Models\Shipment::count(),
        ];

        return view('warehouses.index', compact(
            'warehouses',
            'summary',
            'search',
            'status'
        ));
    }

    /**
     * Menyimpan warehouse baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'warehouse_code' => [
                'required',
                'string',
                'max:40',
                'unique:warehouses,warehouse_code',
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'type' => [
                'required',
                'string',
                'max:40',
            ],

            'address' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'city' => [
                'nullable',
                'string',
                'max:100',
            ],

            'contact_person' => [
                'nullable',
                'string',
                'max:100',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:40',
            ],

            'email' => [
                'nullable',
                'email',
                'max:120',
            ],

            'capacity' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'status' => [
                'required',
                Rule::in(['Aktif', 'Nonaktif']),
            ],

            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $validated['warehouse_code'] = strtoupper(
            trim($validated['warehouse_code'])
        );

        $warehouse = Warehouse::create($validated);

        ActivityLog::record(
            title: 'Warehouse Baru Ditambahkan',
            description: "Warehouse {$warehouse->name} ({$warehouse->warehouse_code}) berhasil dibuat.",
            type: 'success'
        );

        return redirect()
            ->route('warehouses.index')
            ->with(
                'success',
                "Warehouse {$warehouse->name} berhasil ditambahkan."
            );
    }

    /**
     * Menampilkan detail warehouse.
     */
    public function show(Warehouse $warehouse)
    {
        $warehouse->loadCount([
            'inventoryItems',
            'shipments',
        ]);

        $warehouse->loadSum(
            'inventoryItems as total_stock',
            'stock'
        );

        // Daftar SKU dalam warehouse
        $items = $warehouse->inventoryItems()
            ->orderBy('name')
            ->paginate(10, ['*'], 'items_page');

        // Riwayat pengiriman warehouse
        $shipments = $warehouse->shipments()
            ->with([
                'fleet',
                'outboundOrder.inventoryItem',
                'creator',
            ])
            ->latest('id')
            ->paginate(10, ['*'], 'shipments_page');

        // Total nilai aset
        $totalAssetValue = $warehouse->inventoryItems()
            ->selectRaw(
                'COALESCE(SUM(stock * hpp), 0) as total'
            )
            ->value('total');

        // SKU dengan stok menipis
        $lowStockCount = $warehouse->inventoryItems()
            ->whereColumn('stock', '<=', 'min_stock')
            ->count();

        $stats = [
            'total_sku' => $warehouse->inventory_items_count,

            'total_stock' => $warehouse->total_stock ?? 0,

            'total_shipments' => $warehouse->shipments_count,

            'total_asset_value' => $totalAssetValue ?? 0,

            'low_stock_count' => $lowStockCount,
        ];

        return view('warehouses.show', compact(
            'warehouse',
            'items',
            'shipments',
            'stats'
        ));
    }

    /**
     * Memperbarui informasi warehouse.
     */
    public function update(Request $request, Warehouse $warehouse)
    {
        $validated = $request->validate([
            'warehouse_code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('warehouses', 'warehouse_code')
                    ->ignore($warehouse->id),
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'type' => [
                'required',
                'string',
                'max:40',
            ],

            'address' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'city' => [
                'nullable',
                'string',
                'max:100',
            ],

            'contact_person' => [
                'nullable',
                'string',
                'max:100',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:40',
            ],

            'email' => [
                'nullable',
                'email',
                'max:120',
            ],

            'capacity' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'status' => [
                'required',
                Rule::in(['Aktif', 'Nonaktif']),
            ],

            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $validated['warehouse_code'] = strtoupper(
            trim($validated['warehouse_code'])
        );

        $warehouse->update($validated);

        ActivityLog::record(
            title: 'Data Warehouse Diperbarui',
            description: "Informasi warehouse {$warehouse->name} ({$warehouse->warehouse_code}) diperbarui.",
            type: 'info'
        );

        return redirect()
            ->route('warehouses.show', $warehouse)
            ->with(
                'success',
                "Warehouse {$warehouse->name} berhasil diperbarui."
            );
    }

    /**
     * Menghapus warehouse.
     */
    public function destroy(Warehouse $warehouse)
    {
        // Lindungi warehouse default
        if ($warehouse->warehouse_code === 'WH-BKS-01') {
            return back()->withErrors([
                'warehouse' => 'Warehouse default tidak boleh dihapus.',
            ]);
        }

        // Cek keterkaitan inventaris
        $hasInventory = $warehouse->inventoryItems()->exists();

        // Cek keterkaitan pengiriman
        $hasShipments = $warehouse->shipments()->exists();

        if ($hasInventory || $hasShipments) {
            return back()->withErrors([
                'warehouse' => 'Warehouse tidak dapat dihapus karena masih memiliki data inventaris atau riwayat pengiriman. Nonaktifkan warehouse jika sudah tidak digunakan.',
            ]);
        }

        $warehouseName = $warehouse->name;
        $warehouseCode = $warehouse->warehouse_code;

        $warehouse->delete();

        ActivityLog::record(
            title: 'Warehouse Dihapus',
            description: "Warehouse {$warehouseName} ({$warehouseCode}) telah dihapus.",
            type: 'warning'
        );

        return redirect()
            ->route('warehouses.index')
            ->with(
                'success',
                "Warehouse {$warehouseName} berhasil dihapus."
            );
    }
}
