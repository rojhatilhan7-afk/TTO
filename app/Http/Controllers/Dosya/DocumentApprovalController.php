<?php

namespace App\Http\Controllers\Dosya;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\User;
use App\Notifications\AlertNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DocumentApprovalController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('durum', 'onay_bekliyor');
        $documents = Document::with(['uploader', 'approver'])
            ->when(in_array($status, array_keys(Document::approvalStatuses()), true), fn ($q) => $q->where('approval_status', $status))
            ->when($request->filled('module_key'), fn ($q) => $q->where('module_key', $request->module_key))
            ->latest('updated_at')
            ->paginate(20)->withQueryString();

        $counts = [
            'pending' => Document::where('approval_status', 'onay_bekliyor')->count(),
            'approved' => Document::where('approval_status', 'onaylandi')->count(),
            'rejected' => Document::where('approval_status', 'reddedildi')->count(),
        ];

        return view('dosya.onay', compact('documents', 'status', 'counts'));
    }

    public function approve(Request $request, Document $belge): RedirectResponse
    {
        $user = $request->user();
        if (! $belge->canBeApprovedBy($user)) {
            abort(403, 'Kendi yüklediğiniz dosyayı onaylayamazsınız veya onay yetkiniz bulunmuyor.');
        }

        $old = $belge->approval_status;
        $belge->update([
            'approval_status' => 'onaylandi',
            'approved_by' => $user->id,
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);

        AuditLog::record(
            'dosya',
            'update',
            "Belge “{$belge->name}” (v{$belge->current_version}) onaylandı",
            $belge,
            ['approval_status' => $old],
            ['approval_status' => 'onaylandi', 'approved_by' => $user->id]
        );

        if ($belge->uploaded_by && ($uploader = User::find($belge->uploaded_by))) {
            $uploader->notify(new AlertNotification([
                'key' => "doc-approved-{$belge->id}-v{$belge->current_version}",
                'title' => "Belgeniz onaylandı: {$belge->name}",
                'body' => "Onaylayan: {$user->name}",
                'tone' => 'success',
                'icon' => 'bi-file-earmark-check',
                'url' => route('dosya.show', $belge),
                'permission' => 'dosya.view',
            ]));
        }

        return back()->with('success', "“{$belge->name}” belgesi onaylandı.");
    }

    public function reject(Request $request, Document $belge): RedirectResponse
    {
        $user = $request->user();
        if (! $belge->canBeApprovedBy($user)) {
            abort(403, 'Kendi yüklediğiniz dosyayı reddedemezsiniz veya onay yetkiniz bulunmuyor.');
        }

        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'rejection_reason.required' => 'Ret gerekçesi zorunludur.',
            'rejection_reason.min' => 'Ret gerekçesi en az 5 karakter olmalıdır.',
        ]);

        $old = $belge->approval_status;
        $belge->update([
            'approval_status' => 'reddedildi',
            'approved_by' => $user->id,
            'approved_at' => now(),
            'rejection_reason' => $data['rejection_reason'],
        ]);

        AuditLog::record(
            'dosya',
            'update',
            "Belge “{$belge->name}” reddedildi: {$data['rejection_reason']}",
            $belge,
            ['approval_status' => $old],
            ['approval_status' => 'reddedildi', 'rejection_reason' => $data['rejection_reason']]
        );

        if ($belge->uploaded_by && ($uploader = User::find($belge->uploaded_by))) {
            $uploader->notify(new AlertNotification([
                'key' => "doc-rejected-{$belge->id}-v{$belge->current_version}-".now()->timestamp,
                'title' => "Belgeniz reddedildi: {$belge->name}",
                'body' => "Gerekçe: {$data['rejection_reason']}",
                'tone' => 'danger',
                'icon' => 'bi-file-earmark-x',
                'url' => route('dosya.show', $belge),
                'permission' => 'dosya.view',
            ]));
        }

        return back()->with('warning', "“{$belge->name}” belgesi reddedildi.");
    }
}
