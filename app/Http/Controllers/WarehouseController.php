<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    public function index(Request $request)
    {
        $warehouses = Warehouse::query()
            ->withCount(['stockLevels as item_count' => fn ($q) => $q->where('quantity', '>', 0)])
            ->withSum('stockLevels as total_quantity', 'quantity')
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->string('q')->trim()->toString();
                $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%")->orWhere('location', 'like', "%{$term}%"));
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('stok.depolar', compact('warehouses'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:50', 'unique:warehouses,code'],
            'location' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        Warehouse::create($data);

        return redirect()->route('stok.depolar.index')->with('success', 'Depo oluşturuldu.');
    }

    public function update(Request $request, Warehouse $depo): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:50', 'unique:warehouses,code,'.$depo->id],
            'location' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ]);

        $depo->update($data);

        return redirect()->route('stok.depolar.index')->with('success', 'Depo güncellendi.');
    }

    public function destroy(Warehouse $depo): RedirectResponse
    {
        if ($depo->stockLevels()->exists() || $depo->movements()->exists() || $depo->incomingMovements()->exists()) {
            return back()->with('error', 'Bu depoya bağlı stok seviyesi veya stok hareketi bulunduğu için silinemez. Depoyu pasife alabilirsiniz.');
        }

        $depo->delete();

        return redirect()->route('stok.depolar.index')->with('success', 'Depo silindi.');
    }
}
