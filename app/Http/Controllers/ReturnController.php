<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\InventoryItem;
use App\Models\ReturnTransaction;
use App\Services\InventoryTransactionService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

class ReturnController extends Controller
{
    public function index()
    {
        $items = InventoryItem::orderBy('name')->get();

        $query = ReturnTransaction::with([
            'item',
            'creator',
            'reviewer'
        ])->latest();

        $brand = session('active_brand');

        if ($brand && $brand !== 'ALL') {
            $query->where('brand_snapshot', $brand);
        }

        $summary = [
            'inspection' => (clone $query)
                ->where('status', 'pending_inspection')->count(),

            'approval' => (clone $query)
                ->where('status', 'pending_approval')->count(),

            'approved' => (clone $query)
                ->where('status', 'approved')->count(),
        ];

        $transactions = $query->paginate(15)->withQueryString();

        return view('returns.index', compact(
            'items',
            'transactions',
            'summary'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'return_type' => [
                'required',
                'in:customer_return,supplier_return'
            ],
            'inventory_item_id' => [
                'required',
                'integer',
                'exists:inventory_items,id'
            ],
            'quantity' => ['required', 'integer', 'min:1'],
            'partner_name' => ['required', 'string', 'max:150'],
            'reason' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $item = InventoryItem::findOrFail(
            $data['inventory_item_id']
        );

        if (
            $data['return_type'] === 'supplier_return' &&
            $item->stock < $data['quantity']
        ) {
            return back()->withErrors([
                'quantity' => "Jumlah return melebihi stok tersedia ({$item->stock} {$item->unit})."
            ])->withInput();
        }

        $type = $data['return_type'];

        $return = ReturnTransaction::create([
            'transaction_number' =>
                ($type === 'customer_return' ? 'RCU-' : 'RSU-') .
                now()->format('ymdHis') . '-' .
                Str::upper(Str::random(6)),

            'return_type' => $type,
            'inventory_item_id' => $item->id,
            'sku_snapshot' => $item->sku_code,
            'name_snapshot' => $item->name,
            'brand_snapshot' => $item->brand,
            'quantity' => $data['quantity'],
            'unit' => $item->unit,
            'partner_name' => $data['partner_name'],
            'reason' => $data['reason'],
            'condition_status' => 'belum_diperiksa',
            'description' => $data['description'] ?? null,

            'status' => $type === 'customer_return'
                ? 'pending_inspection'
                : 'pending_approval',

            'created_by' => auth()->id(),
        ]);

        ActivityLog::record(
            title: "Transaksi return dibuat: {$return->transaction_number}",
            description: "{$item->sku_code}, {$data['quantity']} {$item->unit}, {$type} dari/ke {$data['partner_name']}.",
            type: 'info'
        );

        return redirect()
            ->route('returns.index')
            ->with(
                'success',
                "Transaksi {$return->transaction_number} berhasil dicatat."
            );
    }

    public function reviewCustomer(
        Request $request,
        ReturnTransaction $return,
        InventoryTransactionService $service
    ) {
        $this->ensureApprover();

        $data = $request->validate([
            'decision' => [
                'required',
                'in:accept,reject'
            ],
            'review_notes' => [
                'nullable',
                'string',
                'max:1000'
            ],
        ]);

        try {
            $service->reviewCustomerReturn(
                $return->id,
                $data['decision'] === 'accept',
                $data['review_notes'] ?? null
            );
        } catch (RuntimeException $e) {
            return back()->withErrors([
                'return' => $e->getMessage()
            ]);
        }

        return back()->with(
            'success',
            $data['decision'] === 'accept'
                ? 'Return customer diterima dan stok bertambah.'
                : 'Return customer ditolak; stok tidak berubah.'
        );
    }

    public function reviewSupplier(
        Request $request,
        ReturnTransaction $return,
        InventoryTransactionService $service
    ) {
        $this->ensureApprover();

        $data = $request->validate([
            'decision' => [
                'required',
                'in:approve,reject'
            ],
            'review_notes' => [
                'required_if:decision,reject',
                'nullable',
                'string',
                'max:1000'
            ],
        ]);

        try {
            if ($data['decision'] === 'approve') {
                $service->approveSupplierReturn(
                    $return->id,
                    $data['review_notes'] ?? null
                );
            } else {
                $service->rejectSupplierReturn(
                    $return->id,
                    $data['review_notes']
                );
            }
        } catch (RuntimeException $e) {
            return back()->withErrors([
                'return' => $e->getMessage()
            ]);
        }

        return back()->with(
            'success',
            $data['decision'] === 'approve'
                ? 'Return supplier disetujui. Lanjutkan posting setelah barang dikirim.'
                : 'Return supplier ditolak.'
        );
    }

    public function postSupplier(
        ReturnTransaction $return,
        InventoryTransactionService $service
    ) {
        $this->ensureApprover();

        try {
            $service->postSupplierReturn($return->id);
        } catch (RuntimeException $e) {
            return back()->withErrors([
                'return' => $e->getMessage()
            ]);
        }

        return back()->with(
            'success',
            'Return supplier diposting dan stok telah dikurangi.'
        );
    }

    private function ensureApprover(): void
    {
        abort_unless(
            in_array(
                auth()->user()?->role,
                ['Kepala Gudang', 'IT Administrator'],
                true
            ),
            403,
            'Hanya Kepala Gudang atau IT Administrator yang dapat memproses transaksi ini.'
        );
    }
}