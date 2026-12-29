<?php

namespace App\Http\Controllers\Tto;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Personnel;
use App\Models\TtoOrganization;
use App\Models\TtoSupportRequest;
use App\Services\TtoDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SupportRequestController extends Controller
{
    public function dashboard()
    {
        $stats = [
            'total' => TtoSupportRequest::count(),
            'open' => TtoSupportRequest::whereNotIn('status', ['tamamlandi', 'reddedildi'])->count(),
            'completed' => TtoSupportRequest::where('status', 'tamamlandi')->count(),
            'urgent' => TtoSupportRequest::whereIn('priority', ['yuksek', 'acil'])->whereNotIn('status', ['tamamlandi', 'reddedildi'])->count(),
        ];

        $catRows = TtoSupportRequest::selectRaw('category, COUNT(*) as total')->groupBy('category')->get();
        $catChart = $catRows->isNotEmpty() ? [
            'type' => 'bar',
            'data' => [
                'labels' => $catRows->pluck('category')->map(fn ($c) => TtoSupportRequest::categories()[$c] ?? $c)->all(),
                'datasets' => [['label' => 'Talep', 'data' => $catRows->pluck('total')->map(fn ($v) => (int) $v)->all()]],
            ],
        ] : null;

        $recent = TtoSupportRequest::with(['responsible', 'organization'])->latest('id')->limit(8)->get();

        return view('tto.destek.dashboard', compact('stats', 'catChart', 'recent'));
    }

    public function index(Request $request)
    {
        $items = TtoSupportRequest::with(['responsible', 'organization'])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$request->q}%")->orWhere('request_no', 'like', "%{$request->q}%")->orWhere('requester_name', 'like', "%{$request->q}%")))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->priority))
            ->latest('id')
            ->paginate(15)->withQueryString();

        return view('tto.destek.index', [
            'items' => $items,
            'categories' => TtoSupportRequest::categories(),
            'statuses' => TtoSupportRequest::statuses(),
            'priorities' => TtoSupportRequest::priorities(),
        ]);
    }

    public function create()
    {
        return view('tto.destek.form', [
            'item' => new TtoSupportRequest(['requester_type' => 'akademisyen', 'category' => 'proje_hazirlama', 'priority' => 'normal', 'status' => 'basvuru_alindi']),
            'categories' => TtoSupportRequest::categories(),
            'statuses' => TtoSupportRequest::statuses(),
            'priorities' => TtoSupportRequest::priorities(),
            'personnel' => Personnel::active()->orderBy('first_name')->get(),
            'organizations' => TtoOrganization::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['request_no'] = ! empty($data['request_no']) ? $data['request_no'] : 'DST-'.now()->format('Y').'-'.strtoupper(Str::random(5));
        $data['created_by'] = $request->user()->id;
        $item = TtoSupportRequest::create($data);

        return redirect()->route('destek.show', $item)->with('success', 'Destek talebi oluşturuldu.');
    }

    public function show(Request $request, TtoSupportRequest $destek)
    {
        $destek->load(['responsible', 'organization', 'collaborations', 'documents.uploader', 'documents.approver']);
        $documents = $destek->documents->filter(fn (Document $d) => $d->canBeAccessedBy($request->user()));

        return view('tto.destek.show', [
            'item' => $destek,
            'documents' => $documents,
            'statuses' => TtoSupportRequest::statuses(),
            'personnel' => Personnel::active()->orderBy('first_name')->get(),
        ]);
    }

    public function edit(TtoSupportRequest $destek)
    {
        return view('tto.destek.form', [
            'item' => $destek,
            'categories' => TtoSupportRequest::categories(),
            'statuses' => TtoSupportRequest::statuses(),
            'priorities' => TtoSupportRequest::priorities(),
            'personnel' => Personnel::active()->orderBy('first_name')->get(),
            'organizations' => TtoOrganization::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, TtoSupportRequest $destek): RedirectResponse
    {
        $data = $this->validated($request, $destek);
        if (($data['status'] ?? null) === 'tamamlandi' && ! $destek->completed_at) {
            $data['completed_at'] = now();
        }
        $destek->update($data);

        return redirect()->route('destek.show', $destek)->with('success', 'Destek talebi güncellendi.');
    }

    public function destroy(TtoSupportRequest $destek): RedirectResponse
    {
        $destek->delete();

        return redirect()->route('destek.index')->with('success', 'Destek talebi silindi.');
    }

    public function uploadDocument(Request $request, TtoSupportRequest $destek, TtoDocumentService $docService): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:'.Document::MAX_SIZE_KB], 'name' => ['nullable', 'string', 'max:180']]);
        try {
            $docService->uploadForApproval($request->file('file'), $destek, 'destek', $request->input('name'));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('success', 'Belge yüklendi ve yönetici onayına gönderildi.');
    }

    private function validated(Request $request, ?TtoSupportRequest $item = null): array
    {
        return $request->validate([
            'request_no' => ['nullable', 'string', 'max:50', 'unique:tto_support_requests,request_no'.($item ? ",{$item->id}" : '')],
            'title' => ['required', 'string', 'max:200'],
            'requester_type' => ['required', 'in:akademisyen,firma,girisimci'],
            'requester_name' => ['required', 'string', 'max:160'],
            'requester_email' => ['nullable', 'email', 'max:190'],
            'organization_id' => ['nullable', 'exists:tto_organizations,id'],
            'category' => ['required', 'in:'.implode(',', array_keys(TtoSupportRequest::categories()))],
            'priority' => ['required', 'in:'.implode(',', array_keys(TtoSupportRequest::priorities()))],
            'status' => ['required', 'in:'.implode(',', array_keys(TtoSupportRequest::statuses()))],
            'responsible_personnel_id' => ['nullable', 'exists:personnel,id'],
            'description' => ['nullable', 'string', 'max:4000'],
            'evaluation_note' => ['nullable', 'string', 'max:3000'],
            'result_note' => ['nullable', 'string', 'max:3000'],
            'due_date' => ['nullable', 'date'],
        ]);
    }
}
