<?php

namespace App\Http\Controllers\Enterprise;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Personnel;
use App\Models\PersonnelLeave;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class HrLeaveController extends Controller
{
    public function index()
    {
        $leaves = PersonnelLeave::with('personnel')->latest('id')->paginate(20);
        $personnel = Personnel::orderBy('first_name')->get(['id', 'first_name', 'last_name', 'department']);

        return view('ik.izinler', compact('leaves', 'personnel'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'personnel_id' => ['required', 'exists:personnel,id'],
            'leave_type' => ['required', 'in:yillik,mazeret,hastalik,gorevlendirme'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $days = (int) Carbon::parse($data['start_date'])->diffInDays(Carbon::parse($data['end_date'])) + 1;
        PersonnelLeave::create(array_merge($data, [
            'days' => $days,
            'status' => 'onay_bekliyor',
            'created_by' => $request->user()->id,
        ]));

        return back()->with('success', 'İzin / görevlendirme talebi oluşturuldu.');
    }

    public function decide(Request $request, PersonnelLeave $izin): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:onaylandi,reddedildi'],
            'rejection_reason' => ['nullable', 'string', 'max:400'],
        ]);

        $izin->update([
            'status' => $data['decision'],
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'rejection_reason' => $data['rejection_reason'] ?? null,
        ]);
        AuditLog::record('ik', $data['decision'] === 'onaylandi' ? 'approve' : 'reject', "İzin/görevlendirme kararı (#{$izin->id}): {$data['decision']}", $izin);

        return back()->with('success', 'İzin / görevlendirme talebi güncellendi.');
    }
}
