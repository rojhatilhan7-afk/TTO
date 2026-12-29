<?php

namespace App\Http\Controllers\Tto;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Personnel;
use App\Models\TtoProject;
use App\Services\TtoDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $items = TtoProject::with('coordinator')->withCount('workPackages')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$request->q}%")->orWhere('project_no', 'like', "%{$request->q}%")->orWhere('coordinator_name', 'like', "%{$request->q}%")))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')
            ->paginate(15)->withQueryString();

        return view('tto.proje.index', ['items' => $items, 'statuses' => TtoProject::statuses()]);
    }

    public function create()
    {
        return view('tto.proje.form', [
            'item' => new TtoProject(['status' => 'taslak']),
            'statuses' => TtoProject::statuses(),
            'personnel' => Personnel::active()->orderBy('first_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['project_no'] = ! empty($data['project_no']) ? $data['project_no'] : 'PRJ-'.now()->format('Y').'-'.strtoupper(Str::random(5));
        $data['created_by'] = $request->user()->id;
        $item = TtoProject::create($data);

        return redirect()->route('proje.show', $item)->with('success', 'Proje kaydı oluşturuldu.');
    }

    public function show(Request $request, TtoProject $proje)
    {
        $proje->load(['coordinator', 'sourceDocument', 'workPackages', 'documents.uploader', 'documents.approver']);
        $documents = $proje->documents->filter(fn (Document $d) => $d->canBeAccessedBy($request->user()));

        return view('tto.proje.show', ['item' => $proje, 'documents' => $documents]);
    }

    public function edit(TtoProject $proje)
    {
        return view('tto.proje.form', [
            'item' => $proje,
            'statuses' => TtoProject::statuses(),
            'personnel' => Personnel::active()->orderBy('first_name')->get(),
        ]);
    }

    public function update(Request $request, TtoProject $proje): RedirectResponse
    {
        $proje->update($this->validated($request, $proje));

        return redirect()->route('proje.show', $proje)->with('success', 'Proje güncellendi.');
    }

    public function destroy(TtoProject $proje): RedirectResponse
    {
        $proje->delete();

        return redirect()->route('proje.index')->with('success', 'Proje silindi.');
    }

    public function addWorkPackage(Request $request, TtoProject $proje): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:30'],
            'title' => ['required', 'string', 'max:200'],
            'activities' => ['nullable', 'string', 'max:2000'],
            'deliverables' => ['nullable', 'string', 'max:2000'],
        ]);
        $proje->workPackages()->create($data);

        return back()->with('success', 'İş paketi eklendi.');
    }

    public function uploadDocument(Request $request, TtoProject $proje, TtoDocumentService $docService): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:'.Document::MAX_SIZE_KB], 'name' => ['nullable', 'string', 'max:180']]);
        try {
            $docService->uploadForApproval($request->file('file'), $proje, 'proje', $request->input('name'));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('success', 'Belge yüklendi ve yönetici onayına gönderildi.');
    }

    private function validated(Request $request, ?TtoProject $item = null): array
    {
        return $request->validate([
            'project_no' => ['nullable', 'string', 'max:60', 'unique:tto_projects,project_no'.($item ? ",{$item->id}" : '')],
            'title' => ['required', 'string', 'max:220'],
            'project_type' => ['nullable', 'string', 'max:80'],
            'program_name' => ['nullable', 'string', 'max:140'],
            'applicant_name' => ['nullable', 'string', 'max:160'],
            'coordinator_name' => ['nullable', 'string', 'max:160'],
            'coordinator_personnel_id' => ['nullable', 'exists:personnel,id'],
            'institution' => ['nullable', 'string', 'max:190'],
            'partners' => ['nullable', 'string', 'max:2000'],
            'objective' => ['nullable', 'string', 'max:4000'],
            'summary' => ['nullable', 'string', 'max:15000'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'duration_months' => ['nullable', 'integer', 'min:1', 'max:240'],
            'total_budget' => ['nullable', 'numeric', 'min:0'],
            'grant_amount' => ['nullable', 'numeric', 'min:0'],
            'co_financing' => ['nullable', 'numeric', 'min:0'],
            'expected_outputs' => ['nullable', 'string', 'max:3000'],
            'expected_results' => ['nullable', 'string', 'max:3000'],
            'status' => ['required', 'in:'.implode(',', array_keys(TtoProject::statuses()))],
        ]);
    }
}
