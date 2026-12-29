<?php

namespace App\Http\Controllers\Yazisma;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CorrespondenceStatusHistory;
use App\Models\Document;
use App\Models\DocumentRegister;
use App\Models\DocumentVersion;
use App\Models\OfficialCorrespondence;
use App\Models\Personnel;
use App\Services\Correspondence\DocumentNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DocumentRegisterController extends Controller
{
    public function incomingIndex(Request $request)
    {
        return $this->listing($request, 'incoming');
    }

    public function outgoingIndex(Request $request)
    {
        return $this->listing($request, 'outgoing');
    }

    private function listing(Request $request, string $direction)
    {
        $items = DocumentRegister::with(['relatedPersonnel', 'preparedBy', 'approvedBy', 'correspondence'])
            ->visibleTo($request->user())
            ->where('direction', $direction)
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('register_no', 'like', "%{$request->q}%")
                ->orWhere('institution', 'like', "%{$request->q}%")
                ->orWhere('sender_or_recipient', 'like', "%{$request->q}%")
                ->orWhere('subject', 'like', "%{$request->q}%")))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('document_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('document_date', '<=', $request->to))
            ->latest('id')
            ->paginate(20)->withQueryString();

        return view('yazisma.evrak.index', [
            'direction' => $direction,
            'items' => $items,
            'statuses' => DocumentRegister::statuses(),
        ]);
    }

    public function create(Request $request)
    {
        $direction = $request->query('yon') === 'outgoing' ? 'outgoing' : 'incoming';

        return view('yazisma.evrak.form', [
            'item' => new DocumentRegister(['direction' => $direction, 'document_date' => now(), 'status' => 'kaydedildi']),
            'direction' => $direction,
            'personnel' => Personnel::active()->orderBy('first_name')->get(),
            'correspondences' => OfficialCorrespondence::visibleTo($request->user())->latest('id')->limit(50)->get(),
            'deliveryMethods' => OfficialCorrespondence::deliveryMethods(),
            'proofTypes' => OfficialCorrespondence::proofTypes(),
            'proofStatuses' => OfficialCorrespondence::proofStatuses(),
        ]);
    }

    public function store(Request $request, DocumentNumberService $numberService): RedirectResponse
    {
        $direction = $request->input('direction') === 'outgoing' ? 'outgoing' : 'incoming';

        $data = $request->validate([
            'register_no' => ['nullable', 'string', 'max:60', 'unique:document_registers,register_no'],
            'document_date' => ['required', 'date'],
            'received_or_sent_at' => ['nullable', 'date'],
            'institution' => ['required', 'string', 'max:190'],
            'sender_or_recipient' => ['nullable', 'string', 'max:160'],
            'subject' => ['required', 'string', 'max:255'],
            'document_type' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:120'],
            'delivery_method' => ['nullable', 'in:'.implode(',', array_keys(OfficialCorrespondence::deliveryMethods()))],
            'delivery_proof_type' => ['nullable', 'in:'.implode(',', array_keys(OfficialCorrespondence::proofTypes()))],
            'delivery_proof_status' => ['nullable', 'in:'.implode(',', array_keys(OfficialCorrespondence::proofStatuses()))],
            'delivery_proof_note' => ['nullable', 'string', 'max:1000'],
            'is_private' => ['sometimes', 'boolean'],
            'related_personnel_id' => ['nullable', 'exists:personnel,id'],
            'prepared_by_id' => ['nullable', 'exists:personnel,id'],
            'approved_by_id' => ['nullable', 'exists:personnel,id'],
            'official_correspondence_id' => ['nullable', 'exists:official_correspondences,id'],
            'result_note' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'max:20480', 'mimes:'.implode(',', Document::ALLOWED_EXTENSIONS)],
        ]);

        $data['direction'] = $direction;
        $data['status'] = 'kaydedildi';
        $data['created_by'] = $request->user()->id;
        if (empty($data['register_no'])) {
            $data['register_no'] = $numberService->nextForRegister($direction);
        }

        $record = DocumentRegister::create($data);
        CorrespondenceStatusHistory::log($record, null, 'kaydedildi', 'Evrak defterine kaydedildi');

        if ($request->hasFile('attachment')) {
            $this->storeAttachment($record, $request->file('attachment'), $request->user()->id);
        }

        return redirect()->route('yazisma.evrak.show', $record)->with('success', 'Evrak kaydedildi: '.$record->register_no);
    }

    public function show(Request $request, DocumentRegister $evrak)
    {
        abort_unless($evrak->isAccessibleBy($request->user()), 403);
        $evrak->load(['relatedPersonnel', 'preparedBy', 'approvedBy', 'correspondence', 'documents', 'statusHistories.user', 'creator']);

        return view('yazisma.evrak.show', [
            'item' => $evrak,
            'statuses' => DocumentRegister::statuses(),
        ]);
    }

    public function updateStatus(Request $request, DocumentRegister $evrak): RedirectResponse
    {
        abort_unless($evrak->isAccessibleBy($request->user()), 403);
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(DocumentRegister::statuses()))],
            'result_note' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($data['status'] === 'arsivlendi') {
            $this->authorize('correspondence.archive');
        }

        $prev = $evrak->status;
        $evrak->update([
            'status' => $data['status'],
            'result_note' => $data['result_note'] ?? $evrak->result_note,
        ]);
        CorrespondenceStatusHistory::log($evrak, $prev, $data['status'], $data['result_note'] ?? null);

        return back()->with('success', 'Evrak durumu güncellendi.');
    }

    public function destroy(Request $request, DocumentRegister $evrak): RedirectResponse
    {
        abort_unless($evrak->isAccessibleBy($request->user()), 403);
        $direction = $evrak->direction;
        $evrak->delete();

        return redirect()->route($direction === 'incoming' ? 'yazisma.evrak.gelen' : 'yazisma.evrak.giden')
            ->with('success', 'Evrak kaydı silindi.');
    }

    private function storeAttachment(DocumentRegister $record, $file, int $userId): void
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $storedPath = $file->storeAs('documents/correspondence/'.now()->format('Y/m'), Str::random(40).'.'.$ext, 'local');
        $originalName = Str::limit(basename($file->getClientOriginalName()), 180, '');

        $doc = Document::create([
            'name' => pathinfo($originalName, PATHINFO_FILENAME) ?: $record->register_no,
            'original_name' => $originalName,
            'path' => $storedPath,
            'mime' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize(),
            'extension' => $ext,
            'current_version' => 1,
            'status' => 'aktif',
            'attachable_type' => 'evrak',
            'attachable_id' => $record->id,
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
            'note' => "Evrak ({$record->register_no}) eki",
        ]);

        AuditLog::record('dosya', 'upload', "Evrak eki yüklendi: {$originalName}", $doc);
    }
}
