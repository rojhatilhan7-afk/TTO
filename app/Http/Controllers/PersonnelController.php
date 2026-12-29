<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Intern;
use App\Models\Personnel;
use App\Models\PersonnelPositionHistory;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PersonnelController extends Controller
{
    public function index(Request $request): View
    {
        $query = Personnel::query()->with('user');

        if ($q = trim((string) $request->query('q', ''))) {
            $term = "%{$q}%";
            $query->where(function ($sub) use ($term) {
                $sub->where('first_name', 'like', $term)
                    ->orWhere('last_name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('department', 'like', $term)
                    ->orWhere('title', 'like', $term)
                    ->orWhere('duty', 'like', $term);
            });
        }

        if ($department = trim((string) $request->query('department', ''))) {
            $query->where('department', $department);
        }

        if ($status = trim((string) $request->query('status', ''))) {
            $query->where('status', $status);
        }

        $personnel = $query->orderBy('first_name')->orderBy('last_name')->paginate(15)->withQueryString();

        $departments = Personnel::query()
            ->whereNotNull('department')
            ->where('department', '!=', '')
            ->distinct()
            ->orderBy('department')
            ->pluck('department');

        $counts = Personnel::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $stats = [
            'total' => $counts->sum(),
            'aktif' => (int) ($counts['aktif'] ?? 0),
            'izinli' => (int) ($counts['izinli'] ?? 0),
            'pasif' => (int) (($counts['pasif'] ?? 0) + ($counts['ayrildi'] ?? 0)),
        ];

        return view('personel.index', [
            'personnel' => $personnel,
            'departments' => $departments,
            'statuses' => Personnel::statuses(),
            'stats' => $stats,
        ]);
    }

    public function create(): View
    {
        return view('personel.form', [
            'personel' => new Personnel(['status' => 'aktif']),
            'statuses' => Personnel::statuses(),
            'users' => User::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        $personel = DB::transaction(function () use ($request, $data) {
            if ($request->hasFile('photo')) {
                $data['photo_path'] = $request->file('photo')->store('personnel', 'local');
            }

            $personel = Personnel::create($data);

            PersonnelPositionHistory::create([
                'personnel_id' => $personel->id,
                'department' => $personel->department,
                'title' => $personel->title,
                'duty' => $personel->duty,
                'start_date' => $personel->start_date?->toDateString() ?? today()->toDateString(),
                'end_date' => null,
            ]);

            return $personel;
        });

        return redirect()->route('personel.show', $personel)
            ->with('success', "Personel kaydı oluşturuldu: {$personel->full_name}");
    }

    public function show(Personnel $personel): View
    {
        $personel->load(['user', 'positionHistories']);

        $assets = collect();
        if (class_exists(\App\Models\Asset::class) && Schema::hasTable('assets')) {
            $assets = \App\Models\Asset::query()
                ->where('personnel_id', $personel->id)
                ->latest('id')
                ->get();
        }

        $documents = collect();
        if (class_exists(\App\Models\Document::class) && Schema::hasTable('documents')) {
            $documents = \App\Models\Document::query()
                ->where('attachable_type', 'personel')
                ->where('attachable_id', $personel->id)
                ->latest('id')
                ->get();
        }

        $logs = AuditLog::query()
            ->where('record_type', 'Personnel')
            ->where('record_id', $personel->id)
            ->latest('id')
            ->limit(30)
            ->get();

        return view('personel.show', [
            'personel' => $personel,
            'assets' => $assets,
            'documents' => $documents,
            'logs' => $logs,
        ]);
    }

    public function edit(Personnel $personel): View
    {
        return view('personel.form', [
            'personel' => $personel,
            'statuses' => Personnel::statuses(),
            'users' => User::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function update(Request $request, Personnel $personel): RedirectResponse
    {
        $data = $this->validatedData($request);

        $positionChanged = $this->hasPositionChanged($personel, $data);

        DB::transaction(function () use ($request, $personel, $data, $positionChanged) {
            if ($request->boolean('remove_photo') && $personel->photo_path) {
                Storage::disk('local')->delete($personel->photo_path);
                $data['photo_path'] = null;
            }

            if ($request->hasFile('photo')) {
                if ($personel->photo_path) {
                    Storage::disk('local')->delete($personel->photo_path);
                }
                $data['photo_path'] = $request->file('photo')->store('personnel', 'local');
            }

            $personel->update($data);

            if ($positionChanged) {
                $today = today()->toDateString();

                $personel->positionHistories()
                    ->whereNull('end_date')
                    ->update(['end_date' => $today]);

                PersonnelPositionHistory::create([
                    'personnel_id' => $personel->id,
                    'department' => $personel->department,
                    'title' => $personel->title,
                    'duty' => $personel->duty,
                    'start_date' => $today,
                    'end_date' => null,
                ]);
            }
        });

        return redirect()->route('personel.show', $personel)
            ->with('success', "Personel bilgileri güncellendi: {$personel->full_name}");
    }

    public function destroy(Personnel $personel): RedirectResponse
    {
        if (class_exists(\App\Models\Asset::class) && Schema::hasTable('assets')
            && \App\Models\Asset::where('personnel_id', $personel->id)->exists()) {
            return redirect()->back()->with('error', 'Bu personele zimmetli demirbaş bulunduğu için silinemez. Bunun yerine durumunu "Pasif" veya "Ayrıldı" olarak güncelleyin.');
        }

        if (class_exists(Intern::class) && Schema::hasTable('interns')
            && Intern::where('supervisor_id', $personel->id)->exists()) {
            return redirect()->back()->with('error', 'Bu personele bağlı stajyer kaydı bulunduğu için silinemez. Bunun yerine durumunu "Pasif" veya "Ayrıldı" olarak güncelleyin.');
        }

        $name = $personel->full_name;
        if ($personel->photo_path) {
            Storage::disk('local')->delete($personel->photo_path);
        }

        $personel->delete();

        return redirect()->route('personel.index')
            ->with('success', "Personel kaydı silindi: {$name}");
    }

    public function photo(Personnel $personel): StreamedResponse
    {
        if (! $personel->photo_path || ! Storage::disk('local')->exists($personel->photo_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($personel->photo_path);
    }

    /** @return array<string, mixed> */
    private function validatedData(Request $request): array
    {
        $rules = [
            'user_id' => ['nullable', 'exists:users,id'],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'department' => ['nullable', 'string', 'max:120'],
            'title' => ['nullable', 'string', 'max:120'],
            'duty' => ['nullable', 'string', 'max:190'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(array_keys(Personnel::statuses()))],
            'notes' => ['nullable', 'string', 'max:3000'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048'],
        ];

        $canSensitive = $request->user()?->can('personel.sensitive') ?? false;

        if ($canSensitive) {
            $rules['national_id'] = ['nullable', 'string', 'max:20'];
            $rules['birth_date'] = ['nullable', 'date'];
            $rules['address'] = ['nullable', 'string', 'max:1000'];
            $rules['emergency_contact'] = ['nullable', 'string', 'max:190'];
        }

        $validated = $request->validate($rules);
        unset($validated['photo']);

        if (! $canSensitive) {
            unset($validated['national_id'], $validated['birth_date'], $validated['address'], $validated['emergency_contact']);
        }

        return $validated;
    }

    /** @param array<string, mixed> $data */
    private function hasPositionChanged(Personnel $personel, array $data): bool
    {
        return trim((string) ($personel->department ?? '')) !== trim((string) ($data['department'] ?? ''))
            || trim((string) ($personel->title ?? '')) !== trim((string) ($data['title'] ?? ''))
            || trim((string) ($personel->duty ?? '')) !== trim((string) ($data['duty'] ?? ''));
    }
}
