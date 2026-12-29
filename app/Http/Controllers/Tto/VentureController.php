<?php

namespace App\Http\Controllers\Tto;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Personnel;
use App\Models\TtoOrganization;
use App\Models\TtoTraining;
use App\Models\TtoVenture;
use App\Models\TtoVentureMentoring;
use App\Services\TtoDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class VentureController extends Controller
{
    public function dashboard()
    {
        $stats = [
            'total' => TtoVenture::count(),
            'incubation' => TtoVenture::whereIn('stage', ['on_kulucka', 'kulucka'])->count(),
            'investment' => TtoVenture::where('stage', 'yatirim_sureci')->count(),
            'mentorings' => TtoVentureMentoring::count(),
        ];

        $stageRows = TtoVenture::selectRaw('stage, COUNT(*) as total')->groupBy('stage')->get();
        $stageChart = $stageRows->isNotEmpty() ? [
            'type' => 'doughnut',
            'data' => [
                'labels' => $stageRows->pluck('stage')->map(fn ($s) => TtoVenture::stages()[$s] ?? $s)->all(),
                'datasets' => [['label' => 'Girişim', 'data' => $stageRows->pluck('total')->map(fn ($v) => (int) $v)->all()]],
            ],
        ] : null;

        $recent = TtoVenture::with(['mentor', 'organization'])->latest('id')->limit(8)->get();

        return view('tto.girisimcilik.dashboard', compact('stats', 'stageChart', 'recent'));
    }

    public function index(Request $request)
    {
        $items = TtoVenture::with(['mentor', 'organization'])->withCount(['mentorings', 'ipRecords'])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$request->q}%")->orWhere('code', 'like', "%{$request->q}%")->orWhere('founder_name', 'like', "%{$request->q}%")))
            ->when($request->filled('stage'), fn ($q) => $q->where('stage', $request->stage))
            ->latest('id')
            ->paginate(15)->withQueryString();

        return view('tto.girisimcilik.index', ['items' => $items, 'stages' => TtoVenture::stages()]);
    }

    public function create()
    {
        return view('tto.girisimcilik.form', [
            'item' => new TtoVenture(['stage' => 'basvuru', 'applied_at' => now()]),
            'stages' => TtoVenture::stages(),
            'personnel' => Personnel::active()->orderBy('first_name')->get(),
            'organizations' => TtoOrganization::orderBy('name')->get(),
            'trainings' => TtoTraining::latest('start_date')->limit(50)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['code'] = ! empty($data['code']) ? $data['code'] : 'GRS-'.now()->format('Y').'-'.strtoupper(Str::random(5));
        $data['created_by'] = $request->user()->id;
        $item = TtoVenture::create($data);

        return redirect()->route('girisimcilik.show', $item)->with('success', 'Girişim kaydı oluşturuldu.');
    }

    public function show(Request $request, TtoVenture $girisim)
    {
        $girisim->load(['mentor', 'organization', 'training', 'mentorings', 'ipRecords', 'documents.uploader', 'documents.approver']);
        $documents = $girisim->documents->filter(fn (Document $d) => $d->canBeAccessedBy($request->user()));

        return view('tto.girisimcilik.show', [
            'item' => $girisim,
            'documents' => $documents,
            'personnel' => Personnel::active()->orderBy('first_name')->get(),
        ]);
    }

    public function edit(TtoVenture $girisim)
    {
        return view('tto.girisimcilik.form', [
            'item' => $girisim,
            'stages' => TtoVenture::stages(),
            'personnel' => Personnel::active()->orderBy('first_name')->get(),
            'organizations' => TtoOrganization::orderBy('name')->get(),
            'trainings' => TtoTraining::latest('start_date')->limit(50)->get(),
        ]);
    }

    public function update(Request $request, TtoVenture $girisim): RedirectResponse
    {
        $girisim->update($this->validated($request, $girisim));

        return redirect()->route('girisimcilik.show', $girisim)->with('success', 'Girişim kaydı güncellendi.');
    }

    public function destroy(TtoVenture $girisim): RedirectResponse
    {
        $girisim->delete();

        return redirect()->route('girisimcilik.index')->with('success', 'Girişim kaydı silindi.');
    }

    public function addMentoring(Request $request, TtoVenture $girisim): RedirectResponse
    {
        $data = $request->validate([
            'mentor_name' => ['required', 'string', 'max:160'],
            'mentor_personnel_id' => ['nullable', 'exists:personnel,id'],
            'session_date' => ['required', 'date'],
            'topic' => ['required', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'next_steps' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['created_by'] = $request->user()->id;
        $girisim->mentorings()->create($data);

        return back()->with('success', 'Mentorluk oturumu kaydedildi.');
    }

    public function mentoringIndex()
    {
        $mentorings = TtoVentureMentoring::with('venture')->orderByDesc('session_date')->paginate(20);

        return view('tto.girisimcilik.mentorluk', compact('mentorings'));
    }

    public function uploadDocument(Request $request, TtoVenture $girisim, TtoDocumentService $docService): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:'.Document::MAX_SIZE_KB], 'name' => ['nullable', 'string', 'max:180']]);
        try {
            $docService->uploadForApproval($request->file('file'), $girisim, 'girisimcilik', $request->input('name'));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('success', 'Belge yüklendi ve yönetici onayına gönderildi.');
    }

    private function validated(Request $request, ?TtoVenture $item = null): array
    {
        return $request->validate([
            'code' => ['nullable', 'string', 'max:50', 'unique:tto_ventures,code'.($item ? ",{$item->id}" : '')],
            'name' => ['required', 'string', 'max:200'],
            'founder_name' => ['required', 'string', 'max:160'],
            'founder_email' => ['nullable', 'email', 'max:190'],
            'founder_phone' => ['nullable', 'string', 'max:30'],
            'team_members' => ['nullable', 'string', 'max:2000'],
            'stage' => ['required', 'in:'.implode(',', array_keys(TtoVenture::stages()))],
            'sector' => ['nullable', 'string', 'max:120'],
            'organization_id' => ['nullable', 'exists:tto_organizations,id'],
            'mentor_personnel_id' => ['nullable', 'exists:personnel,id'],
            'training_id' => ['nullable', 'exists:tto_trainings,id'],
            'business_idea' => ['nullable', 'string', 'max:4000'],
            'evaluation_score' => ['nullable', 'integer', 'min:0', 'max:100'],
            'evaluation_note' => ['nullable', 'string', 'max:2000'],
            'investment_status' => ['nullable', 'string', 'max:80'],
            'applied_at' => ['nullable', 'date'],
        ]);
    }
}
