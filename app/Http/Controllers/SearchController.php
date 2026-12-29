<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['groups' => []]);
        }

        $groups = [];
        foreach (config('search.sources', []) as $source) {
            $model = $source['model'];
            if (! class_exists($model) || ! method_exists($model, 'globalSearch')) {
                continue;
            }
            if (! Gate::allows($source['permission'])) {
                continue;
            }
            $items = $model::globalSearch($q);
            if (! empty($items)) {
                $groups[] = ['label' => $source['label'], 'icon' => $source['icon'], 'items' => array_slice($items, 0, 5)];
            }
        }

        return response()->json(['groups' => $groups]);
    }
}
