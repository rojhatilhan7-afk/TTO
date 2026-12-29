<?php

namespace App\Http\Controllers\Veri;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DataCategory;
use App\Models\DataRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DataRecordController extends Controller
{
    public function index(Request $request): View
    {
        $categories = DataCategory::query()->orderBy('name')->get();
        $selectedCategory = null;

        if ($request->filled('kategori')) {
            $selectedCategory = DataCategory::with('listFields')->find($request->integer('kategori'));
        }

        $status = $request->query('durum', 'aktif');
        $q = trim((string) $request->query('q', ''));

        $records = DataRecord::query()
            ->with(['category', 'creator'])
            ->when($selectedCategory, fn ($query) => $query->where('data_category_id', $selectedCategory->id))
            ->when(in_array($status, ['aktif', 'arsiv'], true), fn ($query) => $query->where('status', $status))
            ->when($q !== '', fn ($query) => $query->search($q))
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString();

        return view('veri.kayitlar.index', compact(
            'categories',
            'selectedCategory',
            'records',
            'status',
            'q',
        ));
    }

    public function create(Request $request): View
    {
        $categories = DataCategory::query()->where('is_active', true)->orderBy('name')->get();
        $selectedCategory = $request->filled('kategori')
            ? DataCategory::with('fields')->find($request->integer('kategori'))
            : $categories->first()?->load('fields');

        $record = new DataRecord([
            'data_category_id' => $selectedCategory?->id,
            'status' => 'aktif',
            'data' => [],
        ]);

        return view('veri.kayitlar.form', compact('categories', 'selectedCategory', 'record'));
    }

    public function store(Request $request): RedirectResponse
    {
        $category = DataCategory::with('fields')->findOrFail($request->integer('data_category_id'));

        $validated = $this->validateRecord($request, $category);

        $record = DataRecord::create([
            'data_category_id' => $category->id,
            'title' => $validated['title'],
            'data' => $this->normalizeFieldData($category, $validated['fields'] ?? []),
            'status' => 'aktif',
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]);

        return redirect()
            ->route('veri.kayit.show', $record)
            ->with('success', 'Veri kaydı oluşturuldu.');
    }

    public function show(DataRecord $kayit): View
    {
        $kayit->load(['category.fields', 'creator', 'updater']);

        return view('veri.kayitlar.show', ['record' => $kayit]);
    }

    public function edit(DataRecord $kayit): View
    {
        $kayit->load('category.fields');
        $categories = DataCategory::query()->orderBy('name')->get();
        $selectedCategory = $kayit->category;

        return view('veri.kayitlar.form', [
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'record' => $kayit,
        ]);
    }

    public function update(Request $request, DataRecord $kayit): RedirectResponse
    {
        $category = $kayit->category()->with('fields')->firstOrFail();

        $validated = $this->validateRecord($request, $category);

        $kayit->update([
            'title' => $validated['title'],
            'data' => $this->normalizeFieldData($category, $validated['fields'] ?? []),
            'updated_by' => Auth::id(),
        ]);

        return redirect()
            ->route('veri.kayit.show', $kayit)
            ->with('success', 'Veri kaydı güncellendi.');
    }

    public function archive(DataRecord $kayit): RedirectResponse
    {
        $oldStatus = $kayit->status;
        $newStatus = $oldStatus === 'arsiv' ? 'aktif' : 'arsiv';

        $kayit->update([
            'status' => $newStatus,
            'updated_by' => Auth::id(),
        ]);

        $action = $newStatus === 'arsiv' ? 'archive' : 'restore';
        $desc = $newStatus === 'arsiv'
            ? "Veri kaydı “{$kayit->title}” arşivlendi"
            : "Veri kaydı “{$kayit->title}” arşivden geri alındı";

        AuditLog::record('veri', $action, $desc, $kayit, ['status' => $oldStatus], ['status' => $newStatus]);

        return back()->with('success', $newStatus === 'arsiv' ? 'Kayıt arşivlendi.' : 'Kayıt arşivden geri alındı.');
    }

    public function destroy(DataRecord $kayit): RedirectResponse
    {
        $categoryId = $kayit->data_category_id;
        $kayit->delete();

        return redirect()
            ->route('veri.kayit.index', ['kategori' => $categoryId])
            ->with('success', 'Veri kaydı silindi.');
    }

    /**
     * @return array{title: string, fields?: array<string, mixed>}
     */
    private function validateRecord(Request $request, DataCategory $category): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'fields' => ['nullable', 'array'],
        ];

        $attributes = [
            'title' => 'Başlık',
        ];

        foreach ($category->fields as $field) {
            $rules["fields.{$field->key}"] = $field->validationRules();
            $attributes["fields.{$field->key}"] = $field->label;
        }

        return $request->validate($rules, [
            'title.required' => 'Kayıt başlığı zorunludur.',
            'required' => ':attribute alanı zorunludur.',
            'numeric' => ':attribute alanı geçerli bir sayı olmalıdır.',
            'date' => ':attribute alanı geçerli bir tarih olmalıdır.',
            'email' => ':attribute alanı geçerli bir e-posta adresi olmalıdır.',
            'url' => ':attribute alanı geçerli bir web adresi (https://...) olmalıdır.',
            'in' => ':attribute alanı için geçerli bir seçenek seçilmelidir.',
            'boolean' => ':attribute alanı Evet/Hayır değerinde olmalıdır.',
        ], $attributes);
    }

    /**
     * @param  array<string, mixed>  $rawFields
     * @return array<string, mixed>
     */
    private function normalizeFieldData(DataCategory $category, array $rawFields): array
    {
        $result = [];
        foreach ($category->fields as $field) {
            $value = $rawFields[$field->key] ?? null;

            if ($field->type === 'boolean') {
                $result[$field->key] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            } elseif ($value === '') {
                $result[$field->key] = null;
            } elseif ($field->type === 'number' && $value !== null) {
                $result[$field->key] = is_numeric($value) ? (float) $value : $value;
            } else {
                $result[$field->key] = $value;
            }
        }

        return $result;
    }
}
