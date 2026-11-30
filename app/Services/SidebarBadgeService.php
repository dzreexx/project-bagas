<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SidebarBadgeService
{
    public function counts(): array
    {
        $empty = [
            'inventory' => 0,
            'inbound' => 0,
            'outbound' => 0,
            'scrap' => 0,
            'returns' => 0,
            'shipments' => 0,
        ];

        $user = Auth::user();

        if (!$user) {
            return $empty;
        }

        $brand = session('active_brand');

        $isGlobalBrand = !$brand || $brand === 'ALL';

        $isApprover = in_array(
            $user->role,
            ['Kepala Gudang', 'IT Administrator'],
            true
        );

        /*
         * 1. STOK & INVENTARIS
         * Menghitung SKU yang sudah mencapai batas minimum.
         */
        if (Schema::hasTable('inventory_items')) {
            $inventory = DB::table('inventory_items')
                ->whereColumn('stock', '<=', 'min_stock');

            if (!$isGlobalBrand) {
                $inventory->where('brand', $brand);
            }

            $empty['inventory'] = $inventory->count();
        }

        /*
         * 2. BARANG MASUK
         * Menghitung inbound yang masih menunggu QC.
         */
        if (
            Schema::hasTable('inbound_orders') &&
            Schema::hasTable('inventory_items')
        ) {
            $inbound = DB::table('inbound_orders')
                ->join(
                    'inventory_items',
                    'inventory_items.id',
                    '=',
                    'inbound_orders.inventory_item_id'
                )
                ->where('inbound_orders.status', 'menunggu_qc')
                ->where('inbound_orders.stock_applied', false);

            if (!$isGlobalBrand) {
                $inbound->where(
                    'inventory_items.brand',
                    $brand
                );
            }

            $empty['inbound'] = $inbound->count();
        }

        /*
         * 3. BARANG KELUAR
         * Menghitung outbound yang masih menunggu picking.
         */
        if (
            Schema::hasTable('outbound_orders') &&
            Schema::hasTable('inventory_items')
        ) {
            $outbound = DB::table('outbound_orders')
                ->join(
                    'inventory_items',
                    'inventory_items.id',
                    '=',
                    'outbound_orders.inventory_item_id'
                )
                ->where(
                    'outbound_orders.status',
                    'picking_packing'
                )
                ->where(
                    'outbound_orders.stock_deducted',
                    false
                );

            if (!$isGlobalBrand) {
                $outbound->where(
                    'inventory_items.brand',
                    $brand
                );
            }

            $empty['outbound'] = $outbound->count();
        }

        /*
         * 4. SCRAP MANAGEMENT
         * Hanya approver yang melihat antrean approval.
         * Pengaju tidak dihitung sebagai reviewer untuk pengajuannya sendiri.
         */
        if (
            $isApprover &&
            Schema::hasTable('scrap_transactions')
        ) {
            $scrap = DB::table('scrap_transactions')
                ->where('status', 'pending')
                ->where(function ($query) use ($user) {
                    $query->whereNull('created_by')
                        ->orWhere('created_by', '!=', $user->id);
                });

            if (!$isGlobalBrand) {
                $scrap->where('brand_snapshot', $brand);
            }

            $empty['scrap'] = $scrap->count();
        }

        /*
         * 5. RETURN MANAGEMENT
         * Customer return menunggu inspeksi.
         * Supplier return menunggu approval.
         * Supplier return approved menunggu posting.
         */
        if (
            $isApprover &&
            Schema::hasTable('return_transactions')
        ) {
            $returns = DB::table('return_transactions')
                ->where(function ($query) use ($user) {

                    // Customer return menunggu inspeksi.
                    $query->where(function ($pending) use ($user) {
                        $pending->where(
                            'return_type',
                            'customer_return'
                        )
                        ->where(
                            'status',
                            'pending_inspection'
                        )
                        ->where(function ($creator) use ($user) {
                            $creator->whereNull('created_by')
                                ->orWhere(
                                    'created_by',
                                    '!=',
                                    $user->id
                                );
                        });
                    })

                    // Supplier return menunggu approval.
                    ->orWhere(function ($pending) use ($user) {
                        $pending->where(
                            'return_type',
                            'supplier_return'
                        )
                        ->where(
                            'status',
                            'pending_approval'
                        )
                        ->where(function ($creator) use ($user) {
                            $creator->whereNull('created_by')
                                ->orWhere(
                                    'created_by',
                                    '!=',
                                    $user->id
                                );
                        });
                    })

                    // Supplier return sudah disetujui dan siap diposting.
                    ->orWhere(function ($approved) {
                        $approved->where(
                            'return_type',
                            'supplier_return'
                        )
                        ->where('status', 'approved');
                    });
                });

            if (!$isGlobalBrand) {
                $returns->where('brand_snapshot', $brand);
            }

            $empty['returns'] = $returns->count();
        }

        /*
         * 6. PENGIRIMAN & ARMADA
         * Menghitung pengiriman yang sedang berjalan.
         */
        if (Schema::hasTable('shipments')) {
            $shipments = DB::table('shipments')
                ->where(
                    'shipments.status',
                    'dalam_perjalanan'
                );

            if (!$isGlobalBrand) {
                $shipments
                    ->join(
                        'outbound_orders',
                        'outbound_orders.id',
                        '=',
                        'shipments.outbound_order_id'
                    )
                    ->join(
                        'inventory_items',
                        'inventory_items.id',
                        '=',
                        'outbound_orders.inventory_item_id'
                    )
                    ->where(
                        'inventory_items.brand',
                        $brand
                    );
            }

            $empty['shipments'] = $shipments->count();
        }

        return $empty;
    }
}