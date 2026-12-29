<?php

namespace App\Http\Controllers\Tto;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Personnel;
use App\Models\TtoCollaboration;
use App\Models\TtoOrganization;
use App\Models\TtoSupportRequest;
use App\Services\TtoDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CollaborationController extends Controller
{
    public function dashboard()
    {
        $stats = [
            'organizations' => TtoOrganization::count(),
            'total' => TtoCollaboration::count(),
            'active_projects' => TtoCollaboration::where('status', 'aktif_proje')->count(),
            'completed' => TtoCollaboration::where('status', 'tamamlandi')->count(),
        ];

        $typeRows = TtoCollaboration::selectRaw('type, COUNT(*) as total')->groupBy('type')->get();
        $typeChart = $typeRows->isNotEmpty() ? [
            'type' => 'bar',
            'data' => [
                'labels' => $typeRows->pluck('type')->map(fn ($t) => TtoCollaboration::types()[$t] ?? $t)->all(),
                'datasets' => [['label' => 'İş Birliği', 'data' => $typeRows->pluck('total')->map(fn ($v) => (int) $v)->all()]],
            ],
        ] : null;

        $recent = TtoCollaboration::with(['organization', 'responsible'])->latest('id')->limit(8)->get();

        return view('tto.usi.dashboard', compact('stats', 'typeChart', 'recent'));
    }

    public function index(Request $request)
    {
        $items = TtoCollaboration::with(['organization', 'responsible'])->withCount('meetings')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$request->q}%")->orWhere('code', 'like', "%{$request->q}%")->orWhere('academic_name', 'like', "%{$request->q}%")))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')
            ->paginate(15)->withQueryString();

        return view('tto.usi.index', [
            'items' => $items,
            'types' => TtoCollaboration::types(),
            'statuses' => TtoCollaboration::statuses(),
        ]);
    }

    public function create()
    {
        return view('tto.usi.form', [
            'item' => new TtoCollaboration(['type' => 'is_birligi_talebi', 'status' => 'talep', 'start_date' => now()]),
            'types' => TtoCollaboration::types(),
            'statuses' => TtoCollaboration::statuses(),
            'organizations' => TtoOrganization::orderBy('name')->get(),
            'personnel' => Personnel::active()->orderBy('first_name')->get(),
            'supportRequests' => TtoSupportRequest::latest('id')->limit(50)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['code'] = ! empty($data['code']) ? $data['code'] : 'USI-'.now()->format('Y').'-'.strtoupper(Str::random(5));
        $data['created_by'] = $request->user()->id;
        $item = TtoCollaboration::create($data);

        return redirect()->route('usi.show', $item)->with('success', 'İş birliği kaydı oluşturuldu.');
    }

    public function show(Request $request, TtoCollaboration $usi)
    {
        $usi->load(['organization', 'responsible', 'supportRequest', 'meetings', 'documents.uploader', 'documents.approver']);
        $documents = $usi->documents->filter(fn (Document $d) => $d->canBeAccessedBy($request->user()));

        return view('tto.usi.show', ['item' => $usi, 'documents' => $documents]);
    }

    public function edit(TtoCollaboration $usi)
    {
        return view('tto.usi.form', [
            'item' => $usi,
            'types' => TtoCollaboration::types(),
            'statuses' => TtoCollaboration::statuses(),
            'organizations' => TtoOrganization::orderBy('name')->get(),
            'personnel' => Personnel::active()->orderBy('first_name')->get(),
            'supportRequests' => TtoSupportRequest::latest('id')->limit(50)->get(),
        ]);
    }

    public function update(Request $request, TtoCollaboration $usi): RedirectResponse
    {
        $usi->update($this->validated($request, $usi));

        return redirect()->route('usi.show', $usi)->with('success', 'İş birliği güncellendi.');
    }

    public function destroy(TtoCollaboration $usi): RedirectResponse
    {
        $usi->delete();

        return redirect()->route('usi.index')->with('success', 'İş birliği kaydı silindi.');
    }

    public function addMeeting(Request $request, TtoCollaboration $usi): RedirectResponse
    {
        $data = $request->validate([
            'meeting_date' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:180'],
            'participants' => ['nullable', 'string', 'max:1000'],
            'summary' => ['required', 'string', 'max:3000'],
            'decisions' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['created_by'] = $request->user()->id;
        $usi->meetings()->create($data);

        return back()->with('success', 'Görüşme / toplantı kaydı eklendi.');
    }

    public function organizationsIndex(Request $request)
    {
        $organizations = TtoOrganization::withCount(['collaborations', 'ventures', 'ipRecords'])
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', "%{$request->q}%")->orWhere('sector', 'like', "%{$request->q}%"))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('tto.usi.firmalar', compact('organizations'));
    }

    public function storeOrganization(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'tax_no' => ['nullable', 'string', 'max:30', 'unique:tto_organizations,tax_no'],
            'sector' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:80'],
            'contact_person' => ['nullable', 'string', 'max:140'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);
        $data['created_by'] = $request->user()->id;
        TtoOrganization::create($data);

        return back()->with('success', 'Firma kaydı oluşturuldu.');
    }

    public function uploadDocument(Request $request, TtoCollaboration $usi, TtoDocumentService $docService): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:'.Document::MAX_SIZE_KB], 'name' => ['nullable', 'string', 'max:180']]);
        try {
            $docService->uploadForApproval($request->file('file'), $usi, 'usi', $request->input('name'));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('success', 'Belge yüklendi ve yönetici onayına gönderildi.');
    }

    private function validated(Request $request, ?TtoCollaboration $item = null): array
    {
        return $request->validate([
            'code' => ['nullable', 'string', 'max:50', 'unique:tto_collaborations,code'.($item ? ",{$item->id}" : '')],
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', 'in:'.implode(',', array_keys(TtoCollaboration::types()))],
            'organization_id' => ['required', 'exists:tto_organizations,id'],
            'academic_name' => ['nullable', 'string', 'max:160'],
            'academic_department' => ['nullable', 'string', 'max:160'],
            'responsible_personnel_id' => ['nullable', 'exists:personnel,id'],
            'support_request_id' => ['nullable', 'exists:tto_support_requests,id'],
            'status' => ['required', 'in:'.implode(',', array_keys(TtoCollaboration::statuses()))],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:4000'],
            'result_note' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
