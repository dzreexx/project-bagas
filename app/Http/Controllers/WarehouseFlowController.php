<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Fleet;
use App\Models\InboundOrder;
use App\Models\InventoryItem;
use App\Models\OutboundOrder;
use App\Models\Warehouse;
use App\Models\Shipment;
use App\Services\InventoryTransactionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use RuntimeException;
use Illuminate\Validation\ValidationException;

class WarehouseFlowController extends Controller
{
    // =====================================================
    // BARANG MASUK
    // =====================================================

    public function inboundIndex()
    {
        $items = InventoryItem::orderBy('name')->get();

        $warehouses = Warehouse::where('status', 'Aktif')
    ->orderBy('name')
    ->get();

        $inbounds = InboundOrder::with([
            'inventoryItem',
            'creator'
        ])->latest('id')->get();

        $todayInbounds = InboundOrder::whereDate(
            'created_at',
            today()
        )->get();

        $summary = [
            'masuk_hari_ini' => $todayInbounds->sum('quantity'),
            'surat_jalan_hari_ini' => $todayInbounds->count(),
            'menunggu_qc' => InboundOrder::where(
                'status',
                'menunggu_qc'
            )->count(),
            'selesai_put_away' => InboundOrder::where(
                'status',
                'selesai'
            )->sum('quantity'),
        ];

        return view('barang-masuk', compact(
            'items',
            'inbounds',
            'summary',
            'warehouses'
        ));
    }

    public function inboundStore(
        Request $request,
        InventoryTransactionService $service
    ) {
        $validated = $request->validate([
            'inbound_number' => [
                'required',
                'string',
                'max:60',
                'unique:inbound_orders,inbound_number'
            ],
            'supplier_name' => [
                'required',
                'string',
                'max:150'
            ],
            'warehouse_id' => [
    'required',
    Rule::exists('warehouses', 'id')
        ->where('status', 'Aktif'),
],
            'inventory_item_id' => [
                'required',
                'exists:inventory_items,id'
            ],
            'quantity' => [
                'required',
                'integer',
                'min:1'
            ],
            'target_rack' => [
                'required',
                'string',
                'max:120'
            ],
            'status' => [
                'required',
                Rule::in(['menunggu_qc', 'selesai'])
            ],
        ]);

        DB::transaction(function () use ($validated, $service) {

            $item = InventoryItem::lockForUpdate()
                ->findOrFail($validated['inventory_item_id']);
            if ((int) $item->warehouse_id !== (int) $validated['warehouse_id']) {
    throw ValidationException::withMessages([
        'inventory_item_id' => 'SKU yang dipilih bukan milik warehouse yang dipilih.',
    ]);
}

            $markDone = $validated['status'] === 'selesai';

            $inbound = InboundOrder::create([
                'inbound_number' => strtoupper(
                    trim($validated['inbound_number'])
                ),
                'supplier_name' => $validated['supplier_name'],
                'warehouse_id' => (int) $validated['warehouse_id'],
                'inventory_item_id' => $item->id,
                'quantity' => $validated['quantity'],
                'unit' => $item->unit,
                'target_rack' => $validated['target_rack'],
                'status' => $validated['status'],
                'stock_applied' => $markDone,
                'created_by' => auth()->id(),
            ]);

            if ($markDone) {

                $before = (int) $item->stock;

                $item->increment(
                    'stock',
                    $inbound->quantity
                );

                $item->update([
                    'rack_location' => $inbound->target_rack
                ]);

                $after = (int) $item->fresh()->stock;

                $service->recordMovement(
                    $item,
                    'inbound',
                    'IN',
                    $inbound->quantity,
                    $before,
                    $after,
                    InboundOrder::class,
                    $inbound->id,
                    $inbound->inbound_number,
                    'Penerimaan barang dari supplier'
                );
            }

            ActivityLog::record(
                title: "Barang masuk dicatat: {$inbound->inbound_number}",
                description: "{$item->name} (+{$inbound->quantity} {$item->unit}) dari {$inbound->supplier_name}",
                type: $markDone ? 'success' : 'info'
            );
        }, 3);

        return back()->with(
            'success',
            'Data barang masuk berhasil disimpan.'
        );
    }

    public function inboundUpdateStatus(
        Request $request,
        InboundOrder $inbound,
        InventoryTransactionService $service
    ) {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in(['menunggu_qc', 'selesai'])
            ],
        ]);

        try {
            DB::transaction(function () use (
                $validated,
                $inbound,
                $service
            ) {
                $lockedInbound = InboundOrder::lockForUpdate()
                    ->findOrFail($inbound->id);

                $newStatus = $validated['status'];

                if (
                    $lockedInbound->stock_applied &&
                    $newStatus !== 'selesai'
                ) {
                    throw new RuntimeException(
                        'Inbound yang sudah menambah stok tidak dapat dikembalikan ke status menunggu QC. Gunakan transaksi koreksi jika diperlukan.'
                    );
                }

                if (
                    $newStatus === 'selesai' &&
                    !$lockedInbound->stock_applied
                ) {
                    $item = InventoryItem::lockForUpdate()
                        ->findOrFail(
                            $lockedInbound->inventory_item_id
                        );

                    $before = (int) $item->stock;

                    $item->increment(
                        'stock',
                        $lockedInbound->quantity
                    );

                    $item->update([
                        'rack_location' => $lockedInbound->target_rack
                    ]);

                    $after = (int) $item->fresh()->stock;

                    $service->recordMovement(
                        $item,
                        'inbound',
                        'IN',
                        $lockedInbound->quantity,
                        $before,
                        $after,
                        InboundOrder::class,
                        $lockedInbound->id,
                        $lockedInbound->inbound_number,
                        'Inbound selesai QC dan masuk stok'
                    );

                    $lockedInbound->stock_applied = true;
                }

                $lockedInbound->status = $newStatus;
                $lockedInbound->save();

                ActivityLog::record(
                    title: "Status inbound {$lockedInbound->inbound_number}: " .
                        ($newStatus === 'selesai'
                            ? 'Selesai'
                            : 'Menunggu QC'),
                    description: "{$lockedInbound->quantity} {$lockedInbound->unit}",
                    type: $newStatus === 'selesai'
                        ? 'success'
                        : 'warning'
                );
            }, 3);

        } catch (RuntimeException $e) {
            return back()->withErrors([
                'status' => $e->getMessage()
            ]);
        }

        return back()->with(
            'success',
            "Status {$inbound->inbound_number} diperbarui."
        );
    }

    // =====================================================
    // BARANG KELUAR
    // =====================================================

    public function outboundIndex()
    {
        $warehouses = Warehouse::where('status', 'Aktif')
    ->orderBy('name')
    ->get();
        $items = InventoryItem::orderBy('name')->get();

        $outbounds = OutboundOrder::with([
            'inventoryItem',
            'creator'
        ])->latest('id')->get();

        $todayOutbounds = OutboundOrder::whereDate(
            'created_at',
            today()
        )->get();

        $summary = [
            'keluar_hari_ini' => $todayOutbounds->sum('quantity'),
            'order_hari_ini' => $todayOutbounds->count(),
            'picking_packing' => OutboundOrder::where(
                'status',
                'picking_packing'
            )->count(),
            'siap_kirim' => OutboundOrder::where(
                'status',
                'siap_kirim'
            )->count(),
        ];

        return view('barang-keluar', compact(
            'items',
            'outbounds',
            'summary',
            'warehouses'
        ));
    }

    public function outboundStore(
        Request $request,
        InventoryTransactionService $service
    ) {
        $validated = $request->validate([
            'outbound_number' => [
                'required',
                'string',
                'max:60',
                'unique:outbound_orders,outbound_number'
            ],
            'destination_branch' => [
                'required',
                'string',
                'max:150'
            ],
            'warehouse_id' => [
    'required',
    Rule::exists('warehouses', 'id')
        ->where('status', 'Aktif'),
],
            'inventory_item_id' => [
                'required',
                'exists:inventory_items,id'
            ],
            'quantity' => [
                'required',
                'integer',
                'min:1'
            ],
            'dock_location' => [
                'required',
                'string',
                'max:80'
            ],
            'status' => [
                'required',
                Rule::in([
                    'picking_packing',
                    'siap_kirim',
                    'terkirim'
                ])
            ],
        ]);

        try {
            DB::transaction(function () use (
                $validated,
                $service
            ) {
                $item = InventoryItem::lockForUpdate()
                    ->findOrFail(
                        $validated['inventory_item_id']
                    );
                if ((int) $item->warehouse_id !== (int) $validated['warehouse_id']) {
    throw ValidationException::withMessages([
        'inventory_item_id' => 'SKU yang dipilih tidak tersedia di warehouse tersebut.',
    ]);
}

                $shouldDeduct = in_array(
                    $validated['status'],
                    ['siap_kirim', 'terkirim'],
                    true
                );

                if (
                    $shouldDeduct &&
                    $item->stock < $validated['quantity']
                ) {
                    throw new RuntimeException(
                        "Stok {$item->sku_code} tidak mencukupi. Tersedia {$item->stock} {$item->unit}."
                    );
                }

                $outbound = OutboundOrder::create([
                    'outbound_number' => strtoupper(
                        trim($validated['outbound_number'])
                    ),
                    'destination_branch' => $validated['destination_branch'],
                    'warehouse_id' => (int) $validated['warehouse_id'],
                    'inventory_item_id' => $item->id,
                    'quantity' => $validated['quantity'],
                    'unit' => $item->unit,
                    'dock_location' => $validated['dock_location'],
                    'status' => $validated['status'],
                    'stock_deducted' => false,
                    'created_by' => auth()->id(),
                ]);

                if ($shouldDeduct) {
                    $this->applyOutboundStock(
                        $outbound,
                        $item,
                        $service
                    );
                }

                ActivityLog::record(
                    title: "Barang keluar dibuat: {$outbound->outbound_number}",
                    description: "{$item->name} (-{$outbound->quantity} {$item->unit}) ke {$outbound->destination_branch}",
                    type: 'info'
                );
            }, 3);

        } catch (RuntimeException $e) {
            return back()
                ->withErrors(['quantity' => $e->getMessage()])
                ->withInput();
        }

        return back()->with(
            'success',
            'Pengeluaran barang berhasil dicatat.'
        );
    }

    public function outboundUpdateStatus(
        Request $request,
        OutboundOrder $outbound,
        InventoryTransactionService $service
    ) {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    'picking_packing',
                    'siap_kirim',
                    'terkirim'
                ])
            ],
        ]);

        try {
            DB::transaction(function () use (
                $validated,
                $outbound,
                $service
            ) {
                $lockedOutbound = OutboundOrder::lockForUpdate()
                    ->findOrFail($outbound->id);

                $newStatus = $validated['status'];

                if (
                    $lockedOutbound->stock_deducted &&
                    $newStatus === 'picking_packing'
                ) {
                    throw new RuntimeException(
                        'Outbound yang stoknya sudah dipotong tidak dapat dikembalikan ke tahap picking. Gunakan transaksi koreksi.'
                    );
                }

                if (
                    in_array($newStatus, ['siap_kirim', 'terkirim'], true) &&
                    !$lockedOutbound->stock_deducted
                ) {
                    $item = InventoryItem::lockForUpdate()
                        ->findOrFail(
                            $lockedOutbound->inventory_item_id
                        );

                    $this->applyOutboundStock(
                        $lockedOutbound,
                        $item,
                        $service
                    );
                }

                $lockedOutbound->status = $newStatus;
                $lockedOutbound->save();

                ActivityLog::record(
                    title: "Status outbound {$lockedOutbound->outbound_number}: " .
                        str_replace('_', ' ', ucfirst($newStatus)),
                    description: "{$lockedOutbound->quantity} {$lockedOutbound->unit} ke {$lockedOutbound->destination_branch}",
                    type: 'info'
                );
            }, 3);

        } catch (RuntimeException $e) {
            return back()->withErrors([
                'status' => $e->getMessage()
            ]);
        }

        return back()->with(
            'success',
            "Status {$outbound->outbound_number} diperbarui."
        );
    }

    /**
     * Satu pintu pengurangan stok outbound.
     * Shipment dan outbound memakai method yang sama agar tidak double deduction.
     */
    private function applyOutboundStock(
        OutboundOrder $outbound,
        InventoryItem $item,
        InventoryTransactionService $service
    ): void {
        if ($outbound->stock_deducted) {
            return;
        }

        if ($item->stock < $outbound->quantity) {
            throw new RuntimeException(
                "Stok {$item->sku_code} tidak mencukupi."
            );
        }

        $before = (int) $item->stock;

        $item->decrement('stock', $outbound->quantity);

        $after = (int) $item->fresh()->stock;

        $service->recordMovement(
            $item,
            'outbound',
            'OUT',
            $outbound->quantity,
            $before,
            $after,
            OutboundOrder::class,
            $outbound->id,
            $outbound->outbound_number,
            'Barang keluar ke ' . $outbound->destination_branch
        );

        $outbound->stock_deducted = true;
        $outbound->save();
    }

    // =====================================================
    // PENGIRIMAN DAN ARMADA
    // =====================================================

    public function shipmentIndex()
    {
        if (Fleet::count() === 0) {
            Fleet::insert([
                [
                    'vehicle_name' => 'Wingbox B 9241 KYT',
                    'plate_number' => 'B 9241 KYT',
                    'driver_name' => 'Hendra Wijaya',
                    'status' => 'dalam_perjalanan'
                ],
                [
                    'vehicle_name' => 'Box Engkel B 8810 URA',
                    'plate_number' => 'B 8810 URA',
                    'driver_name' => 'Rudi Santoso',
                    'status' => 'standby'
                ],
                [
                    'vehicle_name' => 'Tronton Box B 9512 TDA',
                    'plate_number' => 'B 9512 TDA',
                    'driver_name' => 'Dedi Kurniawan',
                    'status' => 'standby'
                ],
                [
                    'vehicle_name' => 'Blind Van B 1940 FGH',
                    'plate_number' => 'B 1940 FGH',
                    'driver_name' => 'Agus Pratama',
                    'status' => 'perawatan'
                ],
            ]);
        }

        $fleets = Fleet::orderBy('vehicle_name')->get();

        $outbounds = OutboundOrder::with('inventoryItem')
            ->whereIn('status', ['picking_packing', 'siap_kirim'])
            ->latest('id')
            ->get();

        $shipments = Shipment::with([
            'fleet',
            'outboundOrder.inventoryItem',
            'creator'
        ])->latest('id')->get();

        $summary = [
            'dalam_perjalanan' =>
                Shipment::where('status', 'dalam_perjalanan')->count()
                + Fleet::where('status', 'dalam_perjalanan')->count(),

            'standby' => Fleet::where('status', 'standby')->count(),

            'perawatan' => Fleet::where('status', 'perawatan')->count(),
        ];

        return view('pengiriman', compact(
            'fleets',
            'outbounds',
            'shipments',
            'summary'
        ));
    }

    public function shipmentStore(
        Request $request,
        InventoryTransactionService $service
    ) {
        $validated = $request->validate([
            'shipment_number' => [
                'required',
                'string',
                'max:60',
                'unique:shipments,shipment_number'
            ],
            'outbound_order_id' => [
                'nullable',
                'exists:outbound_orders,id'
            ],
            'fleet_id' => [
                'required',
                'exists:fleets,id'
            ],
            'destination' => [
                'required',
                'string',
                'max:150'
            ],
            'eta_label' => [
                'required',
                'string',
                'max:100'
            ],
            'status' => [
                'required',
                Rule::in(['dalam_perjalanan', 'terkirim'])
            ],
        ]);

        try {
            DB::transaction(function () use (
                $validated,
                $service
            ) {
                $fleet = Fleet::lockForUpdate()
                    ->findOrFail($validated['fleet_id']);

                if ($fleet->status === 'perawatan') {
                    throw new RuntimeException(
                        'Armada sedang dalam perawatan dan tidak dapat digunakan.'
                    );
                }

                $outbound = null;

                if (!empty($validated['outbound_order_id'])) {
                    $outbound = OutboundOrder::lockForUpdate()
                        ->findOrFail($validated['outbound_order_id']);
                }

                $shipment = Shipment::create([
                    'shipment_number' => strtoupper(
                        trim($validated['shipment_number'])
                    ),
                    'outbound_order_id' => $outbound?->id,
                    'fleet_id' => $fleet->id,
                    'destination' => $validated['destination'],
                    'eta_label' => $validated['eta_label'],
                    'status' => $validated['status'],
                    'created_by' => auth()->id(),
                ]);

                if ($outbound) {
                    $item = InventoryItem::lockForUpdate()
                        ->findOrFail($outbound->inventory_item_id);

                    $this->applyOutboundStock(
                        $outbound,
                        $item,
                        $service
                    );

                    $outbound->update([
                        'status' => $validated['status'] === 'terkirim'
                            ? 'terkirim'
                            : 'siap_kirim'
                    ]);
                }

                $fleet->update([
                    'status' => $validated['status'] === 'terkirim'
                        ? 'standby'
                        : 'dalam_perjalanan'
                ]);

                ActivityLog::record(
                    title: "Pengiriman dibuat: {$shipment->shipment_number}",
                    description: "{$fleet->vehicle_name} ({$fleet->driver_name}) -> {$shipment->destination}",
                    type: 'info'
                );
            }, 3);

        } catch (RuntimeException $e) {
            return back()
                ->withErrors(['shipment' => $e->getMessage()])
                ->withInput();
        }

        return back()->with(
            'success',
            'Jadwal pengiriman dan penugasan armada berhasil disimpan.'
        );
    }

    public function shipmentUpdateStatus(
        Request $request,
        Shipment $shipment
    ) {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in(['dalam_perjalanan', 'terkirim'])
            ],
        ]);

        DB::transaction(function () use ($validated, $shipment) {

            $lockedShipment = Shipment::lockForUpdate()
                ->findOrFail($shipment->id);

            $lockedShipment->update([
                'status' => $validated['status']
            ]);

            $fleet = Fleet::lockForUpdate()
                ->find($lockedShipment->fleet_id);

            if ($fleet) {
                $fleet->update([
                    'status' => $validated['status'] === 'terkirim'
                        ? 'standby'
                        : 'dalam_perjalanan'
                ]);
            }

            if ($lockedShipment->outbound_order_id) {
                $outbound = OutboundOrder::lockForUpdate()
                    ->find($lockedShipment->outbound_order_id);

                if ($outbound) {
                    $outbound->update([
                        'status' => $validated['status'] === 'terkirim'
                            ? 'terkirim'
                            : 'siap_kirim'
                    ]);
                }
            }

            ActivityLog::record(
                title: "Pengiriman {$lockedShipment->shipment_number}: " .
                    ($validated['status'] === 'terkirim'
                        ? 'Terkirim'
                        : 'Dalam Perjalanan'),
                description: $fleet?->vehicle_name . ' -> ' .
                    $lockedShipment->destination,
                type: $validated['status'] === 'terkirim'
                    ? 'success'
                    : 'info'
            );
        }, 3);

        return back()->with(
            'success',
            "Status pengiriman {$shipment->shipment_number} diperbarui."
        );
    }

    public function fleetUpdateStatus(
        Request $request,
        Fleet $fleet
    ) {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    'standby',
                    'dalam_perjalanan',
                    'perawatan'
                ])
            ],
        ]);

        if (
            $validated['status'] === 'standby' &&
            Shipment::where('fleet_id', $fleet->id)
                ->where('status', 'dalam_perjalanan')
                ->exists()
        ) {
            return back()->withErrors([
                'status' => 'Armada masih memiliki pengiriman dalam perjalanan.'
            ]);
        }

        $fleet->update([
            'status' => $validated['status']
        ]);

        ActivityLog::record(
            title: "Status armada {$fleet->vehicle_name}: " .
                str_replace('_', ' ', ucfirst($validated['status'])),
            description: "Driver: {$fleet->driver_name}",
            type: $validated['status'] === 'perawatan'
                ? 'warning'
                : 'info'
        );

        return back()->with(
            'success',
            "Status armada {$fleet->vehicle_name} diperbarui."
        );
    }
}