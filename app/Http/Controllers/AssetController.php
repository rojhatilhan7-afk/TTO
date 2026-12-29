<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AuditLog;
use App\Models\Personnel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AssetController extends Controller
{
    public function index(Request $request)
    {
        $assets = Asset::query()
            ->with('personnel')
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->string('q')->trim()->toString();
                $q->where(fn ($w) => $w
                    ->where('asset_no', 'like', "%{$term}%")
                    ->orWhere('name', 'like', "%{$term}%")
                    ->orWhere('serial_number', 'like', "%{$term}%")
                    ->orWhere('brand', 'like', "%{$term}%")
                    ->orWhere('model', 'like', "%{$term}%")
                    ->orWhere('location', 'like', "%{$term}%"));
            })
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')->toString()))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('personnel_id'), fn ($q) => $q->where('personnel_id', $request->integer('personnel_id')))
            ->when($request->boolean('warranty_expiring'), fn ($q) => $q
                ->where('status', '!=', 'hurda')
                ->whereNotNull('warranty_end_date')
                ->whereBetween('warranty_end_date', [now()->startOfDay(), now()->addDays(30)->endOfDay()]))
            ->when($request->filled('warranty_status'), function ($q) use ($request) {
                $ws = $request->string('warranty_status')->toString();
                $today = now()->toDateString();
                $limit = now()->addDays(30)->toDateString();
                if ($ws === 'suresi_dolmus') {
                    $q->whereNotNull('warranty_end_date')->whereDate('warranty_end_date', '<', $today);
                } elseif ($ws === 'yaklasiyor') {
                    $q->whereNotNull('warranty_end_date')->whereBetween('warranty_end_date', [$today, $limit]);
                } elseif ($ws === 'aktif') {
                    $q->whereNotNull('warranty_end_date')->whereDate('warranty_end_date', '>', $limit);
                } elseif ($ws === 'bilinmiyor') {
                    $q->whereNull('warranty_end_date')->whereNull('has_warranty');
                } elseif ($ws === 'yok') {
                    $q->where('has_warranty', false);
                }
            })
            ->orderBy('asset_no')
            ->paginate(15)
            ->withQueryString();

        $categories = Asset::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $personnel = Personnel::orderBy('first_name')->orderBy('last_name')->get();

        $stats = [
            'total' => Asset::count(),
            'assigned' => Asset::where('status', 'zimmetli')->count(),
            'available' => Asset::where('status', 'aktif')->count(),
            'maintenance' => Asset::whereIn('status', ['bakimda', 'ariza'])->count(),
        ];

        return view('demirbas.index', [
            'assets' => $assets,
            'categories' => $categories,
            'personnel' => $personnel,
            'statuses' => Asset::statuses(),
            'stats' => $stats,
        ]);
    }

    public function create()
    {
        return view('demirbas.form', [
            'asset' => new Asset(['status' => 'aktif']),
            'statuses' => ['aktif' => 'Aktif (Boşta)', 'bakimda' => 'Bakımda', 'ariza' => 'Arızalı', 'hurda' => 'Hurda'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        if ($request->hasFile('invoice')) {
            $data['invoice_path'] = $this->storeInvoice($request);
        }
        unset($data['invoice']);

        $asset = Asset::create($data);

        return redirect()->route('demirbas.show', $asset)->with('success', 'Demirbaş kaydı oluşturuldu.');
    }

    public function show(Asset $demirbas)
    {
        $demirbas->load([
            'personnel',
            'activeAssignment.personnel',
            'assignments.personnel',
            'assignments.assignedBy',
            'maintenances.createdBy',
        ]);

        $personnel = Personnel::active()->orderBy('first_name')->orderBy('last_name')->get();
        $qrSvg = $this->renderQrSvg($demirbas, 160);

        return view('demirbas.show', [
            'asset' => $demirbas,
            'personnel' => $personnel,
            'qrSvg' => $qrSvg,
        ]);
    }

    public function edit(Asset $demirbas)
    {
        $statuses = $demirbas->status === 'zimmetli'
            ? ['zimmetli' => 'Zimmetli']
            : ['aktif' => 'Aktif (Boşta)', 'bakimda' => 'Bakımda', 'ariza' => 'Arızalı', 'hurda' => 'Hurda'];

        return view('demirbas.form', [
            'asset' => $demirbas,
            'statuses' => $statuses,
        ]);
    }

    public function update(Request $request, Asset $demirbas): RedirectResponse
    {
        $data = $this->validated($request, $demirbas);

        // Zimmetli demirbaşın durumu buradan değiştirilemez (iade işlemi kullanılmalıdır)
        if ($demirbas->status === 'zimmetli') {
            $data['status'] = 'zimmetli';
        }

        if ($request->hasFile('invoice')) {
            if ($demirbas->invoice_path && Storage::disk('local')->exists($demirbas->invoice_path)) {
                Storage::disk('local')->delete($demirbas->invoice_path);
            }
            $data['invoice_path'] = $this->storeInvoice($request);
        }
        unset($data['invoice']);

        $demirbas->update($data);

        return redirect()->route('demirbas.show', $demirbas)->with('success', 'Demirbaş bilgileri güncellendi.');
    }

    public function destroy(Asset $demirbas): RedirectResponse
    {
        if ($demirbas->personnel_id !== null || $demirbas->status === 'zimmetli' || $demirbas->assignments()->whereNull('returned_at')->exists()) {
            return back()->with('error', 'Zimmetli demirbaş silinemez. Önce iade işlemini gerçekleştirin.');
        }

        if ($demirbas->invoice_path && Storage::disk('local')->exists($demirbas->invoice_path)) {
            Storage::disk('local')->delete($demirbas->invoice_path);
        }

        $demirbas->delete();

        return redirect()->route('demirbas.index')->with('success', 'Demirbaş silindi.');
    }

    public function qr(Asset $demirbas): Response
    {
        $svg = $this->renderQrSvg($demirbas, 240);

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function label(Asset $demirbas)
    {
        return view('demirbas.etiket', [
            'asset' => $demirbas,
            'qrSvg' => $this->renderQrSvg($demirbas, 180),
        ]);
    }

    public function receipt(Asset $demirbas, ?AssetAssignment $zimmet = null)
    {
        if ($zimmet && $zimmet->asset_id !== $demirbas->id) {
            abort(404);
        }

        $assignment = $zimmet ?? $demirbas->assignments()->first();

        if (! $assignment) {
            return back()->with('error', 'Bu demirbaş için tutanak oluşturulacak zimmet kaydı bulunamadı.');
        }

        $assignment->load(['personnel', 'assignedBy', 'asset']);

        $pdf = Pdf::loadView('demirbas.tutanak-pdf', [
            'asset' => $demirbas,
            'assignment' => $assignment,
            'isReturn' => $assignment->returned_at !== null,
        ])->setPaper('a4');

        $filename = Str::slug($demirbas->asset_no.'-'.($assignment->returned_at ? 'iade' : 'zimmet').'-tutanagi').'.pdf';

        return $pdf->stream($filename);
    }

    public function invoice(Asset $demirbas)
    {
        if (! $demirbas->invoice_path || ! Storage::disk('local')->exists($demirbas->invoice_path)) {
            abort(404, 'Fatura dosyası bulunamadı.');
        }

        AuditLog::record(
            'demirbas',
            'download',
            "{$demirbas->name} ({$demirbas->asset_no}) fatura dosyası indirildi.",
            $demirbas,
        );

        $ext = pathinfo($demirbas->invoice_path, PATHINFO_EXTENSION);
        $downloadName = Str::slug($demirbas->asset_no.'-fatura').($ext ? ".{$ext}" : '');

        return Storage::disk('local')->download($demirbas->invoice_path, $downloadName);
    }

    private function renderQrSvg(Asset $asset, int $size = 240): string
    {
        $renderer = new ImageRenderer(new RendererStyle($size), new SvgImageBackEnd());
        $writer = new Writer($renderer);

        return $writer->writeString(route('demirbas.show', $asset));
    }

    private function storeInvoice(Request $request): string
    {
        $file = $request->file('invoice');
        $ext = strtolower($file->getClientOriginalExtension());
        $storedName = Str::random(40).($ext ? ".{$ext}" : '');

        return $file->storeAs('invoices/demirbas', $storedName, 'local');
    }

    private function validated(Request $request, ?Asset $asset = null): array
    {
        $allowedStatuses = $asset && $asset->status === 'zimmetli'
            ? 'zimmetli'
            : 'aktif,bakimda,ariza,hurda';

        return $request->validate([
            'asset_no' => ['required', 'string', 'max:60', 'unique:assets,asset_no'.($asset ? ",{$asset->id}" : '')],
            'name' => ['required', 'string', 'max:180'],
            'category' => ['nullable', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'serial_number' => ['nullable', 'string', 'max:120'],
            'purchase_date' => ['nullable', 'date'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'invoice_no' => ['nullable', 'string', 'max:100'],
            'invoice' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:20480'],
            'warranty_end_date' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:180'],
            'unit' => ['nullable', 'string', 'max:120'],
            'status' => ['required', "in:{$allowedStatuses}"],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
