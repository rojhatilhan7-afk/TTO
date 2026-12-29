<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    public function index()
    {
        $driver = DB::connection()->getDriverName();
        $version = match ($driver) {
            'sqlite' => DB::selectOne('select sqlite_version() as v')->v,
            default => DB::selectOne('select version() as v')->v,
        };

        return view('ayar.index', [
            'info' => [
                'Uygulama' => config('app.name'),
                'Ortam' => config('app.env'),
                'Laravel' => app()->version(),
                'PHP' => PHP_VERSION,
                'Veritabanı' => $driver.' '.$version,
                'Saat Dilimi' => config('app.timezone'),
                'Dil' => config('app.locale'),
                'Dosya Deposu' => 'storage/app/private (public erişime kapalı)',
            ],
        ]);
    }
}
