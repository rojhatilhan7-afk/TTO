<?php

namespace App\Http\Controllers;

use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StockMovementController extends Controller
{
    public function __construct(private readonly StockService $stockService) {}

    public function index(Request $request)
    {
        $movements = StockMovement::query()
            ->with(['stockItem', 'warehouse', 'toWarehouse', 'user'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->string('q')->trim()->toString();
                $q->where(function ($w) use ($term) {
                    $w->where('reference', 'like', "%{$term}%")
                        ->orWhere('note', 'like', "%{$term}%")
                        ->orWhereHas('stockItem', fn ($s) => $s->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%"));
                });
            })
            ->when($request->filled('stock_item_id'), fn ($q) => $q->where('stock_item_id', $request->integer('stock_item_id')))
            ->when($request->filled('warehouse_id'), function ($q) use ($request) {
                $wId = $request->integer('warehouse_id');
                $q->where(fn ($w) => $w->where('warehouse_id', $wId)->orWhere('to_warehouse_id', $wId));
            })
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')->toString()))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date('date_to')))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('stok.hareketler', [
            'movements' => $movements,
            'warehouses' => Warehouse::orderBy('name')->get(),
            'items' => StockItem::orderBy('name')->get(['id', 'name', 'code']),
            'types' => StockMovement::types(),
        ]);
    }

    public function store(Request $request, StockItem $stok): RedirectResponse
    {
        $type = $request->string('type')->toString();

        $rules = [
            'type' => ['required', 'in:giris,cikis,transfer,sayim,duzeltme'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'reference' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:1000'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
        ];

        if ($type === 'transfer') {
            $rules['to_warehouse_id'] = ['required', 'exists:warehouses,id', 'different:warehouse_id'];
            $rules['quantity'] = ['required', 'numeric', 'gt:0'];
        } elseif ($type === 'sayim') {
            $rules['quantity'] = ['required', 'numeric', 'min:0'];
        } elseif ($type === 'duzeltme') {
            $rules['quantity'] = ['required', 'numeric', 'not_in:0'];
        } else {
            $rules['quantity'] = ['required', 'numeric', 'gt:0'];
        }

        $data = $request->validate($rules, [
            'to_warehouse_id.different' => 'Kaynak ve hedef depo aynı olamaz.',
            'quantity.not_in' => 'Düzeltme miktarı 0 olamaz.',
        ]);

        $warehouse = Warehouse::findOrFail($data['warehouse_id']);
        $qty = (float) $data['quantity'];
        $ref = $data['reference'] ?? null;
        $note = $data['note'] ?? null;
        $price = isset($data['unit_price']) && $data['unit_price'] !== '' ? (float) $data['unit_price'] : null;

        match ($data['type']) {
            'giris' => $this->stockService->in($stok, $warehouse, $qty, $price, $ref, $note),
            'cikis' => $this->stockService->out($stok, $warehouse, $qty, $price, $ref, $note),
            'transfer' => $this->stockService->transfer($stok, $warehouse, Warehouse::findOrFail($data['to_warehouse_id']), $qty, $ref, $note),
            'sayim' => $this->stockService->count($stok, $warehouse, $qty, $ref, $note),
            'duzeltme' => $this->stockService->adjust($stok, $warehouse, $qty, $ref, $note),
        };

        $label = StockMovement::types()[$data['type']] ?? 'Stok hareketi';

        return redirect()->route('stok.show', $stok)->with('success', "{$label} işlemi kaydedildi.");
    }
}
