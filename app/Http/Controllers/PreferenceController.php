<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PreferenceController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'theme' => ['sometimes', 'in:light,dark'],
            'sidebar_collapsed' => ['sometimes', 'boolean'],
        ]);

        $request->user()->forceFill($data)->saveQuietly();

        return response()->json(['ok' => true]);
    }
}
