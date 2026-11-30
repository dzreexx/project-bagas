<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\InventoryAssembly;
use App\Models\InventoryItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $category = (string) $request->query('category', '');
        $status = (string) $request->query('status', '');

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

        $items = $query->latest('id')->paginate(10)->withQueryString();

        $allItems = InventoryItem::select('stock', 'min_stock')->get();
        $summary = [
            'aman' => $allItems->filter(fn ($i) => $i->stock > $i->min_stock)->count(),
            'menipis' => $allItems->filter(fn ($i) => $i->stock > 0 && $i->stock <= $i->min_stock)->count(),
            'habis' => $allItems->filter(fn ($i) => $i->stock <= 0)->count(),
        ];

        return view('stok', compact('items', 'summary', 'search', 'category', 'status'));
    }

    
public function store(Request $request)
{
    // Jika brand tidak dikirim, gunakan brand aktif dari session.
    if (!$request->filled('brand')) {
        $activeBrand = session('active_brand');

        if ($activeBrand && $activeBrand !== 'ALL') {
            $request->merge(['brand' => $activeBrand]);
        }
    }

    // Validasi seluruh data SKU.
    $validated = $request->validate([
        'sku_code' => [
            'required',
            'string',
            'max:60',
            'unique:inventory_items,sku_code'
        ],
        'name' => ['required', 'string', 'max:200'],
        'brand' => [
            'required',
            'string',
            'max:100',
            'exists:brands,name'
        ],
        'category' => [
            'required',
            Rule::in([
                'elektronik',
                'kemasan',
                'sparepart',
                'bahan-baku'
            ])
        ],
        'rack_location' => ['required', 'string', 'max:120'],
        'batch_or_note' => ['nullable', 'string', 'max:120'],
        'stock' => ['required', 'integer', 'min:0'],
        'min_stock' => ['required', 'integer', 'min:0'],
        'unit' => ['required', 'string', 'max:30'],
    ]);

    $skuCode = strtoupper(trim($validated['sku_code']));

    // Simpan SKU beserta brand.
    $item = InventoryItem::create([
        'sku_code' => $skuCode,
        'name' => $validated['name'],
        'brand' => $validated['brand'],
        'category' => $validated['category'],
        'rack_location' => $validated['rack_location'],
        'batch_or_note' => $validated['batch_or_note'] ?: null,
        'stock' => $validated['stock'],
        'min_stock' => $validated['min_stock'],
        'unit' => $validated['unit'],
    ]);

    if (class_exists(ActivityLog::class)) {
        ActivityLog::record(
            title: "SKU baru ditambahkan: {$item->sku_code}",
            description: "{$item->name} | Brand: {$item->brand} | {$item->stock} {$item->unit}",
            type: 'success'
        );
    }

    return back()->with(
        'success',
        "Barang SKU {$item->sku_code} berhasil ditambahkan."
    );
}


    public function update(Request $request, InventoryItem $item)
    {
        $validated = $request->validate([
            'sku_code' => ['required', 'string', 'max:60', Rule::unique('inventory_items', 'sku_code')->ignore($item->id)],
            'name' => ['required', 'string', 'max:200'],
            'brand' => ['nullable', 'string', 'max:100'],
            'category' => ['required', Rule::in(['elektronik', 'kemasan', 'sparepart', 'bahan-baku'])],
            'rack_location' => ['required', 'string', 'max:120'],
            'batch_or_note' => ['nullable', 'string', 'max:120'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:30'],
        ]);

        $item->update([
    'sku_code' => strtoupper(trim($validated['sku_code'])),
    'name' => $validated['name'],
    'brand' => $validated['brand'],
    'category' => $validated['category'],
    'rack_location' => $validated['rack_location'],
    'batch_or_note' => $validated['batch_or_note'] ?: null,
    'stock' => $validated['stock'],
    'min_stock' => $validated['min_stock'],
    'unit' => $validated['unit'],
]);

        if (class_exists(ActivityLog::class)) {
            ActivityLog::record(
                title: "SKU diperbarui: {$item->sku_code}",
                description: "{$item->name} — Stok saat ini: {$item->stock} {$item->unit}",
                type: 'info'
            );
        }

        return back()->with('success', "Data SKU {$item->sku_code} berhasil diperbarui.");
    }

    public function destroy(InventoryItem $item)
    {
        $code = $item->sku_code;
        $name = $item->name;
        $item->delete();

        if (class_exists(ActivityLog::class)) {
            ActivityLog::record(
                title: "SKU dihapus: {$code}",
                description: $name,
                type: 'warning'
            );
        }

        return back()->with('success', "Barang SKU {$code} berhasil dihapus.");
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
            $query->where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock');
        } elseif ($status === 'aman') {
            $query->whereColumn('stock', '>', 'min_stock');
        }

        $rows = $query->orderBy('sku_code')->get();
        $filename = 'stok-inventaris-' . now()->format('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar karakter dan pemisah terbaca rapi saat dibuka di Microsoft Excel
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

            // Contoh baris pengisian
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

    public function importCsv(Request $request)
    {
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
            return back()->withErrors(['csv_file' => 'File CSV tidak dapat dibaca.']);
        }

        // Bersihkan UTF-8 BOM jika ada di baris pertama
        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);
            return back()->withErrors(['csv_file' => 'File CSV kosong.']);
        }

        $cleanFirstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
        $delimiter = substr_count($cleanFirstLine, ';') > substr_count($cleanFirstLine, ',') ? ';' : ',';
        $headers = array_map(fn ($h) => strtolower(trim($h)), str_getcsv($cleanFirstLine, $delimiter));

        $expectedHeaders = ['sku_code', 'name', 'category', 'rack_location', 'batch_or_note', 'stock', 'min_stock', 'unit'];
        if ($headers !== $expectedHeaders) {
            fclose($handle);
            return back()->withErrors([
                'csv_file' => 'Header CSV tidak sesuai template. Gunakan urutan: ' . implode(', ', $expectedHeaders),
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
                'category' => ['required', Rule::in(['elektronik', 'kemasan', 'sparepart', 'bahan-baku'])],
                'rack_location' => ['required', 'string', 'max:120'],
                'batch_or_note' => ['nullable', 'string', 'max:120'],
                'stock' => ['required', 'integer', 'min:0'],
                'min_stock' => ['required', 'integer', 'min:0'],
                'unit' => ['required', 'string', 'max:30'],
            ]);

            if ($validator->fails()) {
                $skippedErrors[] = "Baris {$rowNumber} ({$row['sku_code']}): " . implode(', ', $validator->errors()->all());
                continue;
            }

            InventoryItem::updateOrCreate(
                ['sku_code' => $row['sku_code']],
                [
                    'name' => $row['name'],
                    'category' => $row['category'],
                    'rack_location' => $row['rack_location'],
                    'batch_or_note' => $row['batch_or_note'],
                    'stock' => (int) $row['stock'],
                    'min_stock' => (int) $row['min_stock'],
                    'unit' => $row['unit'],
                ]
            );

            $importedCount++;
        }

        fclose($handle);

        if ($importedCount > 0 && class_exists(ActivityLog::class)) {
            ActivityLog::record(
                title: "Import CSV stok inventaris ({$importedCount} SKU)",
                description: "Diproses oleh " . (auth()->user()?->name ?? 'Sistem'),
                type: 'success'
            );
        }

        if (!empty($skippedErrors)) {
            return back()->with(
                'success',
                "Import selesai: {$importedCount} SKU berhasil diproses. Beberapa baris dilewati: " . implode(' | ', array_slice($skippedErrors, 0, 3))
            );
        }

        return back()->with('success', "Import CSV berhasil: {$importedCount} data SKU disimpan ke database.");
    }
public function show(InventoryItem $item)
    {
        $item->load([
            'assemblyComponents.componentItem',
            'usedInAssemblies.parentItem',
        ]);

        // Ambil riwayat Inbound & Outbound
        $inbounds = $item->inboundOrders()->with('creator')->latest('created_at')->get();
        $outbounds = $item->outboundOrders()->with('creator')->latest('created_at')->get();

        // Gabungkan ke dalam timeline riwayat In/Out
        $movements = collect();

        foreach ($inbounds as $in) {
            $movements->push([
                'type' => 'IN',
                'reference' => $in->inbound_number,
                'partner' => $in->supplier_name,
                'quantity' => $in->quantity,
                'unit' => $in->unit,
                'location' => $in->target_rack,
                'status' => $in->status === 'selesai' ? 'Selesai' : 'Menunggu QC',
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

        $movements = $movements->sortByDesc('date')->values();

        // Data grafik 14 hari terakhir (In vs Out)
        $days = collect(range(13, 0))->map(fn ($i) => now()->subDays($i)->format('Y-m-d'));
        $chartLabels = $days->map(fn ($d) => \Carbon\Carbon::parse($d)->translatedFormat('d M'))->values();

        $inboundByDay = $inbounds->groupBy(fn ($row) => $row->created_at->format('Y-m-d'))
            ->map(fn ($grp) => $grp->sum('quantity'));
        $outboundByDay = $outbounds->groupBy(fn ($row) => $row->created_at->format('Y-m-d'))
            ->map(fn ($grp) => $grp->sum('quantity'));

        $chartInData = $days->map(fn ($d) => (int) ($inboundByDay[$d] ?? 0))->values();
        $chartOutData = $days->map(fn ($d) => (int) ($outboundByDay[$d] ?? 0))->values();

        // Daftar SKU lain untuk pilihan komponen assembly
        $availableComponents = InventoryItem::where('id', '!=', $item->id)
            ->orderBy('name')
            ->get();

        // Hitung estimasi HPP dari total komponen assembly (jika ada)
        $assemblyTotalHpp = $item->assemblyComponents->sum(function ($comp) {
            return ($comp->componentItem?->hpp ?? 0) * $comp->quantity_required;
        });

        // Hitung maksimal unit yang bisa dirakit berdasarkan stok komponen saat ini
        $maxBuildable = null;
        if ($item->assemblyComponents->isNotEmpty()) {
            $maxBuildable = $item->assemblyComponents->map(function ($comp) {
                $avail = $comp->componentItem?->stock ?? 0;
                return $comp->quantity_required > 0 ? intdiv($avail, $comp->quantity_required) : 0;
            })->min();
        }

        return view('stok-detail', compact(
            'item',
            'movements',
            'chartLabels',
            'chartInData',
            'chartOutData',
            'availableComponents',
            'assemblyTotalHpp',
            'maxBuildable'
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

        if (class_exists(ActivityLog::class)) {
            ActivityLog::record(
                title: "Harga & HPP diperbarui: {$item->sku_code}",
                description: "HPP: Rp " . number_format((float) $item->hpp, 0, ',', '.') . " | Jual: Rp " . number_format((float) $item->selling_price, 0, ',', '.'),
                type: 'info'
            );
        }

        return back()->with('success', 'HPP dan Harga Jual berhasil diperbarui.');
    }

    public function storeAssembly(Request $request, InventoryItem $item)
    {
        $validated = $request->validate([
            'component_item_id' => ['required', 'exists:inventory_items,id', Rule::notIn([$item->id])],
            'quantity_required' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:150'],
        ], [
            'component_item_id.not_in' => 'Barang tidak bisa dirakit dengan dirinya sendiri.',
        ]);

        InventoryAssembly::updateOrCreate(
            [
                'parent_item_id' => $item->id,
                'component_item_id' => $validated['component_item_id'],
            ],
            [
                'quantity_required' => $validated['quantity_required'],
                'notes' => $validated['notes'] ?: null,
            ]
        );

        $component = InventoryItem::find($validated['component_item_id']);

        if (class_exists(ActivityLog::class)) {
            ActivityLog::record(
                title: "Komponen assembly ditambahkan ke {$item->sku_code}",
                description: "{$component?->name} ({$validated['quantity_required']} {$component?->unit} per 1 {$item->unit})",
                type: 'info'
            );
        }

        return back()->with('success', 'Komponen assembly berhasil ditambahkan.');
    }

    public function destroyAssembly(InventoryItem $item, InventoryAssembly $assembly)
    {
        abort_unless($assembly->parent_item_id === $item->id, 404);
        $compName = $assembly->componentItem?->name ?? 'Komponen';
        $assembly->delete();

        if (class_exists(ActivityLog::class)) {
            ActivityLog::record(
                title: "Komponen assembly dihapus dari {$item->sku_code}",
                description: $compName,
                type: 'warning'
            );
        }

        return back()->with('success', 'Komponen assembly berhasil dihapus.');
    }

    public function buildAssembly(Request $request, InventoryItem $item)
    {
        $validated = $request->validate([
            'build_qty' => ['required', 'integer', 'min:1'],
        ]);

        $buildQty = (int) $validated['build_qty'];

        try {
            DB::transaction(function () use ($item, $buildQty) {
                $parent = InventoryItem::lockForUpdate()->findOrFail($item->id);
                $components = $parent->assemblyComponents()->with('componentItem')->get();

                if ($components->isEmpty()) {
                    throw new \RuntimeException('Belum ada komponen assembly yang terdaftar untuk SKU ini.');
                }

                foreach ($components as $comp) {
                    $compItem = InventoryItem::lockForUpdate()->findOrFail($comp->component_item_id);
                    $needed = $comp->quantity_required * $buildQty;
                    if ($compItem->stock < $needed) {
                        throw new \RuntimeException("Stok komponen {$compItem->sku_code} ({$compItem->name}) tidak mencukupi. Butuh {$needed} {$compItem->unit}, tersedia {$compItem->stock} {$compItem->unit}.");
                    }
                }

                foreach ($components as $comp) {
                    $compItem = InventoryItem::lockForUpdate()->findOrFail($comp->component_item_id);
                    $compItem->decrement('stock', $comp->quantity_required * $buildQty);
                }

                $parent->increment('stock', $buildQty);

                if (class_exists(ActivityLog::class)) {
                    ActivityLog::record(
                        title: "Assembly dirakit: +{$buildQty} {$parent->unit} {$parent->sku_code}",
                        description: "{$parent->name} (stok komponen otomatis dikurangi)",
                        type: 'success'
                    );
                }
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['build_qty' => $e->getMessage()]);
        }

        return back()->with('success', "Berhasil merakit {$buildQty} {$item->unit} {$item->name}. Stok komponen telah disesuaikan.");
    }
}