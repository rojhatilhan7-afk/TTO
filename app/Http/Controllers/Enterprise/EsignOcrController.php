<?php

namespace App\Http\Controllers\Enterprise;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\DocumentOcrJob;
use App\Models\EsignRequest;
use App\Models\StudioDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EsignOcrController extends Controller
{
    public function index()
    {
        $requests = EsignRequest::with(['studioDocument', 'document'])->latest('id')->paginate(15);
        $ocrJobs = DocumentOcrJob::with('document')->latest('id')->limit(20)->get();
        $studioDocs = StudioDocument::latest('id')->limit(30)->get(['id', 'document_no', 'title']);
        $documents = Document::where('approval_status', 'onaylandi')->latest('id')->limit(30)->get(['id', 'name', 'extension']);

        $providers = [
            'eimza' => ['label' => 'Nitelikli Elektronik İmza (e-İmza)', 'configured' => (bool) env('ESIGN_API_URL')],
            'kep' => ['label' => 'Kayıtlı Elektronik Posta (KEP)', 'configured' => (bool) env('KEP_API_URL')],
            'uets' => ['label' => 'Ulusal Elektronik Tebligat (UETS)', 'configured' => (bool) env('UETS_API_URL')],
            'tesseract' => ['label' => 'Türkçe OCR Motoru (Tesseract CLI)', 'configured' => trim((string) shell_exec('which tesseract 2>/dev/null')) !== ''],
        ];

        return view('eimza.index', compact('requests', 'ocrJobs', 'studioDocs', 'documents', 'providers'));
    }

    /** Gerçek sağlayıcı olmadan demo/sahte imza ÜRETMEZ; belge SHA-256 hash'i hesaplar ve 'saglayici_bekliyor' kaydeder. */
    public function storeEsign(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'studio_document_id' => ['required', 'exists:studio_documents,id'],
            'provider' => ['required', 'in:eimza,kep,uets'],
            'signer_name' => ['required', 'string', 'max:140'],
            'signer_email' => ['required', 'email', 'max:160'],
        ]);

        $doc = StudioDocument::findOrFail($data['studio_document_id']);
        $hash = hash('sha256', $doc->document_no.'|'.$doc->current_version.'|'.$doc->body_html);

        $req = EsignRequest::create([
            'request_no' => 'IMZ-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
            'studio_document_id' => $doc->id,
            'provider' => $data['provider'],
            'document_hash' => $hash,
            'signers_json' => [['order' => 1, 'name' => $data['signer_name'], 'email' => $data['signer_email'], 'status' => 'bekliyor']],
            'status' => 'saglayici_bekliyor',
            'verification_note' => 'Sağlayıcı sertifika/API erişimi yapılandırılmadığı için resmî gönderim başlatılmadı; belge bütünlük hash değeri kaydedildi.',
            'created_by' => $request->user()->id,
        ]);

        AuditLog::record('eimza', 'create', "E-İmza hazırlık talebi oluşturuldu: {$req->request_no} (SHA-256: ".substr($hash, 0, 12).'…)', $req);

        return back()->with('info', "İmza talebi ({$req->request_no}) hazırlık durumunda kaydedildi. Gerçek sağlayıcı yapılandırıldığında gönderime hazır.");
    }

    /** Onaylı private belgeden metin/OCR çıkarımı yapar; sonuçlar her zaman 'onay_bekliyor' olarak saklanır. */
    public function runOcr(Request $request): RedirectResponse
    {
        $data = $request->validate(['document_id' => ['required', 'exists:documents,id']]);
        $doc = Document::findOrFail($data['document_id']);
        abort_unless($doc->canBeAccessedBy($request->user()), 403);

        $abs = Storage::disk('local')->path($doc->path);
        $text = '';
        $confidence = 0;
        $engine = 'text_extract';
        $error = null;

        if (! file_exists($abs)) {
            $error = 'Dosya depolama alanında bulunamadı.';
        } elseif (in_array(strtolower($doc->extension), ['txt', 'csv', 'md'], true)) {
            $text = Str::limit((string) file_get_contents($abs), 10000);
            $confidence = 95;
        } else {
            $hasTesseract = trim((string) shell_exec('which tesseract 2>/dev/null')) !== '';
            if ($hasTesseract) {
                $engine = 'tesseract_tur';
                $text = trim((string) shell_exec('tesseract '.escapeshellarg($abs).' stdout -l tur 2>/dev/null'));
                $confidence = $text !== '' ? 75 : 0;
            } else {
                $engine = 'ocr_unavailable';
                $error = 'Tesseract Türkçe OCR motoru sunucuda kurulu değil; görsel/taranmış belge metni otomatik çıkarılamadı.';
            }
        }

        $job = DocumentOcrJob::create([
            'document_id' => $doc->id,
            'status' => $error ? 'basarisiz' : 'onay_bekliyor',
            'extracted_text' => $text ?: null,
            'confidence_score' => $confidence,
            'engine' => $engine,
            'error_message' => $error,
        ]);

        AuditLog::record('eimza', 'create', "Belge OCR işi çalıştırıldı (#{$job->id} / {$job->status})", $job);

        return back()->with($error ? 'warning' : 'success', $error ?: 'OCR metni çıkarıldı ve kullanıcı onayına sunuldu.');
    }

    public function approveOcr(Request $request, DocumentOcrJob $ocr): RedirectResponse
    {
        $ocr->update(['status' => 'onaylandi', 'approved_by' => $request->user()->id, 'approved_at' => now()]);
        AuditLog::record('eimza', 'approve', "OCR çıkarım sonucu onaylandı (#{$ocr->id})", $ocr);

        return back()->with('success', 'OCR metni doğrulandı ve onaylandı.');
    }
}
