<?php

namespace App\Http\Controllers;

use App\Models\AssemblyTransaction;
use App\Models\InventoryItem;
use App\Services\InventoryTransactionService;
use Illuminate\Http\Request;
use RuntimeException;

class AssemblyController extends Controller
{
    public function index()
    {
        $items = InventoryItem::query()
            ->with('assemblyComponents.componentItem')
            ->orderBy('name')
            ->get();

        $query = AssemblyTransaction::with(['items', 'creator'])
            ->latest();

        $brand = session('active_brand');

        if ($brand && $brand !== 'ALL') {
            $query->where('product_brand_snapshot', $brand);
        }

        $transactions = $query->paginate(15)->withQueryString();

        return view('assembly.index', compact(
            'items',
            'transactions'
        ));
    }

    public function store(
        Request $request,
        InventoryTransactionService $service
    ) {
        $validated = $request->validate([
            'product_item_id' => [
                'required',
                'integer',
                'exists:inventory_items,id',
            ],
            'quantity' => [
                'required',
                'integer',
                'min:1',
                'max:100000',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $product = InventoryItem::query()
            ->findOrFail($validated['product_item_id']);

        try {
            $transaction = $service->assemble(
                $product->id,
                (int) $validated['quantity'],
                $validated['notes'] ?? null
            );
        } catch (RuntimeException $e) {
            return back()
                ->withErrors(['quantity' => $e->getMessage()])
                ->withInput();
        }

        return redirect()
            ->route('assembly.index')
            ->with(
                'success',
                "Assembly {$transaction->transaction_number} berhasil diposting."
            );
    }
}