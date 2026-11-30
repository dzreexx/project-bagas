<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\AssemblyTransaction;
use App\Models\AssemblyTransactionItem;
use App\Models\InventoryAssembly;
use App\Models\InventoryItem;
use App\Models\ScrapTransaction;
use App\Models\ReturnTransaction;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class InventoryTransactionService
{
    public function assemble(
        int $productId,
        int $buildQty,
        ?string $notes = null
    ): AssemblyTransaction {
        return DB::transaction(function () use (
            $productId,
            $buildQty,
            $notes
        ) {
            $bom = InventoryAssembly::where(
                'parent_item_id',
                $productId
            )
                ->orderBy('component_item_id')
                ->lockForUpdate()
                ->get();

            if ($bom->isEmpty()) {
                throw new RuntimeException(
                    'BOM produk belum memiliki komponen.'
                );
            }

            $ids = $bom->pluck('component_item_id')
                ->push($productId)
                ->unique()
                ->sort()
                ->values();

            $lockedItems = InventoryItem::withoutGlobalScopes()
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $product = $lockedItems->get($productId);

            if (!$product) {
                throw new RuntimeException(
                    'Produk hasil assembly tidak ditemukan.'
                );
            }

            $componentRows = [];
            $totalCost = 0.0;

            foreach ($bom as $component) {
                if ((int) $component->component_item_id === (int) $productId) {
                    throw new RuntimeException(
                        'Produk tidak boleh menjadi komponen dirinya sendiri.'
                    );
                }

                $item = $lockedItems->get(
                    $component->component_item_id
                );

                if (!$item) {
                    throw new RuntimeException(
                        'Salah satu komponen BOM tidak ditemukan.'
                    );
                }

                $needed = (int) $component->quantity_required * $buildQty;

                if ($item->stock < $needed) {
                    throw new RuntimeException(
                        "Stok {$item->sku_code} tidak cukup. " .
                        "Dibutuhkan {$needed} {$item->unit}, " .
                        "tersedia {$item->stock}."
                    );
                }

                $hpp = (float) ($item->hpp ?? 0);
                $cost = $hpp * $needed;

                $totalCost += $cost;

                $componentRows[] = [
                    'item' => $item,
                    'quantity' => $needed,
                    'hpp' => $hpp,
                    'cost' => $cost,
                ];
            }

            $transaction = AssemblyTransaction::create([
                'transaction_number' => $this->number('ASM'),
                'product_item_id' => $product->id,
                'product_sku_snapshot' => $product->sku_code,
                'product_name_snapshot' => $product->name,
                'product_brand_snapshot' => $product->brand,
                'quantity' => $buildQty,
                'unit' => $product->unit,
                'total_component_cost' => $totalCost,
                'status' => 'posted',
                'notes' => $notes,
                'created_by' => auth()->id(),
                'posted_at' => now(),
            ]);

            foreach ($componentRows as $row) {
                $item = $row['item'];
                $before = (int) $item->stock;

                $item->stock = $before - $row['quantity'];
                $item->save();

                AssemblyTransactionItem::create([
                    'assembly_transaction_id' => $transaction->id,
                    'component_item_id' => $item->id,
                    'sku_snapshot' => $item->sku_code,
                    'name_snapshot' => $item->name,
                    'brand_snapshot' => $item->brand,
                    'quantity' => $row['quantity'],
                    'unit' => $item->unit,
                    'hpp_snapshot' => $row['hpp'],
                    'total_cost' => $row['cost'],
                ]);

                $this->movement(
                    $item,
                    'assembly_component',
                    'OUT',
                    $row['quantity'],
                    $before,
                    $item->stock,
                    AssemblyTransaction::class,
                    $transaction->id,
                    $transaction->transaction_number,
                    "Komponen digunakan untuk assembly {$product->sku_code}"
                );
            }

            $before = (int) $product->stock;

            $product->stock = $before + $buildQty;
            $product->save();

            $this->movement(
                $product,
                'assembly_finished',
                'IN',
                $buildQty,
                $before,
                $product->stock,
                AssemblyTransaction::class,
                $transaction->id,
                $transaction->transaction_number,
                "Hasil assembly {$transaction->transaction_number}"
            );

            ActivityLog::record(
                title: "Assembly selesai: {$transaction->transaction_number}",
                description: "{$product->sku_code} +{$buildQty} {$product->unit}",
                type: 'success'
            );

            return $transaction->load('items');
        }, 3);
    }

    public function approveScrap(
        int $scrapId,
        ?string $notes = null
    ): ScrapTransaction {
        return DB::transaction(function () use ($scrapId, $notes) {
            $scrap = ScrapTransaction::lockForUpdate()
                ->findOrFail($scrapId);

            if ($scrap->status !== 'pending') {
                throw new RuntimeException(
                    'Pengajuan scrap sudah diproses.'
                );
            }

            if (
                $scrap->created_by &&
                (int) $scrap->created_by === (int) auth()->id()
            ) {
                throw new RuntimeException(
                    'Pengaju tidak boleh menyetujui pengajuan sendiri.'
                );
            }

            $item = InventoryItem::withoutGlobalScopes()
                ->lockForUpdate()
                ->findOrFail($scrap->inventory_item_id);

            if ($item->stock < $scrap->quantity) {
                throw new RuntimeException(
                    "Stok {$item->sku_code} tidak mencukupi."
                );
            }

            $before = (int) $item->stock;

            $item->stock = $before - $scrap->quantity;
            $item->save();

            $scrap->update([
                'status' => 'approved',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'review_notes' => $notes,
                'posted_at' => now(),
            ]);

            $this->movement(
                $item,
                'scrap',
                'OUT',
                $scrap->quantity,
                $before,
                $item->stock,
                ScrapTransaction::class,
                $scrap->id,
                $scrap->transaction_number,
                "Scrap disetujui: {$scrap->reason}"
            );

            ActivityLog::record(
                title: "Scrap disetujui: {$scrap->transaction_number}",
                description: "{$item->sku_code} -{$scrap->quantity} {$item->unit}",
                type: 'warning'
            );

            return $scrap;
        }, 3);
    }

    public function rejectScrap(
        int $scrapId,
        string $notes
    ): ScrapTransaction {
        return DB::transaction(function () use ($scrapId, $notes) {
            $scrap = ScrapTransaction::lockForUpdate()
                ->findOrFail($scrapId);

            if ($scrap->status !== 'pending') {
                throw new RuntimeException(
                    'Hanya pengajuan pending yang dapat ditolak.'
                );
            }

            if (
                $scrap->created_by &&
                (int) $scrap->created_by === (int) auth()->id()
            ) {
                throw new RuntimeException(
                    'Pengaju tidak boleh menolak pengajuan sendiri.'
                );
            }

            $scrap->update([
                'status' => 'rejected',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'review_notes' => $notes,
            ]);

            ActivityLog::record(
                title: "Scrap ditolak: {$scrap->transaction_number}",
                description: $notes,
                type: 'warning'
            );

            return $scrap;
        }, 3);
    }

    public function reviewCustomerReturn(
        int $returnId,
        bool $accept,
        ?string $notes = null
    ): ReturnTransaction {
        return DB::transaction(function () use (
            $returnId,
            $accept,
            $notes
        ) {
            $return = ReturnTransaction::lockForUpdate()
                ->findOrFail($returnId);

            if (
                $return->return_type !== 'customer_return' ||
                $return->status !== 'pending_inspection'
            ) {
                throw new RuntimeException(
                    'Return customer tidak sedang menunggu inspeksi.'
                );
            }

            if (
                $return->created_by &&
                (int) $return->created_by === (int) auth()->id()
            ) {
                throw new RuntimeException(
                    'Petugas pembuat tidak boleh memeriksa transaksinya sendiri.'
                );
            }

            $return->update([
                'status' => $accept ? 'accepted' : 'rejected',
                'condition_status' => $accept ? 'layak' : 'tidak_layak',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'review_notes' => $notes,
                'posted_at' => $accept ? now() : null,
            ]);

            if ($accept) {
                $item = InventoryItem::withoutGlobalScopes()
                    ->lockForUpdate()
                    ->findOrFail($return->inventory_item_id);

                $before = (int) $item->stock;

                $item->stock = $before + $return->quantity;
                $item->save();

                $this->movement(
                    $item,
                    'customer_return',
                    'IN',
                    $return->quantity,
                    $before,
                    $item->stock,
                    ReturnTransaction::class,
                    $return->id,
                    $return->transaction_number,
                    'Customer return lolos inspeksi'
                );
            }

            ActivityLog::record(
                title: ($accept ? 'Return customer diterima: ' : 'Return customer ditolak: ') .
                    $return->transaction_number,
                description: $notes,
                type: $accept ? 'success' : 'warning'
            );

            return $return;
        }, 3);
    }

    public function approveSupplierReturn(
        int $returnId,
        ?string $notes = null
    ): ReturnTransaction {
        return DB::transaction(function () use ($returnId, $notes) {
            $return = ReturnTransaction::lockForUpdate()
                ->findOrFail($returnId);

            if (
                $return->return_type !== 'supplier_return' ||
                $return->status !== 'pending_approval'
            ) {
                throw new RuntimeException(
                    'Return supplier tidak sedang menunggu persetujuan.'
                );
            }

            if (
                $return->created_by &&
                (int) $return->created_by === (int) auth()->id()
            ) {
                throw new RuntimeException(
                    'Pembuat transaksi tidak boleh menyetujui transaksi sendiri.'
                );
            }

            $return->update([
                'status' => 'approved',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'review_notes' => $notes,
            ]);

            ActivityLog::record(
                title: "Return supplier disetujui: {$return->transaction_number}",
                description: $notes,
                type: 'info'
            );

            return $return;
        }, 3);
    }

    public function rejectSupplierReturn(
        int $returnId,
        string $notes
    ): ReturnTransaction {
        return DB::transaction(function () use ($returnId, $notes) {
            $return = ReturnTransaction::lockForUpdate()
                ->findOrFail($returnId);

            if (
                $return->return_type !== 'supplier_return' ||
                $return->status !== 'pending_approval'
            ) {
                throw new RuntimeException(
                    'Return supplier tidak sedang menunggu persetujuan.'
                );
            }

            if (
                $return->created_by &&
                (int) $return->created_by === (int) auth()->id()
            ) {
                throw new RuntimeException(
                    'Pembuat transaksi tidak boleh menolak transaksi sendiri.'
                );
            }

            $return->update([
                'status' => 'rejected',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'review_notes' => $notes,
            ]);

            ActivityLog::record(
                title: "Return supplier ditolak: {$return->transaction_number}",
                description: $notes,
                type: 'warning'
            );

            return $return;
        }, 3);
    }

    public function postSupplierReturn(
        int $returnId
    ): ReturnTransaction {
        return DB::transaction(function () use ($returnId) {
            $return = ReturnTransaction::lockForUpdate()
                ->findOrFail($returnId);

            if (
                $return->return_type !== 'supplier_return' ||
                $return->status !== 'approved'
            ) {
                throw new RuntimeException(
                    'Return supplier belum disetujui.'
                );
            }

            $item = InventoryItem::withoutGlobalScopes()
                ->lockForUpdate()
                ->findOrFail($return->inventory_item_id);

            if ($item->stock < $return->quantity) {
                throw new RuntimeException(
                    "Stok {$item->sku_code} tidak mencukupi."
                );
            }

            $before = (int) $item->stock;

            $item->stock = $before - $return->quantity;
            $item->save();

            $return->update([
                'status' => 'posted',
                'posted_at' => now(),
            ]);

            $this->movement(
                $item,
                'supplier_return',
                'OUT',
                $return->quantity,
                $before,
                $item->stock,
                ReturnTransaction::class,
                $return->id,
                $return->transaction_number,
                'Barang dikembalikan ke supplier'
            );

            ActivityLog::record(
                title: "Return supplier diposting: {$return->transaction_number}",
                description: "{$item->sku_code} -{$return->quantity} {$item->unit}",
                type: 'success'
            );

            return $return;
        }, 3);
    }

    public function recordMovement(
        InventoryItem $item,
        string $movementType,
        string $direction,
        int $quantity,
        int $before,
        int $after,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $referenceNumber = null,
        ?string $notes = null
    ): StockMovement {
        return $this->movement(
            $item,
            $movementType,
            $direction,
            $quantity,
            $before,
            $after,
            $referenceType,
            $referenceId,
            $referenceNumber,
            $notes
        );
    }

    private function movement(
        InventoryItem $item,
        string $type,
        string $direction,
        int $quantity,
        int $before,
        int $after,
        ?string $referenceType,
        ?int $referenceId,
        ?string $referenceNumber,
        ?string $notes
    ): StockMovement {
        return StockMovement::create([
            'inventory_item_id' => $item->id,
            'movement_type' => $type,
            'direction' => $direction,
            'quantity' => $quantity,
            'balance_before' => $before,
            'balance_after' => $after,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'reference_number' => $referenceNumber,
            'brand_snapshot' => $item->brand,
            'notes' => $notes,
            'created_by' => auth()->id(),
        ]);
    }

    private function number(string $prefix): string
    {
        return $prefix . '-' . now()->format('ymdHis') . '-' .
            Str::upper(Str::random(5));
    }
}