<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetMaintenance;
use App\Models\Personnel;
use App\Services\AssetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AssetOperationController extends Controller
{
    public function __construct(private readonly AssetService $assetService) {}

    public function assignments(Request $request)
    {
        $assignments = AssetAssignment::query()
            ->with(['asset', 'personnel', 'assignedBy'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->string('q')->trim()->toString();
                $q->where(function ($w) use ($term) {
                    $w->whereHas('asset', fn ($a) => $a->where('name', 'like', "%{$term}%")->orWhere('asset_no', 'like', "%{$term}%"))
                        ->orWhereHas('personnel', fn ($p) => $p->where('first_name', 'like', "%{$term}%")->orWhere('last_name', 'like', "%{$term}%"));
                });
            })
            ->when($request->filled('personnel_id'), fn ($q) => $q->where('personnel_id', $request->integer('personnel_id')))
            ->when($request->filled('state'), function ($q) use ($request) {
                if ($request->state === 'aktif') {
                    $q->whereNull('returned_at');
                } elseif ($request->state === 'iade') {
                    $q->whereNotNull('returned_at');
                }
            })
            ->orderByDesc('assigned_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('demirbas.zimmetler', [
            'assignments' => $assignments,
            'personnel' => Personnel::orderBy('first_name')->orderBy('last_name')->get(),
        ]);
    }

    public function maintenances(Request $request)
    {
        $maintenances = AssetMaintenance::query()
            ->with(['asset', 'createdBy'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->string('q')->trim()->toString();
                $q->where(function ($w) use ($term) {
                    $w->where('description', 'like', "%{$term}%")
                        ->orWhere('vendor', 'like', "%{$term}%")
                        ->orWhereHas('asset', fn ($a) => $a->where('name', 'like', "%{$term}%")->orWhere('asset_no', 'like', "%{$term}%"));
                });
            })
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')->toString()))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('demirbas.bakimlar', [
            'maintenances' => $maintenances,
            'types' => AssetMaintenance::types(),
            'statuses' => AssetMaintenance::statuses(),
        ]);
    }

    public function assign(Request $request, Asset $demirbas): RedirectResponse
    {
        $data = $request->validate([
            'personnel_id' => ['required', 'exists:personnel,id'],
            'assigned_at' => ['nullable', 'date'],
            'delivery_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $personnel = Personnel::findOrFail($data['personnel_id']);
        $this->assetService->assign($demirbas, $personnel, $data['delivery_note'] ?? null, $data['assigned_at'] ?? null);

        return redirect()->route('demirbas.show', $demirbas)->with('success', "Demirbaş {$personnel->full_name} personeline zimmetlendi.");
    }

    public function returnAsset(Request $request, Asset $demirbas): RedirectResponse
    {
        $data = $request->validate([
            'returned_at' => ['nullable', 'date'],
            'condition_on_return' => ['nullable', 'string', 'max:120'],
            'return_note' => ['nullable', 'string', 'max:1000'],
            'new_status' => ['nullable', 'in:aktif,bakimda,ariza,hurda'],
        ]);

        $this->assetService->returnAsset(
            $demirbas,
            $data['return_note'] ?? null,
            $data['condition_on_return'] ?? null,
            $data['returned_at'] ?? null,
            $data['new_status'] ?? 'aktif',
        );

        return redirect()->route('demirbas.show', $demirbas)->with('success', 'Demirbaş iade alındı.');
    }

    public function transfer(Request $request, Asset $demirbas): RedirectResponse
    {
        $data = $request->validate([
            'personnel_id' => ['required', 'exists:personnel,id'],
            'condition_on_return' => ['nullable', 'string', 'max:120'],
            'return_note' => ['nullable', 'string', 'max:1000'],
            'delivery_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $newPersonnel = Personnel::findOrFail($data['personnel_id']);
        $this->assetService->transfer(
            $demirbas,
            $newPersonnel,
            $data['return_note'] ?? null,
            $data['condition_on_return'] ?? null,
            $data['delivery_note'] ?? null,
        );

        return redirect()->route('demirbas.show', $demirbas)->with('success', "Demirbaş {$newPersonnel->full_name} personeline devredildi.");
    }

    public function location(Request $request, Asset $demirbas): RedirectResponse
    {
        $data = $request->validate([
            'location' => ['nullable', 'string', 'max:180'],
            'unit' => ['nullable', 'string', 'max:120'],
        ]);

        $this->assetService->changeLocation($demirbas, $data['location'] ?? null, $data['unit'] ?? null);

        return redirect()->route('demirbas.show', $demirbas)->with('success', 'Demirbaş konumu güncellendi.');
    }

    public function storeMaintenance(Request $request, Asset $demirbas): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:bakim,onarim'],
            'started_at' => ['required', 'date'],
            'completed_at' => ['nullable', 'date', 'after_or_equal:started_at'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'vendor' => ['nullable', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:2000'],
            'status' => ['required', 'in:planli,devam,tamamlandi'],
        ]);

        $this->assetService->openMaintenance($demirbas, $data);

        return redirect()->route('demirbas.show', $demirbas)->with('success', 'Bakım/onarım kaydı oluşturuldu.');
    }

    public function completeMaintenance(Request $request, AssetMaintenance $bakim): RedirectResponse
    {
        $data = $request->validate([
            'completed_at' => ['nullable', 'date'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->assetService->completeMaintenance($bakim, $data);

        return back()->with('success', 'Bakım/onarım kaydı tamamlandı.');
    }
}
