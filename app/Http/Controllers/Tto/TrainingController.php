<?php

namespace App\Http\Controllers\Tto;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Personnel;
use App\Models\TtoTraining;
use App\Models\TtoTrainingParticipant;
use App\Services\TtoDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TrainingController extends Controller
{
    public function dashboard()
    {
        $stats = [
            'total' => TtoTraining::count(),
            'active' => TtoTraining::whereIn('status', ['kayit_acik', 'devam_ediyor'])->count(),
            'completed' => TtoTraining::where('status', 'tamamlandi')->count(),
            'participants' => TtoTrainingParticipant::count(),
            'certificates' => TtoTrainingParticipant::whereNotNull('certificate_no')->count(),
            'pending_docs' => Document::where('module_key', 'egitim')->where('approval_status', 'onay_bekliyor')->count(),
        ];

        $typeRows = TtoTraining::selectRaw('type, COUNT(*) as total')->groupBy('type')->get();
        $typeChart = $typeRows->isNotEmpty() ? [
            'type' => 'doughnut',
            'data' => [
                'labels' => $typeRows->pluck('type')->map(fn ($t) => TtoTraining::types()[$t] ?? $t)->all(),
                'datasets' => [['label' => 'Eğitim', 'data' => $typeRows->pluck('total')->map(fn ($v) => (int) $v)->all()]],
            ],
        ] : null;

        $upcoming = TtoTraining::withCount('participants')->whereDate('start_date', '>=', today())->orderBy('start_date')->limit(6)->get();

        return view('tto.egitim.dashboard', compact('stats', 'typeChart', 'upcoming'));
    }

    public function index(Request $request)
    {
        $items = TtoTraining::with('responsible')->withCount('participants')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$request->q}%")->orWhere('code', 'like', "%{$request->q}%")->orWhere('trainer_name', 'like', "%{$request->q}%")))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('start_date')
            ->paginate(15)->withQueryString();

        return view('tto.egitim.index', [
            'items' => $items,
            'types' => TtoTraining::types(),
            'statuses' => TtoTraining::statuses(),
        ]);
    }

    public function create()
    {
        return view('tto.egitim.form', [
            'item' => new TtoTraining(['type' => 'egitim_programi', 'status' => 'planlandi', 'start_date' => now()]),
            'types' => TtoTraining::types(),
            'statuses' => TtoTraining::statuses(),
            'personnel' => Personnel::active()->orderBy('first_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['code'] = ! empty($data['code']) ? $data['code'] : 'EGT-'.now()->format('Y').'-'.strtoupper(Str::random(5));
        $data['created_by'] = $request->user()->id;
        $item = TtoTraining::create($data);

        return redirect()->route('egitim.show', $item)->with('success', 'Eğitim kaydı oluşturuldu.');
    }

    public function show(Request $request, TtoTraining $egitim)
    {
        $egitim->load(['participants', 'responsible', 'trainerPersonnel', 'ventures', 'documents.uploader', 'documents.approver']);
        $visibleDocs = $egitim->documents->filter(fn (Document $d) => $d->canBeAccessedBy($request->user()));

        return view('tto.egitim.show', [
            'item' => $egitim,
            'documents' => $visibleDocs,
            'attendanceStatuses' => TtoTrainingParticipant::attendanceStatuses(),
        ]);
    }

    public function edit(TtoTraining $egitim)
    {
        return view('tto.egitim.form', [
            'item' => $egitim,
            'types' => TtoTraining::types(),
            'statuses' => TtoTraining::statuses(),
            'personnel' => Personnel::active()->orderBy('first_name')->get(),
        ]);
    }

    public function update(Request $request, TtoTraining $egitim): RedirectResponse
    {
        $egitim->update($this->validated($request, $egitim));

        return redirect()->route('egitim.show', $egitim)->with('success', 'Eğitim kaydı güncellendi.');
    }

    public function destroy(TtoTraining $egitim): RedirectResponse
    {
        $egitim->delete();

        return redirect()->route('egitim.index')->with('success', 'Eğitim kaydı silindi.');
    }

    public function addParticipant(Request $request, TtoTraining $egitim): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'institution' => ['nullable', 'string', 'max:160'],
            'role_type' => ['required', 'in:akademisyen,ogrenci,firma,personel'],
            'attendance_status' => ['required', 'in:kayitli,katildi,katilmadi'],
            'issue_certificate' => ['sometimes', 'boolean'],
        ]);

        if (! empty($data['issue_certificate']) && $data['attendance_status'] === 'katildi') {
            $data['certificate_no'] = 'SRT-'.now()->format('Y').'-'.strtoupper(Str::random(6));
            $data['certificate_issued_at'] = now()->toDateString();
        }
        unset($data['issue_certificate']);

        $egitim->participants()->create($data);

        return back()->with('success', 'Katılımcı eklendi.');
    }

    public function participantsIndex(Request $request)
    {
        $participants = TtoTrainingParticipant::with('training')
            ->when($request->filled('q'), fn ($q) => $q->where('full_name', 'like', "%{$request->q}%")->orWhere('institution', 'like', "%{$request->q}%"))
            ->when($request->filled('sertifika'), fn ($q) => $q->whereNotNull('certificate_no'))
            ->latest('id')->paginate(25)->withQueryString();

        return view('tto.egitim.katilimcilar', compact('participants'));
    }

    public function calendar(Request $request)
    {
        $items = TtoTraining::orderBy('start_date')->get();

        return view('tto.egitim.takvim', compact('items'));
    }

    public function uploadDocument(Request $request, TtoTraining $egitim, TtoDocumentService $docService): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:'.Document::MAX_SIZE_KB],
            'name' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $docService->uploadForApproval($request->file('file'), $egitim, 'egitim', $request->input('name'), $request->input('description'));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('success', 'Belge yüklendi ve yönetici onayına gönderildi (Onay Bekliyor).');
    }

    private function validated(Request $request, ?TtoTraining $item = null): array
    {
        return $request->validate([
            'code' => ['nullable', 'string', 'max:50', 'unique:tto_trainings,code'.($item ? ",{$item->id}" : '')],
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', 'in:'.implode(',', array_keys(TtoTraining::types()))],
            'description' => ['nullable', 'string', 'max:4000'],
            'trainer_name' => ['nullable', 'string', 'max:160'],
            'trainer_institution' => ['nullable', 'string', 'max:160'],
            'trainer_personnel_id' => ['nullable', 'exists:personnel,id'],
            'location' => ['nullable', 'string', 'max:180'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'duration_hours' => ['nullable', 'numeric', 'min:0.5', 'max:1000'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'status' => ['required', 'in:'.implode(',', array_keys(TtoTraining::statuses()))],
            'responsible_personnel_id' => ['nullable', 'exists:personnel,id'],
            'result_summary' => ['nullable', 'string', 'max:3000'],
        ]);
    }
}
