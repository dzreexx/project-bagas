<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AssemblyTransaction;
use App\Models\InventoryAssembly;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Services\InventoryTransactionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Models\InventoryCategory;
use App\Models\Warehouse;
use App\Models\WarehouseInventory;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $category = (string) $request->query('category', '');
        $status = (string) $request->query('status', '');
        $categories = InventoryCategory::orderBy('name')->get();

$activeCategories = InventoryCategory::where('status', 'Aktif')
    ->orderBy('name')
    ->get();

        $query = InventoryItem::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('sku_code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('rack_location', 'like', "%{$search}%")
                    ->orWhere('batch_or_note', 'like', "%{$search}%");
            });
        }

        if ($category !== '') {
            $query->where('category', $category);
        }

        if ($status === 'habis') {
            $query->where('stock', '<=', 0);
        } elseif ($status === 'menipis') {
            $query->where('stock', '>', 0)
                ->whereColumn('stock', '<=', 'min_stock');
        } elseif ($status === 'aman') {
            $query->whereColumn('stock', '>', 'min_stock');
        }

        
$items = $query->with([
    'warehouse',
    'categoryMaster',
])->latest('id')
    ->paginate(10)
    ->withQueryString();

        

        $allItems = InventoryItem::select('stock', 'min_stock')->get();

        $summary = [
            'aman' => $allItems->filter(fn ($i) => $i->stock > $i->min_stock)->count(),
            'menipis' => $allItems->filter(fn ($i) => $i->stock > 0 && $i->stock <= $i->min_stock)->count(),
            'habis' => $allItems->filter(fn ($i) => $i->stock <= 0)->count(),
        ];

        $warehouses = \App\Models\Warehouse::where('status', 'Aktif')
    ->orderBy('name')
    ->get();

        return view('stok', compact(
            'items',
            'summary',
            'search',
            'category',
            'categories',
            'warehouses',
'activeCategories',
            'status'
        ));
    }

    /**
     * Membuat SKU baru.
     * Stok awal langsung dicatat ke stock_movements.
     */
    public function store(
        Request $request,
        InventoryTransactionService $service
    ) {
        if (!$request->filled('brand')) {
            $activeBrand = session('active_brand');

            if ($activeBrand && $activeBrand !== 'ALL') {
                $request->merge(['brand' => $activeBrand]);
            }
        }

        $validated = $request->validate([
            'sku_code' => [
                'required',
                'string',
                'max:60',
                'unique:inventory_items,sku_code',
            ],
            'warehouse_id' => [
    'required',
    'exists:warehouses,id',
],
            'name' => ['required', 'string', 'max:200'],
            'brand' => [
                'required',
                'string',
                'max:100',
                'exists:brands,name',
            ],
            'category' => [
    'required',
    Rule::exists('inventory_categories', 'code')
        ->where('status', 'Aktif'),
],
            'rack_location' => ['required', 'string', 'max:120'],
            'batch_or_note' => ['nullable', 'string', 'max:120'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:30'],
        ]);

        $item = DB::transaction(function () use ($validated, $service) {
            $item = InventoryItem::create([
                'sku_code' => strtoupper(trim($validated['sku_code'])),
                'name' => $validated['name'],
                'brand' => $validated['brand'],
                'warehouse_id' => $validated['warehouse_id'],
                'category' => $validated['category'],
                'rack_location' => $validated['rack_location'],
                'batch_or_note' => $validated['batch_or_note'] ?: null,
                'stock' => (int) $validated['stock'],
                'min_stock' => (int) $validated['min_stock'],
                'unit' => $validated['unit'],
            ]);

            if ($item->stock > 0) {
                $service->recordMovement(
                    $item,
                    'opening_balance',
                    'IN',
                    (int) $item->stock,
                    0,
                    (int) $item->stock,
                    InventoryItem::class,
                    $item->id,
                    $item->sku_code,
                    'Saldo awal ketika SKU dibuat'
                );
            }

            return $item;
        });

        ActivityLog::record(
            title: "SKU baru ditambahkan: {$item->sku_code}",
            description: "{$item->name} | Brand: {$item->brand} | {$item->stock} {$item->unit}",
            type: 'success'
        );

        return back()->with(
            'success',
            "Barang SKU {$item->sku_code} berhasil ditambahkan."
        );
    }

    /**
     * Memperbarui SKU.
     * Perubahan saldo dicatat sebagai manual adjustment.
     */
    public function update(
        Request $request,
        InventoryItem $item,
        InventoryTransactionService $service
    ) {
        $validated = $request->validate([
            'sku_code' => [
                'required',
                'string',
                'max:60',
                Rule::unique('inventory_items', 'sku_code')->ignore($item->id),
            ],
            'name' => ['required', 'string', 'max:200'],
            'brand' => ['nullable', 'string', 'max:100'],
'category' => [
    'required',
    'exists:inventory_categories,code',
],
            'rack_location' => ['required', 'string', 'max:120'],
            'batch_or_note' => ['nullable', 'string', 'max:120'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:30'],
        ]);

$currentWarehouseId = (int) $item->warehouse_id;

if ($newWarehouseId !== $currentWarehouseId) {

    $targetWarehouse = Warehouse::where('status', 'Aktif')
        ->find($newWarehouseId);

    if (!$targetWarehouse) {
        return back()->withErrors([
            'warehouse_id' => 'Warehouse tujuan tidak aktif atau tidak ditemukan.',
        ])->withInput();
    }

    $hasTransactionHistory =
        $item->stockMovements()->exists()
        || $item->inboundOrders()->exists()
        || $item->outboundOrders()->exists();

    if ((int) $item->stock > 0 || $hasTransactionHistory) {
        return back()->withErrors([
            'warehouse_id' => 'Warehouse tidak dapat diubah melalui Edit SKU karena produk masih memiliki stok atau riwayat transaksi. Gunakan fitur Transfer Antar Warehouse.',
        ])->withInput();
    }
}

        DB::transaction(function () use ($item, $validated, $service) {
            $locked = InventoryItem::withoutGlobalScopes()
                ->lockForUpdate()
                ->findOrFail($item->id);

            $before = (int) $locked->stock;
            $after = (int) $validated['stock'];

            $locked->update([
                'sku_code' => strtoupper(trim($validated['sku_code'])),
                'name' => $validated['name'],
                'brand' => $validated['brand'],
                'category' => $validated['category'],
                'rack_location' => $validated['rack_location'],
                'batch_or_note' => $validated['batch_or_note'] ?: null,
                'stock' => $after,
                'min_stock' => (int) $validated['min_stock'],
                'unit' => $validated['unit'],
            ]);

            if ($before !== $after) {
                $service->recordMovement(
                    $locked,
                    'manual_adjustment',
                    $after > $before ? 'IN' : 'OUT',
                    abs($after - $before),
                    $before,
                    $after,
                    InventoryItem::class,
                    $locked->id,
                    $locked->sku_code,
                    'Penyesuaian saldo melalui Edit SKU'
                );
            }
        });

        ActivityLog::record(
            title: "SKU diperbarui: {$validated['sku_code']}",
            description: "{$validated['name']} — Stok saat ini: {$validated['stock']} {$validated['unit']}",
            type: 'info'
        );

        return back()->with(
            'success',
            "Data SKU {$validated['sku_code']} berhasil diperbarui."
        );
    }

    /**
     * SKU yang sudah mempunyai histori tidak boleh dihapus.
     */
    public function destroy(InventoryItem $item)
    {
        $itemId = $item->id;

        $hasHistory =
            DB::table('stock_movements')
                ->where('inventory_item_id', $itemId)
                ->exists()

            || DB::table('inbound_orders')
                ->where('inventory_item_id', $itemId)
                ->exists()

            || DB::table('outbound_orders')
                ->where('inventory_item_id', $itemId)
                ->exists()

            || DB::table('inventory_assemblies')
                ->where('parent_item_id', $itemId)
                ->orWhere('component_item_id', $itemId)
                ->exists()

            || DB::table('assembly_transactions')
                ->where('product_item_id', $itemId)
                ->exists()

            || DB::table('assembly_transaction_items')
                ->where('component_item_id', $itemId)
                ->exists()

            || DB::table('scrap_transactions')
                ->where('inventory_item_id', $itemId)
                ->exists()

            || DB::table('return_transactions')
                ->where('inventory_item_id', $itemId)
                ->exists();

        if ($hasHistory) {
            return back()->withErrors([
                'item' => "SKU {$item->sku_code} memiliki histori transaksi dan tidak dapat dihapus.",
            ]);
        }

        $code = $item->sku_code;
        $name = $item->name;

        $item->delete();

        ActivityLog::record(
            title: "SKU dihapus: {$code}",
            description: $name,
            type: 'warning'
        );

        return back()->with(
            'success',
            "Barang SKU {$code} berhasil dihapus."
        );
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $search = trim((string) $request->query('search', ''));
        $category = (string) $request->query('category', '');
        $status = (string) $request->query('status', '');

        $query = InventoryItem::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('sku_code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('rack_location', 'like', "%{$search}%");
            });
        }

        if ($category !== '') {
            $query->where('category', $category);
        }

        if ($status === 'habis') {
            $query->where('stock', '<=', 0);
        } elseif ($status === 'menipis') {
            $query->where('stock', '>', 0)
                ->whereColumn('stock', '<=', 'min_stock');
        } elseif ($status === 'aman') {
            $query->whereColumn('stock', '>', 'min_stock');
        }

        $rows = $query->orderBy('sku_code')->get();
        $filename = 'stok-inventaris-' . now()->format('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');

            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'sku_code',
                'name',
                'category',
                'rack_location',
                'batch_or_note',
                'stock',
                'min_stock',
                'unit',
                'status_stok',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->sku_code,
                    $row->name,
                    $row->category,
                    $row->rack_location,
                    $row->batch_or_note ?? '',
                    $row->stock,
                    $row->min_stock,
                    $row->unit,
                    strtoupper($row->stock_status),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function downloadTemplateCsv(): StreamedResponse
    {
        $filename = 'template-stok-inventaris.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');

            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'sku_code',
                'name',
                'category',
                'rack_location',
                'batch_or_note',
                'stock',
                'min_stock',
                'unit',
            ]);

            fputcsv($handle, [
                'SKU-ELK-0012',
                'Komponen Elektronik A2',
                'elektronik',
                'Zona A - Rak 04',
                'Batch #B-2026-11',
                '480',
                '50',
                'Box',
            ]);

            fputcsv($handle, [
                'SKU-KMS-0089',
                'Kemasan Karton Industrial',
                'kemasan',
                'Zona C - Rak 02',
                'Min. stok 100 palet',
                '35',
                '100',
                'Palet',
            ]);

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Import CSV dengan pencatatan selisih stok ke ledger.
     * Brand SKU lama dipertahankan karena template CSV tidak memiliki kolom brand.
     */
    public function importCsv(
        Request $request,
        InventoryTransactionService $service
    ) {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ], [
            'csv_file.required' => 'Pilih file CSV terlebih dahulu.',
            'csv_file.mimes' => 'Format file harus .csv atau .txt.',
            'csv_file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $path = $request->file('csv_file')->getRealPath();
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return back()->withErrors([
                'csv_file' => 'File CSV tidak dapat dibaca.',
            ]);
        }

        $firstLine = fgets($handle);

        if ($firstLine === false) {
            fclose($handle);

            return back()->withErrors([
                'csv_file' => 'File CSV kosong.',
            ]);
        }

        $cleanFirstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);

        $delimiter = substr_count($cleanFirstLine, ';') >
            substr_count($cleanFirstLine, ',') ? ';' : ',';

        $headers = array_map(
            fn ($h) => strtolower(trim($h)),
            str_getcsv($cleanFirstLine, $delimiter)
        );

        $expectedHeaders = [
            'sku_code',
            'name',
            'category',
            'rack_location',
            'batch_or_note',
            'stock',
            'min_stock',
            'unit',
        ];

        if ($headers !== $expectedHeaders) {
            fclose($handle);

            return back()->withErrors([
                'csv_file' => 'Header CSV tidak sesuai template. Gunakan urutan: ' .
                    implode(', ', $expectedHeaders),
            ]);
        }

        $importedCount = 0;
        $skippedErrors = [];
        $rowNumber = 1;

        while (($line = fgets($handle)) !== false) {
            $rowNumber++;

            if (trim($line) === '') {
                continue;
            }

            $cells = str_getcsv($line, $delimiter);

            if (count($cells) < count($expectedHeaders)) {
                $skippedErrors[] = "Baris {$rowNumber}: jumlah kolom kurang.";
                continue;
            }

            $row = [
                'sku_code' => strtoupper(trim((string) ($cells[0] ?? ''))),
                'name' => trim((string) ($cells[1] ?? '')),
                'category' => strtolower(trim((string) ($cells[2] ?? ''))),
                'rack_location' => trim((string) ($cells[3] ?? '')),
                'batch_or_note' => trim((string) ($cells[4] ?? '')) ?: null,
                'stock' => trim((string) ($cells[5] ?? '0')),
                'min_stock' => trim((string) ($cells[6] ?? '10')),
                'unit' => trim((string) ($cells[7] ?? 'Unit')) ?: 'Unit',
            ];

            $validator = Validator::make($row, [
                'sku_code' => ['required', 'string', 'max:60'],
                'name' => ['required', 'string', 'max:200'],
                'category' => [
    'required',
    Rule::exists('inventory_categories', 'code')
        ->where('status', 'Aktif'),
],
                'rack_location' => ['required', 'string', 'max:120'],
                'batch_or_note' => ['nullable', 'string', 'max:120'],
                'stock' => ['required', 'integer', 'min:0'],
                'min_stock' => ['required', 'integer', 'min:0'],
                'unit' => ['required', 'string', 'max:30'],
            ]);

            if ($validator->fails()) {
                $skippedErrors[] = "Baris {$rowNumber} ({$row['sku_code']}): " .
                    implode(', ', $validator->errors()->all());
                continue;
            }

            try {
                DB::transaction(function () use ($row, $service) {
                    $existing = InventoryItem::withoutGlobalScopes()
                        ->where('sku_code', $row['sku_code'])
                        ->lockForUpdate()
                        ->first();

                    if ($existing) {
                        $before = (int) $existing->stock;
                        $after = (int) $row['stock'];

                        $existing->update([
                            'name' => $row['name'],
                            'category' => $row['category'],
                            'rack_location' => $row['rack_location'],
                            'batch_or_note' => $row['batch_or_note'],
                            'stock' => $after,
                            'min_stock' => (int) $row['min_stock'],
                            'unit' => $row['unit'],
                        ]);

                        if ($before !== $after) {
                            $service->recordMovement(
                                $existing,
                                'csv_adjustment',
                                $after > $before ? 'IN' : 'OUT',
                                abs($after - $before),
                                $before,
                                $after,
                                InventoryItem::class,
                                $existing->id,
                                $existing->sku_code,
                                'Penyesuaian stok melalui import CSV'
                            );
                        }
                    } else {
                        $activeBrand = session('active_brand');

                        $newItem = InventoryItem::create([
                            'sku_code' => $row['sku_code'],
                            'name' => $row['name'],
                            'brand' => ($activeBrand && $activeBrand !== 'ALL')
                                ? $activeBrand : null,
                            'category' => $row['category'],
                            'rack_location' => $row['rack_location'],
                            'batch_or_note' => $row['batch_or_note'],
                            'stock' => (int) $row['stock'],
                            'min_stock' => (int) $row['min_stock'],
                            'unit' => $row['unit'],
                        ]);

                        if ($newItem->stock > 0) {
                            $service->recordMovement(
                                $newItem,
                                'opening_balance',
                                'IN',
                                (int) $newItem->stock,
                                0,
                                (int) $newItem->stock,
                                InventoryItem::class,
                                $newItem->id,
                                $newItem->sku_code,
                                'Saldo awal dari import CSV'
                            );
                        }
                    }
                });

                $importedCount++;
            } catch (\Throwable $e) {
                $skippedErrors[] = "Baris {$rowNumber} ({$row['sku_code']}): " .
                    $e->getMessage();
            }
        }

        fclose($handle);

        if ($importedCount > 0) {
            ActivityLog::record(
                title: "Import CSV stok inventaris ({$importedCount} SKU)",
                description: "Diproses oleh " . (auth()->user()?->name ?? 'Sistem'),
                type: 'success'
            );
        }

        if (!empty($skippedErrors)) {
            return back()->with(
                'success',
                "Import selesai: {$importedCount} SKU berhasil diproses. " .
                    "Baris bermasalah: " .
                    implode(' | ', array_slice($skippedErrors, 0, 5))
            );
        }

        return back()->with(
            'success',
            "Import CSV berhasil: {$importedCount} data SKU diproses."
        );
    }

    /**
     * Detail SKU dan gabungan histori inbound, outbound, serta ledger transaksi baru.
     */
    public function show(InventoryItem $item)
    {
        $item->load([
            'assemblyComponents.componentItem',
            'usedInAssemblies.parentItem',
        ]);

        // Ambil warehouse yang aktif dan warehouse produk saat ini
$warehouses = Warehouse::query()
    ->where(function ($query) use ($item) {
        $query->where('status', 'Aktif');

        if ($item->warehouse_id) {
            $query->orWhere('id', $item->warehouse_id);
        }
    })
    ->orderBy('name')
    ->get();

$item->load('warehouse');

        $inbounds = $item->inboundOrders()
            ->with('creator')
            ->latest('created_at')
            ->get();

        $outbounds = $item->outboundOrders()
            ->with('creator')
            ->latest('created_at')
            ->get();

        $movements = collect();

        foreach ($inbounds as $in) {
            $movements->push([
                'type' => 'IN',
                'reference' => $in->inbound_number,
                'partner' => $in->supplier_name,
                'quantity' => $in->quantity,
                'unit' => $in->unit,
                'location' => $in->target_rack,
                'status' => $in->status === 'selesai'
                    ? 'Selesai' : 'Menunggu QC',
                'is_applied' => (bool) $in->stock_applied,
                'actor' => $in->creator?->name ?? 'Sistem',
                'date' => $in->created_at,
            ]);
        }

        foreach ($outbounds as $out) {
            $movements->push([
                'type' => 'OUT',
                'reference' => $out->outbound_number,
                'partner' => $out->destination_branch,
                'quantity' => $out->quantity,
                'unit' => $out->unit,
                'location' => $out->dock_location,
                'status' => match ($out->status) {
                    'terkirim' => 'Terkirim',
                    'siap_kirim' => 'Siap Kirim',
                    default => 'Picking & Packing',
                },
                'is_applied' => (bool) $out->stock_deducted,
                'actor' => $out->creator?->name ?? 'Sistem',
                'date' => $out->created_at,
            ]);
        }

        $stockMovements = StockMovement::with('creator')
            ->where('inventory_item_id', $item->id)
            ->whereNotIn('movement_type', ['inbound', 'outbound'])
            ->latest('created_at')
            ->get();

        foreach ($stockMovements as $movement) {
            $movements->push([
                'type' => $movement->direction,
                'reference' => $movement->reference_number
                    ?? ('MOV-' . $movement->id),
                'partner' => $movement->notes
                    ?? ucfirst(str_replace('_', ' ', $movement->movement_type)),
                'quantity' => $movement->quantity,
                'unit' => $item->unit,
                'location' => $item->rack_location,
                'status' => 'Diposting',
                'is_applied' => true,
                'actor' => $movement->creator?->name ?? 'Sistem',
                'date' => $movement->created_at,
            ]);
        }

        $movements = $movements->sortByDesc('date')->values();

        $days = collect(range(13, 0))
            ->map(fn ($i) => now()->subDays($i)->format('Y-m-d'));

        $chartLabels = $days
            ->map(fn ($d) => \Carbon\Carbon::parse($d)->translatedFormat('d M'))
            ->values();

        $inboundByDay = $inbounds
            ->groupBy(fn ($row) => $row->created_at->format('Y-m-d'))
            ->map(fn ($grp) => $grp->sum('quantity'));

        $outboundByDay = $outbounds
            ->groupBy(fn ($row) => $row->created_at->format('Y-m-d'))
            ->map(fn ($grp) => $grp->sum('quantity'));

        $chartInData = $days
            ->map(fn ($d) => (int) ($inboundByDay[$d] ?? 0))
            ->values();

        $chartOutData = $days
            ->map(fn ($d) => (int) ($outboundByDay[$d] ?? 0))
            ->values();

        $availableComponents = InventoryItem::withoutGlobalScopes()
            ->where('id', '!=', $item->id)
            ->orderBy('brand')
            ->orderBy('name')
            ->get();

        $assemblyTotalHpp = $item->assemblyComponents->sum(function ($comp) {
            return ($comp->componentItem?->hpp ?? 0) *
                $comp->quantity_required;
        });

        $maxBuildable = null;

        if ($item->assemblyComponents->isNotEmpty()) {
            $maxBuildable = $item->assemblyComponents
                ->map(function ($comp) {
                    $available = $comp->componentItem?->stock ?? 0;

                    return $comp->quantity_required > 0
                        ? intdiv($available, $comp->quantity_required)
                        : 0;
                })
                ->min();
        }
        $categories = InventoryCategory::orderBy('name')->get();

        $warehouseStocks = $item->warehouseStocks()
            ->with('warehouse')
            ->orderBy('warehouse_id')
            ->get();

        return view('stok-detail', compact(
    'item',
    'movements',
    'chartLabels',
    'chartInData',
    'chartOutData',
    'availableComponents',
    'assemblyTotalHpp',
    'maxBuildable',
    'warehouses',
    'categories',
    'warehouseStocks'
));
    }

    public function updatePricing(Request $request, InventoryItem $item)
    {
        $validated = $request->validate([
            'hpp' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
        ], [
            'hpp.required' => 'HPP wajib diisi.',
            'selling_price.required' => 'Harga jual wajib diisi.',
        ]);

        $item->update([
            'hpp' => $validated['hpp'],
            'selling_price' => $validated['selling_price'],
        ]);

        ActivityLog::record(
            title: "Harga & HPP diperbarui: {$item->sku_code}",
            description: "HPP: Rp " .
                number_format((float) $item->hpp, 0, ',', '.') .
                " | Jual: Rp " .
                number_format((float) $item->selling_price, 0, ',', '.'),
            type: 'info'
        );

        return back()->with(
            'success',
            'HPP dan Harga Jual berhasil diperbarui.'
        );
    }

    public function storeAssembly(Request $request, InventoryItem $item)
    {
        $validated = $request->validate([
            'component_item_id' => [
                'required',
                'exists:inventory_items,id',
                Rule::notIn([$item->id]),
            ],
            'quantity_required' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:150'],
        ], [
            'component_item_id.not_in' =>
                'Barang tidak bisa dirakit dengan dirinya sendiri.',
        ]);

        $component = InventoryItem::withoutGlobalScopes()
            ->findOrFail($validated['component_item_id']);

        InventoryAssembly::updateOrCreate(
            [
                'parent_item_id' => $item->id,
                'component_item_id' => $component->id,
            ],
            [
                'quantity_required' => $validated['quantity_required'],
                'notes' => $validated['notes'] ?: null,
            ]
        );

        ActivityLog::record(
            title: "Komponen assembly ditambahkan ke {$item->sku_code}",
            description: "{$component->name} ({$validated['quantity_required']} {$component->unit} per 1 {$item->unit})",
            type: 'info'
        );

        return back()->with(
            'success',
            'Komponen assembly berhasil ditambahkan.'
        );
    }

    public function destroyAssembly(
        InventoryItem $item,
        InventoryAssembly $assembly
    ) {
        abort_unless(
            (int) $assembly->parent_item_id === (int) $item->id,
            404
        );

        $compName = $assembly->componentItem?->name ?? 'Komponen';

        $assembly->delete();

        ActivityLog::record(
            title: "Komponen assembly dihapus dari {$item->sku_code}",
            description: $compName,
            type: 'warning'
        );

        return back()->with(
            'success',
            'Komponen assembly berhasil dihapus.'
        );
    }

    /**
     * Tombol Rakit Sekarang menggunakan service transaksi yang sama.
     */
    public function buildAssembly(
        Request $request,
        InventoryItem $item,
        InventoryTransactionService $service
    ) {
        $validated = $request->validate([
            'build_qty' => [
                'required',
                'integer',
                'min:1',
                'max:100000',
            ],
        ]);

        try {
            $transaction = $service->assemble(
                $item->id,
                (int) $validated['build_qty']
            );
        } catch (\RuntimeException $e) {
            return back()->withErrors([
                'build_qty' => $e->getMessage(),
            ]);
        }

        return back()->with(
            'success',
            "Assembly {$transaction->transaction_number} berhasil. Stok komponen dan produk jadi telah diperbarui."
        );
    }
    
/**
 * Adjust stok produk pada warehouse tertentu.
 *
 * Total inventory_items.stock selalu dihitung dari
 * seluruh saldo warehouse_inventory.
 */
public function adjustWarehouseStock(Request $request, InventoryItem $item)
{
    $validated = $request->validate([
        'warehouse_id' => [
            'required',
            'integer',
            'exists:warehouses,id',
        ],
        'adjustment_type' => [
            'required',
            Rule::in(['increase', 'decrease']),
        ],
        'quantity' => [
            'required',
            'integer',
            'min:1',
            'max:100000000',
        ],
        'reason' => [
            'required',
            Rule::in([
                'stock_opname',
                'barang_ditemukan',
                'barang_rusak',
                'koreksi_sistem',
                'lainnya',
            ]),
        ],
        'notes' => [
            'nullable',
            'string',
            'max:1000',
        ],
    ]);

    $referenceNumber = 'ADJ-' . now()->format('YmdHis')
        . '-' . strtoupper(\Illuminate\Support\Str::random(5));

    try {
        DB::transaction(function () use (
            $validated,
            $item,
            $referenceNumber
        ) {
            // Lock SKU agar adjustment bersamaan tidak bentrok.
            $lockedItem = InventoryItem::withoutGlobalScopes()
                ->lockForUpdate()
                ->findOrFail($item->id);

            // Pastikan warehouse aktif.
            $warehouse = Warehouse::where('status', 'Aktif')
                ->lockForUpdate()
                ->findOrFail($validated['warehouse_id']);

            // Ambil seluruh saldo warehouse SKU ini.
            $warehouseRows = WarehouseInventory::where(
                'inventory_item_id',
                $lockedItem->id
            )
                ->orderBy('warehouse_id')
                ->lockForUpdate()
                ->get();

            $currentTotal = (int) $warehouseRows->sum('stock');
            $masterTotal = (int) $lockedItem->stock;

            // Jangan mengubah saldo jika data belum sinkron.
            if ($currentTotal !== $masterTotal) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'warehouse_id' =>
                        "Saldo belum sinkron. Total master SKU: {$masterTotal}, " .
                        "total seluruh warehouse: {$currentTotal}. " .
                        "Sinkronkan transaksi warehouse terlebih dahulu.",
                ]);
            }

            // Ambil saldo warehouse yang dipilih.
            $warehouseStock = $warehouseRows->firstWhere(
                'warehouse_id',
                (int) $warehouse->id
            );

            if (!$warehouseStock) {
                $warehouseStock = WarehouseInventory::create([
                    'inventory_item_id' => $lockedItem->id,
                    'warehouse_id' => $warehouse->id,
                    'stock' => 0,
                    'min_stock' => $lockedItem->min_stock,
                    'rack_location' => $lockedItem->rack_location,
                ]);

                $warehouseStock = WarehouseInventory::whereKey(
                    $warehouseStock->id
                )->lockForUpdate()->firstOrFail();
            }

            $before = (int) $warehouseStock->stock;
            $quantity = (int) $validated['quantity'];

            if ($validated['adjustment_type'] === 'increase') {
                $after = $before + $quantity;
                $direction = 'IN';
            } else {
                if ($before < $quantity) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'quantity' =>
                            "Stok {$warehouse->name} hanya {$before} " .
                            "{$lockedItem->unit}. Pengurangan melebihi stok tersedia.",
                    ]);
                }

                $after = $before - $quantity;
                $direction = 'OUT';
            }

            // Update saldo warehouse.
            $warehouseStock->update([
                'stock' => $after,
            ]);

            // Hitung ulang total stok seluruh warehouse.
            $totalAfter = (int) WarehouseInventory::where(
                'inventory_item_id',
                $lockedItem->id
            )->sum('stock');

            // Sinkronkan saldo master SKU.
            $lockedItem->update([
                'stock' => $totalAfter,
            ]);

            // Catat stock movement.
            StockMovement::create([
                'inventory_item_id' => $lockedItem->id,
                'warehouse_id' => $warehouse->id,
                'movement_type' => 'warehouse_adjustment',
                'direction' => $direction,
                'quantity' => $quantity,
                'balance_before' => $before,
                'balance_after' => $after,
                'reference_type' => 'WarehouseAdjustment',
                'reference_id' => $warehouseStock->id,
                'reference_number' => $referenceNumber,
                'brand_snapshot' => $lockedItem->brand,
                'notes' => 'Alasan: ' . $validated['reason'] .
                    (!empty($validated['notes'])
                        ? ' | ' . $validated['notes']
                        : ''),
                'created_by' => auth()->id(),
            ]);

            ActivityLog::record(
                title: 'Warehouse Stock Adjustment',
                description:
                    "{$lockedItem->sku_code} | {$warehouse->name} | " .
                    ($direction === 'IN' ? '+' : '-') .
                    "{$quantity} {$lockedItem->unit} | " .
                    "Saldo warehouse: {$before} → {$after} | " .
                    "Total SKU: {$totalAfter}",
                type: $direction === 'IN' ? 'success' : 'warning'
            );
        }, 3);

    } catch (\Illuminate\Validation\ValidationException $e) {
        throw $e;
    }

    return redirect()
        ->route('stok.show', $item)
        ->with(
            'success',
            "Penyesuaian stok {$item->sku_code} berhasil disimpan. " .
            "Referensi: {$referenceNumber}"
        );
}

}