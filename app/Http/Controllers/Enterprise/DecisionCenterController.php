<?php

namespace App\Http\Controllers\Enterprise;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ExecutiveAlert;
use App\Services\Enterprise\DecisionCenterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DecisionCenterController extends Controller
{
    public function index(Request $request, DecisionCenterService $service)
    {
        $service->scanAndSync();

        $metrics = $service->summaryMetrics();
        $alerts = ExecutiveAlert::with(['responsible', 'closer'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status), fn ($q) => $q->whereIn('status', ['acik', 'inceleniyor']))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->priority))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))
            ->orderByRaw("CASE priority WHEN 'kritik' THEN 1 WHEN 'yuksek' THEN 2 WHEN 'orta' THEN 3 ELSE 4 END")
            ->latest('id')
            ->paginate(20)->withQueryString();

        return view('karar.index', compact('metrics', 'alerts'));
    }

    public function close(Request $request, ExecutiveAlert $uyari): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:inceleniyor,cozuldu,kapatildi'],
            'closed_reason' => ['required', 'string', 'max:500'],
        ]);

        $uyari->update([
            'status' => $data['status'],
            'closed_reason' => $data['closed_reason'],
            'closed_by' => $request->user()->id,
            'closed_at' => now(),
        ]);

        AuditLog::record('karar', 'update', "Yönetici uyarısı güncellendi ({$uyari->title} → {$data['status']})", $uyari);

        return back()->with('success', 'Uyarı durumu güncellendi.');
    }
}
