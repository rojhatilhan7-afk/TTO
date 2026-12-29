<?php

namespace App\Http\Controllers\Yazisma;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CorrespondenceStatusHistory;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Email;
use App\Models\OfficialCorrespondence;
use App\Models\Personnel;
use App\Services\Correspondence\DocumentNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OfficialCorrespondenceController extends Controller
{
    public function expectedIndex(Request $request)
    {
        return $this->listing($request, 'expected');
    }

    public function outgoingIndex(Request $request)
    {
        return $this->listing($request, 'outgoing');
    }

    private function listing(Request $request, string $direction)
    {
        $items = OfficialCorrespondence::with(['responsible', 'preparedBy', 'approvedBy'])
            ->visibleTo($request->user())
            ->where('direction', $direction)
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('tracking_no', 'like', "%{$request->q}%")
                ->orWhere('institution', 'like', "%{$request->q}%")
                ->orWhere('contact_person', 'like', "%{$request->q}%")
                ->orWhere('subject', 'like', "%{$request->q}%")
                ->orWhere('project_ref', 'like', "%{$request->q}%")
                ->orWhere('event_ref', 'like', "%{$request->q}%")))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->priority))
            ->when($request->filled('personnel_id'), fn ($q) => $q->where('responsible_personnel_id', $request->personnel_id))
            ->when($request->filled('geciken'), fn ($q) => $q->overdue())
            ->when($request->filled('from'), fn ($q) => $q->whereDate('letter_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('letter_date', '<=', $request->to))
            ->latest('id')
            ->paginate(20)->withQueryString();

        return view('yazisma.resmi.index', [
            'direction' => $direction,
            'items' => $items,
            'statuses' => $direction === 'expected' ? OfficialCorrespondence::expectedStatuses() : OfficialCorrespondence::outgoingStatuses(),
            'priorities' => OfficialCorrespondence::priorities(),
            'personnel' => Personnel::orderBy('first_name')->get(),
        ]);
    }

    public function createExpected()
    {
        return $this->formView(new OfficialCorrespondence(['direction' => 'expected', 'priority' => 'normal', 'status' => 'hazirlik', 'letter_date' => now()]), 'expected');
    }

    public function createOutgoing()
    {
        return $this->formView(new OfficialCorrespondence(['direction' => 'outgoing', 'priority' => 'normal', 'status' => 'taslak', 'letter_date' => now(), 'expects_reply' => false]), 'outgoing');
    }

    public function edit(Request $request, OfficialCorrespondence $yazi)
    {
        abort_unless($yazi->isAccessibleBy($request->user()), 403);

        return $this->formView($yazi, $yazi->direction);
    }

    private function formView(OfficialCorrespondence $item, string $direction)
    {
        return view('yazisma.resmi.form', [
            'item' => $item,
            'direction' => $direction,
            'statuses' => $direction === 'expected' ? OfficialCorrespondence::expectedStatuses() : OfficialCorrespondence::outgoingStatuses(),
            'priorities' => OfficialCorrespondence::priorities(),
            'signatureStatuses' => OfficialCorrespondence::signatureStatuses(),
            'deliveryMethods' => OfficialCorrespondence::deliveryMethods(),
            'proofTypes' => OfficialCorrespondence::proofTypes(),
            'proofStatuses' => OfficialCorrespondence::proofStatuses(),
            'personnel' => Personnel::active()->orderBy('first_name')->get(),
        ]);
    }

    public function store(Request $request, DocumentNumberService $numberService): RedirectResponse
    {
        $direction = $request->input('direction') === 'outgoing' ? 'outgoing' : 'expected';
        $data = $this->validated($request, $direction);
        $data['direction'] = $direction;
        $data['created_by'] = $request->user()->id;
        $data['status'] = $direction === 'expected' ? ($data['status'] ?? 'hazirlik') : ($data['status'] ?? 'taslak');
        if (empty($data['tracking_no'])) {
            $data['tracking_no'] = $numberService->nextForOfficial($direction);
        }

        $item = OfficialCorrespondence::create($data);
        CorrespondenceStatusHistory::log($item, null, $item->status, 'Kayıt oluşturuldu');

        if ($request->hasFile('attachment')) {
            $this->storeAttachment($item, $request->file('attachment'), $request->user()->id);
        }

        return redirect()->route($direction === 'expected' ? 'yazisma.beklenen.show' : 'yazisma.gonderilen.show', $item)
            ->with('success', 'Resmî yazı kaydı oluşturuldu: '.$item->tracking_no);
    }

    public function show(Request $request, OfficialCorrespondence $yazi)
    {
        abort_unless($yazi->isAccessibleBy($request->user()), 403);
        $yazi->load(['responsible', 'preparedBy', 'approvedBy', 'emails.account', 'registers', 'documents', 'statusHistories.user', 'creator']);

        $allStatuses = $yazi->direction === 'expected' ? OfficialCorrespondence::expectedStatuses() : OfficialCorrespondence::outgoingStatuses();
        $allowedNext = collect($yazi->allowedNextStatuses())->mapWithKeys(fn ($k) => [$k => $allStatuses[$k] ?? $k])->all();
        $unlinkedEmails = Email::visibleTo($request->user())->whereNull('official_correspondence_id')->latest('id')->limit(30)->get();

        return view('yazisma.resmi.show', [
            'item' => $yazi,
            'allowedNext' => $allowedNext,
            'unlinkedEmails' => $unlinkedEmails,
            'proofTypes' => OfficialCorrespondence::proofTypes(),
            'proofStatuses' => OfficialCorrespondence::proofStatuses(),
            'deliveryMethods' => OfficialCorrespondence::deliveryMethods(),
        ]);
    }

    public function update(Request $request, OfficialCorrespondence $yazi): RedirectResponse
    {
        abort_unless($yazi->isAccessibleBy($request->user()), 403);
        $data = $this->validated($request, $yazi->direction, $yazi);
        $yazi->update($data);

        if ($request->hasFile('attachment')) {
            $this->storeAttachment($yazi, $request->file('attachment'), $request->user()->id);
        }

        return redirect()->route($yazi->direction === 'expected' ? 'yazisma.beklenen.show' : 'yazisma.gonderilen.show', $yazi)
            ->with('success', 'Resmî yazı güncellendi.');
    }

    public function transition(Request $request, OfficialCorrespondence $yazi): RedirectResponse
    {
        abort_unless($yazi->isAccessibleBy($request->user()), 403);

        $data = $request->validate([
            'status' => ['required', 'string'],
            'note' => ['nullable', 'string', 'max:1000'],
            'response_date' => ['nullable', 'date'],
            'result_note' => ['nullable', 'string', 'max:2000'],
            'related_email_id' => ['nullable', 'exists:emails,id'],
            'delivery_proof_type' => ['nullable', 'in:'.implode(',', array_keys(OfficialCorrespondence::proofTypes()))],
            'delivery_proof_status' => ['nullable', 'in:'.implode(',', array_keys(OfficialCorrespondence::proofStatuses()))],
            'delivery_proof_note' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! in_array($data['status'], $yazi->allowedNextStatuses(), true)) {
            return back()->with('error', "Geçersiz durum geçişi: {$yazi->status_label} → {$data['status']}");
        }

        if (in_array($data['status'], ['onaylandi', 'imzalandi'], true)) {
            $this->authorize('correspondence.approve');
        }
        if (in_array($data['status'], ['gonderildi', 'talep_gonderildi'], true)) {
            $this->authorize('correspondence.send');
        }

        $prev = $yazi->status;
        $updates = ['status' => $data['status']];

        if (in_array($data['status'], ['cevap_alindi', 'kismi_cevap_alindi', 'cevaplandi'], true)) {
            $updates['response_date'] = $data['response_date'] ?? now()->toDateString();
        }
        if ($data['status'] === 'gonderildi' && ! $yazi->sent_at) {
            $updates['sent_at'] = now();
        }
        if (! empty($data['result_note'])) {
            $updates['result_note'] = $data['result_note'];
        }
        if (! empty($data['delivery_proof_type'])) {
            $updates['delivery_proof_type'] = $data['delivery_proof_type'];
            $updates['delivery_proof_date'] = now();
        }
        if (! empty($data['delivery_proof_status'])) {
            $updates['delivery_proof_status'] = $data['delivery_proof_status'];
        }
        if (! empty($data['delivery_proof_note'])) {
            $updates['delivery_proof_note'] = $data['delivery_proof_note'];
        }

        $yazi->update($updates);

        if (! empty($data['related_email_id'])) {
            Email::whereKey($data['related_email_id'])->update(['official_correspondence_id' => $yazi->id]);
        }

        CorrespondenceStatusHistory::log($yazi, $prev, $data['status'], $data['note'] ?? null);
        AuditLog::record('yazisma', 'update', "{$yazi->tracking_no} durumu değişti: {$prev} → {$data['status']}", $yazi, ['status' => $prev], ['status' => $data['status']]);

        return back()->with('success', 'Yazı durumu güncellendi.');
    }

    public function attachDocument(Request $request, OfficialCorrespondence $yazi): RedirectResponse
    {
        abort_unless($yazi->isAccessibleBy($request->user()), 403);
        $request->validate([
            'attachment' => ['required', 'file', 'max:20480', 'mimes:'.implode(',', Document::ALLOWED_EXTENSIONS)],
        ]);

        $this->storeAttachment($yazi, $request->file('attachment'), $request->user()->id);

        return back()->with('success', 'Belge resmî yazıya eklendi ve güvenli arşive kaydedildi.');
    }

    public function destroy(Request $request, OfficialCorrespondence $yazi): RedirectResponse
    {
        abort_unless($yazi->isAccessibleBy($request->user()), 403);
        $direction = $yazi->direction;
        $yazi->delete();

        return redirect()->route($direction === 'expected' ? 'yazisma.beklenen.index' : 'yazisma.gonderilen.index')
            ->with('success', 'Resmî yazı silindi.');
    }

    private function validated(Request $request, string $direction, ?OfficialCorrespondence $item = null): array
    {
        return $request->validate([
            'tracking_no' => ['nullable', 'string', 'max:60', 'unique:official_correspondences,tracking_no'.($item ? ",{$item->id}" : '')],
            'institution' => ['required', 'string', 'max:190'],
            'institution_unit' => ['nullable', 'string', 'max:160'],
            'contact_person' => ['nullable', 'string', 'max:140'],
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'expected_document_type' => ['nullable', 'string', 'max:120'],
            'letter_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'response_date' => ['nullable', 'date'],
            'priority' => ['required', 'in:dusuk,normal,yuksek,acil'],
            'is_private' => ['sometimes', 'boolean'],
            'expects_reply' => ['sometimes', 'boolean'],
            'responsible_personnel_id' => ['nullable', 'exists:personnel,id'],
            'prepared_by_id' => ['nullable', 'exists:personnel,id'],
            'approved_by_id' => ['nullable', 'exists:personnel,id'],
            'signature_status' => ['nullable', 'in:'.implode(',', array_keys(OfficialCorrespondence::signatureStatuses()))],
            'delivery_method' => ['nullable', 'in:'.implode(',', array_keys(OfficialCorrespondence::deliveryMethods()))],
            'delivery_proof_type' => ['nullable', 'in:'.implode(',', array_keys(OfficialCorrespondence::proofTypes()))],
            'delivery_proof_status' => ['nullable', 'in:'.implode(',', array_keys(OfficialCorrespondence::proofStatuses()))],
            'delivery_proof_note' => ['nullable', 'string', 'max:1000'],
            'result_note' => ['nullable', 'string', 'max:2000'],
            'project_ref' => ['nullable', 'string', 'max:140'],
            'event_ref' => ['nullable', 'string', 'max:140'],
            'attachment' => ['nullable', 'file', 'max:20480', 'mimes:'.implode(',', Document::ALLOWED_EXTENSIONS)],
        ]);
    }

    private function storeAttachment(OfficialCorrespondence $item, $file, int $userId): void
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $storedPath = $file->storeAs('documents/correspondence/'.now()->format('Y/m'), Str::random(40).'.'.$ext, 'local');
        $originalName = Str::limit(basename($file->getClientOriginalName()), 180, '');

        $doc = Document::create([
            'name' => pathinfo($originalName, PATHINFO_FILENAME) ?: $item->tracking_no,
            'original_name' => $originalName,
            'path' => $storedPath,
            'mime' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize(),
            'extension' => $ext,
            'current_version' => 1,
            'status' => 'aktif',
            'attachable_type' => 'resmi_yazi',
            'attachable_id' => $item->id,
            'uploaded_by' => $userId,
        ]);

        DocumentVersion::create([
            'document_id' => $doc->id,
            'version' => 1,
            'path' => $storedPath,
            'original_name' => $originalName,
            'mime' => $doc->mime,
            'size' => $doc->size,
            'uploaded_by' => $userId,
            'note' => "Resmî yazı ({$item->tracking_no}) eki",
        ]);

        AuditLog::record('dosya', 'upload', "Resmî yazı eki yüklendi: {$originalName}", $doc);
    }
}
