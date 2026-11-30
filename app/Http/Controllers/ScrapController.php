<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\InventoryItem;
use App\Models\ScrapTransaction;
use App\Services\InventoryTransactionService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

class ScrapController extends Controller
{
    public function index()
    {
        $items = InventoryItem::orderBy('name')->get();

        $query = ScrapTransaction::with([
            'item',
            'creator',
            'reviewer'
        ])->latest();

        $brand = session('active_brand');

        if ($brand && $brand !== 'ALL') {
            $query->where('brand_snapshot', $brand);
        }

        $summary = [
            'pending' => (clone $query)->where('status', 'pending')->count(),
            'approved' => (clone $query)->where('status', 'approved')->count(),
            'rejected' => (clone $query)->where('status', 'rejected')->count(),
        ];

        $transactions = $query->paginate(15)->withQueryString();

        return view('scrap.index', compact(
            'items',
            'transactions',
            'summary'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'inventory_item_id' => [
                'required',
                'integer',
                'exists:inventory_items,id'
            ],
            'quantity' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $item = InventoryItem::findOrFail(
            $data['inventory_item_id']
        );

        if ($item->stock < $data['quantity']) {
            return back()->withErrors([
                'quantity' => "Jumlah scrap melebihi stok tersedia ({$item->stock} {$item->unit})."
            ])->withInput();
        }

        $scrap = ScrapTransaction::create([
            'transaction_number' =>
                'SCR-' . now()->format('ymdHis') . '-' .
                Str::upper(Str::random(6)),

            'inventory_item_id' => $item->id,
            'sku_snapshot' => $item->sku_code,
            'name_snapshot' => $item->name,
            'brand_snapshot' => $item->brand,
            'quantity' => $data['quantity'],
            'unit' => $item->unit,
            'reason' => $data['reason'],
            'description' => $data['description'] ?? null,
            'status' => 'pending',
            'created_by' => auth()->id(),
        ]);

        ActivityLog::record(
            title: "Pengajuan scrap dibuat: {$scrap->transaction_number}",
            description: "{$item->sku_code} ({$scrap->quantity} {$item->unit}) menunggu persetujuan.",
            type: 'warning'
        );

        return redirect()
            ->route('scrap.index')
            ->with(
                'success',
                "Pengajuan {$scrap->transaction_number} berhasil dibuat. Stok belum dikurangi."
            );
    }

    public function approve(
        Request $request,
        ScrapTransaction $scrap,
        InventoryTransactionService $service
    ) {
        $this->ensureApprover();

        $data = $request->validate([
            'review_notes' => [
                'nullable',
                'string',
                'max:1000'
            ]
        ]);

        try {
            $service->approveScrap(
                $scrap->id,
                $data['review_notes'] ?? null
            );
        } catch (RuntimeException $e) {
            return back()->withErrors([
                'scrap' => $e->getMessage()
            ]);
        }

        return back()->with(
            'success',
            "Scrap {$scrap->transaction_number} disetujui dan stok telah dikurangi."
        );
    }

    public function reject(
        Request $request,
        ScrapTransaction $scrap,
        InventoryTransactionService $service
    ) {
        $this->ensureApprover();

        $data = $request->validate([
            'review_notes' => [
                'required',
                'string',
                'max:1000'
            ]
        ]);

        try {
            $service->rejectScrap(
                $scrap->id,
                $data['review_notes']
            );
        } catch (RuntimeException $e) {
            return back()->withErrors([
                'scrap' => $e->getMessage()
            ]);
        }

        return back()->with(
            'success',
            "Pengajuan scrap {$scrap->transaction_number} ditolak."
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
            'Hanya Kepala Gudang atau IT Administrator yang dapat memproses approval.'
        );
    }
}