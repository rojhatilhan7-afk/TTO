<?php

namespace App\Http\Controllers;

use App\Models\StockItem;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockItemController extends Controller
{
    public function __construct(private readonly StockService $stockService) {}

    public function index(Request $request)
    {
        $items = StockItem::query()
            ->with(['levels.warehouse'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->string('q')->trim()->toString();
                $q->where(fn ($w) => $w
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%")
                    ->orWhere('barcode', 'like', "%{$term}%")
                    ->orWhere('brand', 'like', "%{$term}%")
                    ->orWhere('model', 'like', "%{$term}%"));
            })
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')->toString()))
            ->when($request->filled('warehouse_id'), fn ($q) => $q->whereHas('levels', fn ($l) => $l->where('warehouse_id', $request->integer('warehouse_id'))->where('quantity', '>', 0)))
            ->when($request->filled('status'), function ($q) use ($request) {
                if ($request->status === 'aktif') {
                    $q->where('is_active', true);
                } elseif ($request->status === 'pasif') {
                    $q->where('is_active', false);
                }
            })
            ->when($request->boolean('critical'), fn ($q) => $q->critical())
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $categories = StockItem::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $warehouses = Warehouse::orderBy('name')->get();

        $stats = [
            'total_items' => StockItem::count(),
            'active_items' => StockItem::active()->count(),
            'critical_count' => StockItem::active()->critical()->count(),
            'warehouse_count' => Warehouse::active()->count(),
            'total_value' => (float) StockItem::active()
                ->selectRaw('COALESCE(SUM(quantity * unit_price * (1 + vat_rate / 100)), 0) as total')
                ->value('total'),
        ];

        return view('stok.index', compact('items', 'categories', 'warehouses', 'stats'));
    }

    public function create()
    {
        return view('stok.form', [
            'item' => new StockItem([
                'unit' => 'Adet',
                'min_stock' => 0,
                'unit_price' => 0,
                'vat_rate' => 20,
                'is_active' => true,
            ]),
            'warehouses' => Warehouse::active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $initialQty = (float) ($data['initial_quantity'] ?? 0);
        $warehouseId = $data['warehouse_id'] ?? null;
        unset($data['initial_quantity'], $data['warehouse_id']);

        $item = DB::transaction(function () use ($data, $initialQty, $warehouseId) {
            $item = StockItem::create(array_merge($data, ['quantity' => 0]));

            if ($initialQty > 0 && $warehouseId) {
                $warehouse = Warehouse::findOrFail($warehouseId);
                $this->stockService->in($item, $warehouse, $initialQty, (float) $item->unit_price, 'AÇILIŞ', 'Açılış stoğu');
            }

            return $item;
        });

        return redirect()->route('stok.show', $item)->with('success', 'Stok ürünü oluşturuldu.');
    }

    public function show(StockItem $stok)
    {
        $stok->load(['levels.warehouse']);
        $movements = $stok->movements()->with(['warehouse', 'toWarehouse', 'user'])->paginate(20);
        $warehouses = Warehouse::active()->orderBy('name')->get();

        return view('stok.show', [
            'item' => $stok,
            'movements' => $movements,
            'warehouses' => $warehouses,
        ]);
    }

    public function edit(StockItem $stok)
    {
        return view('stok.form', [
            'item' => $stok,
            'warehouses' => Warehouse::active()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, StockItem $stok): RedirectResponse
    {
        $data = $this->validated($request, $stok);
        unset($data['initial_quantity'], $data['warehouse_id']);

        $stok->update($data);

        return redirect()->route('stok.show', $stok)->with('success', 'Stok ürünü güncellendi.');
    }

    public function destroy(StockItem $stok): RedirectResponse
    {
        if ($stok->movements()->exists()) {
            return back()->with('error', 'Bu ürüne ait stok hareketi bulunduğu için silinemez. Bunun yerine ürünü pasife alabilirsiniz.');
        }

        if ($stok->levels()->where('quantity', '!=', 0)->exists()) {
            return back()->with('error', 'Depolarda bakiyesi bulunan ürün silinemez. Önce stokları sıfırlayın veya ürünü pasife alın.');
        }

        $stok->levels()->delete();
        $stok->delete();

        return redirect()->route('stok.index')->with('success', 'Stok ürünü silindi.');
    }

    private function validated(Request $request, ?StockItem $item = null): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:180'],
            'code' => ['required', 'string', 'max:60', 'unique:stock_items,code'.($item ? ",{$item->id}" : '')],
            'barcode' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'unit' => ['required', 'string', 'max:30'],
            'min_stock' => ['nullable', 'numeric', 'min:0'],
            'max_stock' => ['nullable', 'numeric', 'min:0'],
            'supplier' => ['nullable', 'string', 'max:180'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'vat_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['required', 'boolean'],
        ];

        if (! $item) {
            $rules['initial_quantity'] = ['nullable', 'numeric', 'min:0'];
            $rules['warehouse_id'] = ['nullable', 'exists:warehouses,id'];
        }

        $data = $request->validate($rules);

        if (! $item && (float) ($data['initial_quantity'] ?? 0) > 0 && empty($data['warehouse_id'])) {
            $request->validate(
                ['warehouse_id' => ['required']],
                ['warehouse_id.required' => 'Başlangıç miktarı girildiğinde depo seçilmelidir.'],
            );
        }

        $data['min_stock'] = $data['min_stock'] ?? 0;
        $data['unit_price'] = $data['unit_price'] ?? 0;
        $data['vat_rate'] = $data['vat_rate'] ?? 20;

        return $data;
    }
}
