<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Fleet;
use App\Models\InboundOrder;
use App\Models\InventoryItem;
use App\Models\OutboundOrder;
use App\Models\Shipment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    /**
     * Dashboard utama.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        $date = Carbon::parse(
            $validated['date'] ?? today()->toDateString()
        );

        $dateString = $date->toDateString();
        $activeBrand = session('active_brand');

        // =========================================
        // RINGKASAN INVENTARIS
        // =========================================

        $totalSku = InventoryItem::count();

        $totalUnits = (int) InventoryItem::sum('stock');

        $lowStockItems = InventoryItem::query()
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->orderBy('name')
            ->limit(8)
            ->get();

        $lowStockCount = InventoryItem::query()
            ->where('stock', '>', 0)
            ->whereColumn('stock', '<=', 'min_stock')
            ->count();

        $outOfStockCount = InventoryItem::where('stock', '<=', 0)
            ->count();

        $inventoryValue = (float) InventoryItem::query()
            ->selectRaw('COALESCE(SUM(stock * hpp), 0) AS total')
            ->value('total');

        // =========================================
        // BARANG MASUK
        // =========================================

        $inboundQuery = InboundOrder::query()
            ->whereDate('created_at', $dateString)
            ->where('stock_applied', true)
            ->whereHas('inventoryItem');

        $inboundQuantity = (int) (clone $inboundQuery)->sum('quantity');
        $inboundCount = (int) (clone $inboundQuery)->count();

        $pendingInbound = InboundOrder::query()
            ->where('status', 'menunggu_qc')
            ->whereHas('inventoryItem')
            ->count();

        // =========================================
        // BARANG KELUAR
        // =========================================

        $outboundQuery = OutboundOrder::query()
            ->whereDate('created_at', $dateString)
            ->where('stock_deducted', true)
            ->whereHas('inventoryItem');

        $outboundQuantity = (int) (clone $outboundQuery)->sum('quantity');
        $outboundCount = (int) (clone $outboundQuery)->count();

        $pendingOutbound = OutboundOrder::query()
            ->where('status', 'picking_packing')
            ->whereHas('inventoryItem')
            ->count();

        // =========================================
        // PENGIRIMAN DAN ARMADA
        // =========================================

        $shipmentQuery = Shipment::query()
            ->where('status', 'dalam_perjalanan');

        if ($activeBrand && $activeBrand !== 'ALL') {
            $shipmentQuery->whereHas(
                'outboundOrder.inventoryItem'
            );
        }

        $activeShipments = $shipmentQuery->count();

        $fleetSummary = Fleet::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalFleet = (int) Fleet::count();

        // =========================================
        // APPROVAL SCRAP DAN RETURN
        // =========================================

        $pendingScrap = 0;
        $pendingCustomerReturn = 0;
        $pendingSupplierReturn = 0;
        $approvedSupplierReturn = 0;

        if (Schema::hasTable('scrap_transactions')) {
            $scrapQuery = DB::table('scrap_transactions');

            if ($activeBrand && $activeBrand !== 'ALL') {
                $scrapQuery->where(
                    'brand_snapshot',
                    $activeBrand
                );
            }

            $pendingScrap = (clone $scrapQuery)
                ->where('status', 'pending')
                ->count();
        }

        if (Schema::hasTable('return_transactions')) {
            $returnQuery = DB::table('return_transactions');

            if ($activeBrand && $activeBrand !== 'ALL') {
                $returnQuery->where(
                    'brand_snapshot',
                    $activeBrand
                );
            }

            $pendingCustomerReturn = (clone $returnQuery)
                ->where('return_type', 'customer_return')
                ->where('status', 'pending_inspection')
                ->count();

            $pendingSupplierReturn = (clone $returnQuery)
                ->where('return_type', 'supplier_return')
                ->where('status', 'pending_approval')
                ->count();

            $approvedSupplierReturn = (clone $returnQuery)
                ->where('return_type', 'supplier_return')
                ->where('status', 'approved')
                ->count();
        }

        $totalPendingApproval =
            $pendingScrap +
            $pendingCustomerReturn +
            $pendingSupplierReturn;

        // =========================================
        // GRAFIK 7 HARI
        // =========================================

        $chartStart = $date->copy()->subDays(6)->startOfDay();
        $chartEnd = $date->copy()->endOfDay();

        $inboundChartQuery = DB::table('inbound_orders')
            ->join(
                'inventory_items',
                'inventory_items.id',
                '=',
                'inbound_orders.inventory_item_id'
            )
            ->where('inbound_orders.stock_applied', true)
            ->whereBetween('inbound_orders.created_at', [
                $chartStart,
                $chartEnd,
            ]);

        if ($activeBrand && $activeBrand !== 'ALL') {
            $inboundChartQuery->where(
                'inventory_items.brand',
                $activeBrand
            );
        }

        $inboundChart = $inboundChartQuery
            ->selectRaw(
                'DATE(inbound_orders.created_at) as day, SUM(inbound_orders.quantity) as total'
            )
            ->groupByRaw('DATE(inbound_orders.created_at)')
            ->pluck('total', 'day');

        $outboundChartQuery = DB::table('outbound_orders')
            ->join(
                'inventory_items',
                'inventory_items.id',
                '=',
                'outbound_orders.inventory_item_id'
            )
            ->where('outbound_orders.stock_deducted', true)
            ->whereBetween('outbound_orders.created_at', [
                $chartStart,
                $chartEnd,
            ]);

        if ($activeBrand && $activeBrand !== 'ALL') {
            $outboundChartQuery->where(
                'inventory_items.brand',
                $activeBrand
            );
        }

        $outboundChart = $outboundChartQuery
            ->selectRaw(
                'DATE(outbound_orders.created_at) as day, SUM(outbound_orders.quantity) as total'
            )
            ->groupByRaw('DATE(outbound_orders.created_at)')
            ->pluck('total', 'day');

        $chart = collect();

        for ($i = 0; $i < 7; $i++) {
            $day = $chartStart->copy()->addDays($i);
            $key = $day->toDateString();

            $chart->push([
                'date' => $key,
                'label' => $day->translatedFormat('d M'),
                'inbound' => (int) ($inboundChart[$key] ?? 0),
                'outbound' => (int) ($outboundChart[$key] ?? 0),
            ]);
        }

        $chartMax = max(
            1,
            (int) $chart->max(function ($row) {
                return max($row['inbound'], $row['outbound']);
            })
        );

        // =========================================
        // AKTIVITAS TRANSAKSI TERBARU
        // =========================================

        $recentMovements = collect();

        // Riwayat inbound
        $recentInbounds = InboundOrder::with([
            'inventoryItem',
            'creator',
        ])
            ->whereHas('inventoryItem')
            ->latest('created_at')
            ->limit(8)
            ->get();

        foreach ($recentInbounds as $row) {
            $recentMovements->push([
                'reference' => $row->inbound_number,
                'item' => $row->inventoryItem?->name ?? '-',
                'sku' => $row->inventoryItem?->sku_code ?? '-',
                'brand' => $row->inventoryItem?->brand ?? '-',
                'type' => 'IN',
                'quantity' => $row->quantity,
                'unit' => $row->unit,
                'location' => $row->target_rack,
                'status' => $row->status === 'selesai'
                    ? 'Selesai'
                    : 'Menunggu QC',
                'actor' => $row->creator?->name ?? 'Sistem',
                'date' => $row->created_at,
            ]);
        }

        // Riwayat outbound
        $recentOutbounds = OutboundOrder::with([
            'inventoryItem',
            'creator',
        ])
            ->whereHas('inventoryItem')
            ->latest('created_at')
            ->limit(8)
            ->get();

        foreach ($recentOutbounds as $row) {
            $recentMovements->push([
                'reference' => $row->outbound_number,
                'item' => $row->inventoryItem?->name ?? '-',
                'sku' => $row->inventoryItem?->sku_code ?? '-',
                'brand' => $row->inventoryItem?->brand ?? '-',
                'type' => 'OUT',
                'quantity' => $row->quantity,
                'unit' => $row->unit,
                'location' => $row->dock_location,
                'status' => match ($row->status) {
                    'terkirim' => 'Terkirim',
                    'siap_kirim' => 'Siap Kirim',
                    default => 'Picking & Packing',
                },
                'actor' => $row->creator?->name ?? 'Sistem',
                'date' => $row->created_at,
            ]);
        }

        // Ledger transaksi tambahan
        if (Schema::hasTable('stock_movements')) {
            $movementQuery = DB::table('stock_movements')
                ->join(
                    'inventory_items',
                    'inventory_items.id',
                    '=',
                    'stock_movements.inventory_item_id'
                )
                ->leftJoin(
                    'users',
                    'users.id',
                    '=',
                    'stock_movements.created_by'
                )
                ->whereNotIn(
                    'stock_movements.movement_type',
                    ['inbound', 'outbound']
                );

            if ($activeBrand && $activeBrand !== 'ALL') {
                $movementQuery->where(
                    'inventory_items.brand',
                    $activeBrand
                );
            }

            $ledgerRows = $movementQuery
                ->select([
                    'stock_movements.*',
                    'inventory_items.name as item_name',
                    'inventory_items.sku_code as item_sku',
                    'inventory_items.unit as item_unit',
                    'users.name as actor_name',
                ])
                ->latest('stock_movements.created_at')
                ->limit(10)
                ->get();

            foreach ($ledgerRows as $row) {
                $recentMovements->push([
                    'reference' => $row->reference_number
                        ?: 'MOV-' . $row->id,
                    'item' => $row->item_name,
                    'sku' => $row->item_sku,
                    'brand' => $row->brand_snapshot ?: '-',
                    'type' => $row->direction,
                    'quantity' => $row->quantity,
                    'unit' => $row->item_unit,
                    'location' => '-',
                    'status' => 'Diposting',
                    'actor' => $row->actor_name ?? 'Sistem',
                    'date' => Carbon::parse($row->created_at),
                ]);
            }
        }

        $recentMovements = $recentMovements
            ->sortByDesc('date')
            ->take(12)
            ->values();

        // =========================================
        // AKTIVITAS PENGGUNA
        // =========================================

        $activities = ActivityLog::latest()
            ->limit(8)
            ->get();

        $stats = [
            'total_sku' => $totalSku,
            'total_units' => $totalUnits,
            'inbound_quantity' => $inboundQuantity,
            'inbound_count' => $inboundCount,
            'outbound_quantity' => $outboundQuantity,
            'outbound_count' => $outboundCount,
            'active_shipments' => $activeShipments,
            'low_stock' => $lowStockCount,
            'out_of_stock' => $outOfStockCount,
            'inventory_value' => $inventoryValue,
            'pending_inbound' => $pendingInbound,
            'pending_outbound' => $pendingOutbound,
            'total_fleet' => $totalFleet,
        ];

        $pendingApprovals = [
            'scrap' => $pendingScrap,
            'customer_return' => $pendingCustomerReturn,
            'supplier_return' => $pendingSupplierReturn,
            'supplier_posting' => $approvedSupplierReturn,
            'total' => $totalPendingApproval,
        ];

        return view('dashboard', compact(
            'date',
            'dateString',
            'activeBrand',
            'stats',
            'lowStockItems',
            'fleetSummary',
            'chart',
            'chartMax',
            'recentMovements',
            'activities',
            'pendingApprovals'
        ));
    }

    /**
     * Export pergerakan stok pada tanggal yang dipilih.
     */
    public function export(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        $date = Carbon::parse(
            $validated['date'] ?? today()->toDateString()
        )->toDateString();

        $activeBrand = session('active_brand');

        $filename = 'dashboard-inventory-' . $date . '.csv';

        return response()->streamDownload(
            function () use ($date, $activeBrand) {
                $handle = fopen('php://output', 'w');

                fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

                fputcsv($handle, [
                    'Tanggal',
                    'No Referensi',
                    'SKU',
                    'Nama Barang',
                    'Brand',
                    'Jenis Transaksi',
                    'Arah',
                    'Jumlah',
                    'Saldo Sebelum',
                    'Saldo Sesudah',
                    'Petugas',
                    'Keterangan',
                ]);

                if (Schema::hasTable('stock_movements')) {
                    $query = DB::table('stock_movements')
                        ->join(
                            'inventory_items',
                            'inventory_items.id',
                            '=',
                            'stock_movements.inventory_item_id'
                        )
                        ->leftJoin(
                            'users',
                            'users.id',
                            '=',
                            'stock_movements.created_by'
                        )
                        ->whereDate(
                            'stock_movements.created_at',
                            $date
                        );

                    if ($activeBrand && $activeBrand !== 'ALL') {
                        $query->where(
                            'inventory_items.brand',
                            $activeBrand
                        );
                    }

                    $rows = $query->select([
                        'stock_movements.created_at',
                        'stock_movements.reference_number',
                        'inventory_items.sku_code',
                        'inventory_items.name',
                        'stock_movements.brand_snapshot',
                        'stock_movements.movement_type',
                        'stock_movements.direction',
                        'stock_movements.quantity',
                        'stock_movements.balance_before',
                        'stock_movements.balance_after',
                        'users.name as actor',
                        'stock_movements.notes',
                    ])->orderBy('stock_movements.created_at')->cursor();

                    foreach ($rows as $row) {
                        fputcsv($handle, [
                            $row->created_at,
                            $row->reference_number,
                            $row->sku_code,
                            $row->name,
                            $row->brand_snapshot,
                            $row->movement_type,
                            $row->direction,
                            $row->quantity,
                            $row->balance_before,
                            $row->balance_after,
                            $row->actor ?? 'Sistem',
                            $row->notes,
                        ]);
                    }
                } else {
                    // Fallback jika ledger belum tersedia.
                    $inbounds = DB::table('inbound_orders')
                        ->join(
                            'inventory_items',
                            'inventory_items.id',
                            '=',
                            'inbound_orders.inventory_item_id'
                        )
                        ->leftJoin(
                            'users',
                            'users.id',
                            '=',
                            'inbound_orders.created_by'
                        )
                        ->whereDate('inbound_orders.created_at', $date)
                        ->when(
                            $activeBrand && $activeBrand !== 'ALL',
                            fn ($q) => $q->where(
                                'inventory_items.brand',
                                $activeBrand
                            )
                        )
                        ->select([
                            'inbound_orders.created_at',
                            'inbound_orders.inbound_number as reference',
                            'inventory_items.sku_code',
                            'inventory_items.name',
                            'inventory_items.brand',
                            'inbound_orders.quantity',
                            'inbound_orders.unit',
                            'inbound_orders.status',
                            'users.name as actor',
                        ])
                        ->get();

                    foreach ($inbounds as $row) {
                        fputcsv($handle, [
                            $row->created_at,
                            $row->reference,
                            $row->sku_code,
                            $row->name,
                            $row->brand,
                            'inbound',
                            'IN',
                            $row->quantity,
                            '',
                            '',
                            $row->actor ?? 'Sistem',
                            $row->status,
                        ]);
                    }

                    $outbounds = DB::table('outbound_orders')
                        ->join(
                            'inventory_items',
                            'inventory_items.id',
                            '=',
                            'outbound_orders.inventory_item_id'
                        )
                        ->leftJoin(
                            'users',
                            'users.id',
                            '=',
                            'outbound_orders.created_by'
                        )
                        ->whereDate('outbound_orders.created_at', $date)
                        ->when(
                            $activeBrand && $activeBrand !== 'ALL',
                            fn ($q) => $q->where(
                                'inventory_items.brand',
                                $activeBrand
                            )
                        )
                        ->select([
                            'outbound_orders.created_at',
                            'outbound_orders.outbound_number as reference',
                            'inventory_items.sku_code',
                            'inventory_items.name',
                            'inventory_items.brand',
                            'outbound_orders.quantity',
                            'outbound_orders.unit',
                            'outbound_orders.status',
                            'users.name as actor',
                        ])
                        ->get();

                    foreach ($outbounds as $row) {
                        fputcsv($handle, [
                            $row->created_at,
                            $row->reference,
                            $row->sku_code,
                            $row->name,
                            $row->brand,
                            'outbound',
                            'OUT',
                            $row->quantity,
                            '',
                            '',
                            $row->actor ?? 'Sistem',
                            $row->status,
                        ]);
                    }
                }

                fclose($handle);
            },
            $filename,
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }
}