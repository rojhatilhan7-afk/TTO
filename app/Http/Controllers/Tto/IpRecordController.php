<?php

namespace App\Http\Controllers\Tto;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Personnel;
use App\Models\TtoIpRecord;
use App\Models\TtoOrganization;
use App\Models\TtoVenture;
use App\Services\TtoDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class IpRecordController extends Controller
{
    public function dashboard()
    {
        $stats = [
            'total' => TtoIpRecord::count(),
            'patents' => TtoIpRecord::where('ip_type', 'patent')->count(),
            'registered' => TtoIpRecord::where('status', 'tescil_edildi')->count(),
            'licensed' => TtoIpRecord::whereIn('status', ['lisanslandi', 'ticarilestirildi'])->count(),
        ];

        $typeRows = TtoIpRecord::selectRaw('ip_type, COUNT(*) as total')->groupBy('ip_type')->get();
        $typeChart = $typeRows->isNotEmpty() ? [
            'type' => 'doughnut',
            'data' => [
                'labels' => $typeRows->pluck('ip_type')->map(fn ($t) => TtoIpRecord::ipTypes()[$t] ?? $t)->all(),
                'datasets' => [['label' => 'FSMH', 'data' => $typeRows->pluck('total')->map(fn ($v) => (int) $v)->all()]],
            ],
        ] : null;

        $deadlines = TtoIpRecord::whereNotNull('deadline_date')
            ->whereDate('deadline_date', '>=', today())
            ->orderBy('deadline_date')->limit(8)->get();

        return view('tto.fsmh.dashboard', compact('stats', 'typeChart', 'deadlines'));
    }

    public function index(Request $request)
    {
        $items = TtoIpRecord::with(['venture', 'organization', 'responsible'])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$request->q}%")->orWhere('record_no', 'like', "%{$request->q}%")->orWhere('application_no', 'like', "%{$request->q}%")->orWhere('inventors', 'like', "%{$request->q}%")))
            ->when($request->filled('ip_type'), fn ($q) => $q->where('ip_type', $request->ip_type))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')
            ->paginate(15)->withQueryString();

        return view('tto.fsmh.index', [
            'items' => $items,
            'ipTypes' => TtoIpRecord::ipTypes(),
            'statuses' => TtoIpRecord::statuses(),
        ]);
    }

    public function create()
    {
        return view('tto.fsmh.form', [
            'item' => new TtoIpRecord(['ip_type' => 'bulus_bildirimi', 'status' => 'bildirim_alindi']),
            'ipTypes' => TtoIpRecord::ipTypes(),
            'statuses' => TtoIpRecord::statuses(),
            'personnel' => Personnel::active()->orderBy('first_name')->get(),
            'organizations' => TtoOrganization::orderBy('name')->get(),
            'ventures' => TtoVenture::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['record_no'] = ! empty($data['record_no']) ? $data['record_no'] : 'FSMH-'.now()->format('Y').'-'.strtoupper(Str::random(5));
        $data['created_by'] = $request->user()->id;
        $item = TtoIpRecord::create($data);

        return redirect()->route('fsmh.show', $item)->with('success', 'Fikrî mülkiyet kaydı oluşturuldu.');
    }

    public function show(Request $request, TtoIpRecord $fsmh)
    {
        $fsmh->load(['academic', 'responsible', 'organization', 'venture', 'documents.uploader', 'documents.approver']);
        $documents = $fsmh->documents->filter(fn (Document $d) => $d->canBeAccessedBy($request->user()));

        return view('tto.fsmh.show', ['item' => $fsmh, 'documents' => $documents]);
    }

    public function edit(TtoIpRecord $fsmh)
    {
        return view('tto.fsmh.form', [
            'item' => $fsmh,
            'ipTypes' => TtoIpRecord::ipTypes(),
            'statuses' => TtoIpRecord::statuses(),
            'personnel' => Personnel::active()->orderBy('first_name')->get(),
            'organizations' => TtoOrganization::orderBy('name')->get(),
            'ventures' => TtoVenture::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, TtoIpRecord $fsmh): RedirectResponse
    {
        $fsmh->update($this->validated($request, $fsmh));

        return redirect()->route('fsmh.show', $fsmh)->with('success', 'Fikrî mülkiyet kaydı güncellendi.');
    }

    public function destroy(TtoIpRecord $fsmh): RedirectResponse
    {
        $fsmh->delete();

        return redirect()->route('fsmh.index')->with('success', 'Fikrî mülkiyet kaydı silindi.');
    }

    public function uploadDocument(Request $request, TtoIpRecord $fsmh, TtoDocumentService $docService): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:'.Document::MAX_SIZE_KB], 'name' => ['nullable', 'string', 'max:180']]);
        try {
            $docService->uploadForApproval($request->file('file'), $fsmh, 'fsmh', $request->input('name'));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('success', 'Belge yüklendi ve yönetici onayına gönderildi.');
    }

    private function validated(Request $request, ?TtoIpRecord $item = null): array
    {
        return $request->validate([
            'record_no' => ['nullable', 'string', 'max:50', 'unique:tto_ip_records,record_no'.($item ? ",{$item->id}" : '')],
            'title' => ['required', 'string', 'max:220'],
            'ip_type' => ['required', 'in:'.implode(',', array_keys(TtoIpRecord::ipTypes()))],
            'inventors' => ['required', 'string', 'max:2000'],
            'academic_personnel_id' => ['nullable', 'exists:personnel,id'],
            'organization_id' => ['nullable', 'exists:tto_organizations,id'],
            'venture_id' => ['nullable', 'exists:tto_ventures,id'],
            'application_no' => ['nullable', 'string', 'max:80'],
            'application_date' => ['nullable', 'date'],
            'deadline_date' => ['nullable', 'date'],
            'attorney_name' => ['nullable', 'string', 'max:160'],
            'registry_office' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'in:'.implode(',', array_keys(TtoIpRecord::statuses()))],
            'evaluation_note' => ['nullable', 'string', 'max:3000'],
            'licensing_status' => ['nullable', 'string', 'max:100'],
            'commercialization_note' => ['nullable', 'string', 'max:2000'],
            'responsible_personnel_id' => ['nullable', 'exists:personnel,id'],
        ]);
    }
}
