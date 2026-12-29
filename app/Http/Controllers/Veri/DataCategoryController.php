<?php

namespace App\Http\Controllers\Veri;

use App\Http\Controllers\Controller;
use App\Models\DataCategory;
use App\Models\DataField;
use App\Models\DataRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DataCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $categories = DataCategory::query()
            ->where('is_active', true)
            ->withCount([
                'fields',
                'records as active_records_count' => fn ($q) => $q->where('status', 'aktif'),
                'records',
            ])
            ->orderBy('name')
            ->get();

        $q = trim((string) $request->query('q', ''));
        $recentRecords = DataRecord::query()
            ->with(['category', 'creator'])
            ->when($q !== '', fn ($query) => $query->search($q))
            ->latest('updated_at')
            ->limit(15)
            ->get();

        $totalRecords = DataRecord::count();
        $activeRecords = DataRecord::where('status', 'aktif')->count();
        $archivedRecords = $totalRecords - $activeRecords;

        return view('veri.index', compact(
            'categories',
            'recentRecords',
            'q',
            'totalRecords',
            'activeRecords',
            'archivedRecords',
        ));
    }

    public function manage(): View
    {
        $categories = DataCategory::query()
            ->withCount(['fields', 'records'])
            ->orderBy('name')
            ->get();

        return view('veri.kategoriler.index', compact('categories'));
    }

    public function create(): View
    {
        $category = new DataCategory(['icon' => 'bi-database', 'is_active' => true]);

        return view('veri.kategoriler.form', compact('category'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:150', 'regex:/^[a-z0-9-]+$/', 'unique:data_categories,slug'],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon' => ['nullable', 'string', 'max:60'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'name.required' => 'Kategori adı zorunludur.',
            'slug.regex' => 'Kısa ad yalnızca küçük harf, rakam ve tire (-) içerebilir.',
            'slug.unique' => 'Bu kısa ad zaten kullanılıyor.',
        ]);

        $slug = $validated['slug'] ?: Str::slug($validated['name']);
        if ($slug === '') {
            $slug = 'kategori-'.Str::random(6);
        }
        $baseSlug = $slug;
        $counter = 2;
        while (DataCategory::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $category = DataCategory::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'icon' => $validated['icon'] ?: 'bi-database',
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('veri.kategoriler.edit', $category)
            ->with('success', 'Kategori oluşturuldu. Şimdi dinamik alanları tanımlayabilirsiniz.');
    }

    public function edit(DataCategory $kategori): View
    {
        $kategori->load('fields');
        $fieldTypes = DataField::TYPES;

        return view('veri.kategoriler.form', [
            'category' => $kategori,
            'fieldTypes' => $fieldTypes,
        ]);
    }

    public function update(Request $request, DataCategory $kategori): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:150', 'regex:/^[a-z0-9-]+$/', Rule::unique('data_categories', 'slug')->ignore($kategori->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon' => ['nullable', 'string', 'max:60'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'name.required' => 'Kategori adı zorunludur.',
            'slug.regex' => 'Kısa ad yalnızca küçük harf, rakam ve tire (-) içerebilir.',
            'slug.unique' => 'Bu kısa ad başka bir kategoride kullanılıyor.',
        ]);

        $kategori->update([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'description' => $validated['description'] ?? null,
            'icon' => $validated['icon'] ?: 'bi-database',
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('veri.kategoriler.edit', $kategori)
            ->with('success', 'Kategori güncellendi.');
    }

    public function destroy(DataCategory $kategori): RedirectResponse
    {
        if ($kategori->records()->exists()) {
            return back()->with('error', 'Bu kategoriye ait kayıtlar bulunduğu için silinemez. Önce kayıtları silin veya kategoriyi pasife alın.');
        }

        $kategori->delete();

        return redirect()
            ->route('veri.kategoriler.index')
            ->with('success', 'Kategori silindi.');
    }

    public function storeField(Request $request, DataCategory $kategori): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:150'],
            'key' => [
                'nullable', 'string', 'max:100', 'regex:/^[a-z][a-z0-9_]*$/',
                Rule::unique('data_fields', 'key')->where('data_category_id', $kategori->id),
            ],
            'type' => ['required', Rule::in(array_keys(DataField::TYPES))],
            'options_text' => ['nullable', 'string', 'max:2000'],
            'is_required' => ['sometimes', 'boolean'],
            'show_in_list' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ], [
            'label.required' => 'Alan etiketi zorunludur.',
            'key.regex' => 'Alan anahtarı küçük harfle başlamalı ve yalnızca küçük harf, rakam veya alt çizgi (_) içermelidir.',
            'key.unique' => 'Bu anahtar bu kategoride zaten tanımlı.',
            'type.in' => 'Geçersiz alan tipi.',
        ]);

        $key = $validated['key'] ?: Str::snake(Str::ascii($validated['label']));
        $key = preg_replace('/[^a-z0-9_]/', '_', strtolower($key)) ?: 'alan';
        if (! preg_match('/^[a-z]/', $key)) {
            $key = 'a_'.$key;
        }
        $baseKey = $key;
        $counter = 2;
        while ($kategori->fields()->where('key', $key)->exists()) {
            $key = "{$baseKey}_{$counter}";
            $counter++;
        }

        $options = $this->parseOptions($validated['type'], $validated['options_text'] ?? null);
        if ($validated['type'] === 'select' && empty($options)) {
            return back()->withErrors(['options_text' => 'Seçim listesi alanı için en az bir seçenek girmelisiniz.'])->withInput();
        }

        $nextOrder = (int) ($kategori->fields()->max('sort_order') ?? 0) + 10;

        $kategori->fields()->create([
            'label' => $validated['label'],
            'key' => $key,
            'type' => $validated['type'],
            'options' => $options,
            'is_required' => $request->boolean('is_required'),
            'show_in_list' => $request->boolean('show_in_list', true),
            'sort_order' => $validated['sort_order'] ?? $nextOrder,
        ]);

        return redirect()
            ->route('veri.kategoriler.edit', $kategori)
            ->with('success', 'Yeni alan eklendi.');
    }

    public function updateField(Request $request, DataCategory $kategori, DataField $alan): RedirectResponse
    {
        abort_if($alan->data_category_id !== $kategori->id, 404);

        // key değiştirilemez — gelse bile yoksayılır / hata verilmez veya değiştirilmediği doğrulanır
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(array_keys(DataField::TYPES))],
            'options_text' => ['nullable', 'string', 'max:2000'],
            'is_required' => ['sometimes', 'boolean'],
            'show_in_list' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ], [
            'label.required' => 'Alan etiketi zorunludur.',
            'type.in' => 'Geçersiz alan tipi.',
        ]);

        $options = $this->parseOptions($validated['type'], $validated['options_text'] ?? null);
        if ($validated['type'] === 'select' && empty($options)) {
            return back()->withErrors(['options_text' => 'Seçim listesi alanı için en az bir seçenek girmelisiniz.'])->withInput();
        }

        $alan->update([
            'label' => $validated['label'],
            'type' => $validated['type'],
            'options' => $options,
            'is_required' => $request->boolean('is_required'),
            'show_in_list' => $request->boolean('show_in_list'),
            'sort_order' => $validated['sort_order'] ?? $alan->sort_order,
        ]);

        return redirect()
            ->route('veri.kategoriler.edit', $kategori)
            ->with('success', 'Alan güncellendi.');
    }

    public function destroyField(DataCategory $kategori, DataField $alan): RedirectResponse
    {
        abort_if($alan->data_category_id !== $kategori->id, 404);

        $alan->delete();

        return redirect()
            ->route('veri.kategoriler.edit', $kategori)
            ->with('success', 'Alan silindi.');
    }

    public function reorderFields(Request $request, DataCategory $kategori): RedirectResponse
    {
        $validated = $request->validate([
            'orders' => ['required', 'array'],
            'orders.*' => ['integer', 'min:0', 'max:10000'],
        ]);

        foreach ($validated['orders'] as $fieldId => $order) {
            $kategori->fields()->where('id', $fieldId)->update(['sort_order' => (int) $order]);
        }

        return redirect()
            ->route('veri.kategoriler.edit', $kategori)
            ->with('success', 'Alan sıralaması güncellendi.');
    }

    /**
     * @return array<int, string>|null
     */
    private function parseOptions(string $type, ?string $raw): ?array
    {
        if ($type !== 'select' || $raw === null) {
            return null;
        }

        $items = preg_split('/[\r\n,]+/', $raw) ?: [];
        $cleaned = array_values(array_unique(array_filter(array_map('trim', $items), fn ($v) => $v !== '')));

        return $cleaned;
    }
}
