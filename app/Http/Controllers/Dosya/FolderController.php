<?php

namespace App\Http\Controllers\Dosya;

use App\Http\Controllers\Controller;
use App\Models\Folder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FolderController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer', 'exists:folders,id'],
        ], [
            'name.required' => 'Klasör adı zorunludur.',
            'name.max' => 'Klasör adı en fazla 120 karakter olabilir.',
            'parent_id.exists' => 'Üst klasör bulunamadı.',
        ]);

        $name = trim($validated['name']);
        $parentId = isset($validated['parent_id']) && $validated['parent_id'] !== '' ? (int) $validated['parent_id'] : null;

        if ($parentId !== null) {
            $parent = Folder::findOrFail($parentId);
            if ($parent->depth() >= Folder::MAX_DEPTH) {
                return back()->withErrors([
                    'name' => 'Klasör derinliği en fazla '.Folder::MAX_DEPTH.' seviye olabilir.',
                ])->withInput();
            }
        }

        if (Folder::siblingNameExists($parentId, $name)) {
            return back()->withErrors([
                'name' => 'Bu klasör içinde aynı adda başka bir klasör zaten mevcut.',
            ])->withInput();
        }

        Folder::create([
            'parent_id' => $parentId,
            'name' => $name,
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', "“{$name}” klasörü oluşturuldu.");
    }

    public function update(Request $request, Folder $klasor): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer', 'exists:folders,id'],
        ], [
            'name.required' => 'Klasör adı zorunludur.',
            'parent_id.exists' => 'Hedef üst klasör bulunamadı.',
        ]);

        $name = trim($validated['name']);
        $targetParentId = $request->has('parent_id')
            ? ($validated['parent_id'] !== null && $validated['parent_id'] !== '' ? (int) $validated['parent_id'] : null)
            : $klasor->parent_id;

        if ($targetParentId !== null) {
            $targetParent = Folder::findOrFail($targetParentId);

            if ($klasor->isAncestorOrSelf($targetParent)) {
                return back()->withErrors([
                    'parent_id' => 'Bir klasör kendi içine veya alt klasörüne taşınamaz.',
                ])->with('error', 'Bir klasör kendi içine veya alt klasörüne taşınamaz.');
            }

            $newDepth = $targetParent->depth() + 1 + $klasor->maxSubtreeDepth();
            if ($newDepth > Folder::MAX_DEPTH) {
                return back()->withErrors([
                    'parent_id' => 'Bu taşıma işlemi maksimum klasör derinliğini ('.Folder::MAX_DEPTH.') aşıyor.',
                ])->with('error', 'Bu taşıma işlemi maksimum klasör derinliğini ('.Folder::MAX_DEPTH.') aşıyor.');
            }
        }

        if (Folder::siblingNameExists($targetParentId, $name, $klasor->id)) {
            return back()->withErrors([
                'name' => 'Hedef konumda aynı adda başka bir klasör zaten mevcut.',
            ])->with('error', 'Hedef konumda aynı adda başka bir klasör zaten mevcut.');
        }

        $klasor->update([
            'name' => $name,
            'parent_id' => $targetParentId,
        ]);

        return back()->with('success', 'Klasör güncellendi.');
    }

    public function destroy(Folder $klasor): RedirectResponse
    {
        if ($klasor->children()->exists() || $klasor->documents()->exists()) {
            return back()->with('error', 'Klasör boş olmadığı için silinemez. Önce içindeki alt klasörleri ve belgeleri taşıyın veya silin.');
        }

        $parentId = $klasor->parent_id;
        $klasor->delete();

        return redirect()
            ->route('dosya.index', $parentId ? ['klasor' => $parentId] : [])
            ->with('success', 'Klasör silindi.');
    }
}
