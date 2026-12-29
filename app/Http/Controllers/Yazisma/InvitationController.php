<?php

namespace App\Http\Controllers\Yazisma;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CorrespondenceStatusHistory;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Email;
use App\Models\EmailAccount;
use App\Models\InvitationLetter;
use App\Models\InvitationRecipient;
use App\Services\Correspondence\EmailService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class InvitationController extends Controller
{
    public function index(Request $request)
    {
        $letters = InvitationLetter::withCount([
            'recipients',
            'recipients as accepted_count' => fn ($q) => $q->where('status', 'katilim_onaylandi'),
            'recipients as declined_count' => fn ($q) => $q->where('status', 'katilim_reddedildi'),
            'recipients as pending_count' => fn ($q) => $q->whereIn('status', ['gonderildi', 'teslim_edildi', 'katilim_bekleniyor']),
        ])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('title', 'like', "%{$request->q}%")
                ->orWhere('event_name', 'like', "%{$request->q}%")
                ->orWhere('subject', 'like', "%{$request->q}%")))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')
            ->paginate(15)->withQueryString();

        return view('yazisma.davet.index', [
            'letters' => $letters,
            'statuses' => InvitationLetter::statuses(),
        ]);
    }

    public function create()
    {
        return view('yazisma.davet.form', [
            'letter' => new InvitationLetter(['invitation_date' => now(), 'status' => 'taslak']),
            'accounts' => EmailAccount::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'event_name' => ['required', 'string', 'max:190'],
            'event_date' => ['nullable', 'date'],
            'invitation_date' => ['nullable', 'date'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'email_account_id' => ['nullable', 'exists:email_accounts,id'],
            'event_ref' => ['nullable', 'string', 'max:140'],
        ]);
        $data['status'] = 'taslak';
        $data['created_by'] = $request->user()->id;

        $letter = InvitationLetter::create($data);

        return redirect()->route('yazisma.davet.show', $letter)->with('success', 'Davet mektubu oluşturuldu. Şimdi davetlileri ekleyebilirsiniz.');
    }

    public function show(InvitationLetter $davet)
    {
        $davet->load(['recipients.emailRecord', 'recipients.pdfDocument', 'emailAccount', 'creator']);

        return view('yazisma.davet.show', [
            'letter' => $davet,
            'recipientStatuses' => InvitationRecipient::statuses(),
            'accounts' => EmailAccount::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function addRecipient(Request $request, InvitationLetter $davet): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:160'],
            'institution' => ['nullable', 'string', 'max:190'],
            'email' => ['required', 'email', 'max:190'],
        ]);

        if ($davet->recipients()->where('email', $data['email'])->exists()) {
            return back()->with('warning', 'Bu e-posta adresi zaten davet listesinde bulunuyor.');
        }

        $recipient = $davet->recipients()->create($data + ['status' => 'taslak']);
        CorrespondenceStatusHistory::log($recipient, null, 'taslak', 'Davet listesine eklendi');

        return back()->with('success', "{$recipient->full_name} davet listesine eklendi.");
    }

    public function removeRecipient(InvitationLetter $davet, InvitationRecipient $davetli): RedirectResponse
    {
        abort_unless($davetli->invitation_letter_id === $davet->id, 404);
        $davetli->delete();

        return back()->with('success', 'Davetli listeden kaldırıldı.');
    }

    public function recipientPdf(InvitationLetter $davet, InvitationRecipient $davetli)
    {
        abort_unless($davetli->invitation_letter_id === $davet->id, 404);

        $pdf = Pdf::loadView('yazisma.davet.pdf', [
            'letter' => $davet,
            'recipient' => $davetli,
            'rsvpUrl' => route('davet.rsvp.show', $davetli->rsvp_token),
        ]);

        return $pdf->download('davet-mektubu-'.$davetli->id.'.pdf');
    }

    /**
     * Toplu gönderim öncesi onay ekranı (yanlışlıkla toplu gönderimi engeller).
     */
    public function confirmSend(InvitationLetter $davet)
    {
        $pendingRecipients = $davet->recipients()->whereIn('status', ['taslak', 'hazirlaniyor'])->get();

        return view('yazisma.davet.onay', [
            'letter' => $davet,
            'pendingRecipients' => $pendingRecipients,
        ]);
    }

    public function sendBatch(Request $request, InvitationLetter $davet, EmailService $emailService): RedirectResponse
    {
        $request->validate(['confirm_send' => ['required', 'accepted']]);

        $recipients = $davet->recipients()->whereIn('status', ['taslak', 'hazirlaniyor'])->get();
        if ($recipients->isEmpty()) {
            return redirect()->route('yazisma.davet.show', $davet)->with('warning', 'Gönderilecek taslak davetli bulunmuyor.');
        }

        $account = $davet->emailAccount;
        $queued = 0;

        foreach ($recipients as $recipient) {
            $rsvpUrl = route('davet.rsvp.show', $recipient->rsvp_token);
            $bodyText = "Sayın {$recipient->full_name},\n\n{$davet->body}\n\nKatılım durumunuzu bildirmek için güvenli bağlantıyı kullanabilirsiniz:\n{$rsvpUrl}";

            // Davet PDF'ini private arşivde oluştur ve bağla
            $pdfBytes = Pdf::loadView('yazisma.davet.pdf', [
                'letter' => $davet,
                'recipient' => $recipient,
                'rsvpUrl' => $rsvpUrl,
            ])->output();

            $path = 'documents/correspondence/invitations/'.Str::random(40).'.pdf';
            Storage::disk('local')->put($path, $pdfBytes);

            $doc = Document::create([
                'name' => "Davet Mektubu - {$recipient->full_name}",
                'original_name' => Str::slug($recipient->full_name).'-davet.pdf',
                'path' => $path,
                'mime' => 'application/pdf',
                'size' => strlen($pdfBytes),
                'extension' => 'pdf',
                'current_version' => 1,
                'status' => 'aktif',
                'attachable_type' => 'davet',
                'attachable_id' => $davet->id,
                'uploaded_by' => $request->user()->id,
            ]);
            DocumentVersion::create([
                'document_id' => $doc->id,
                'version' => 1,
                'path' => $path,
                'original_name' => $doc->original_name,
                'mime' => 'application/pdf',
                'size' => $doc->size,
                'uploaded_by' => $request->user()->id,
                'note' => 'Davet mektubu PDF',
            ]);

            $email = Email::create([
                'email_account_id' => $account?->id,
                'direction' => 'outgoing',
                'from_address' => $account?->email ?? $request->user()->email,
                'from_name' => $account?->name ?? $request->user()->name,
                'to_addresses' => [$recipient->email],
                'cc_addresses' => [],
                'bcc_addresses' => [],
                'subject' => $davet->subject,
                'body_text' => $bodyText,
                'is_read' => true,
                'is_private' => false,
                'status' => 'taslak',
                'delivery_status' => 'bekliyor',
                'event_ref' => $davet->event_ref ?: $davet->event_name,
                'created_by' => $request->user()->id,
            ]);
            $email->attachments()->syncWithoutDetaching([$doc->id]);

            $emailService->queueSend($email);

            $prev = $recipient->status;
            $recipient->update([
                'status' => 'katilim_bekleniyor',
                'sent_at' => now(),
                'email_id' => $email->id,
                'pdf_document_id' => $doc->id,
            ]);
            CorrespondenceStatusHistory::log($recipient, $prev, 'katilim_bekleniyor', 'Davet gönderim kuyruğuna alındı');
            $queued++;
        }

        $davet->update(['status' => 'gonderildi']);
        AuditLog::record('yazisma', 'update', "Davet toplu gönderimi kuyruğa alındı ({$queued} kişi): {$davet->title}", $davet);

        return redirect()->route('yazisma.davet.show', $davet)->with('success', "{$queued} davetli için gönderim kuyruğa alındı.");
    }

    public function destroy(InvitationLetter $davet): RedirectResponse
    {
        $davet->delete();

        return redirect()->route('yazisma.davet.index')->with('success', 'Davet mektubu silindi.');
    }

    /* ---------------- Public Güvenli RSVP Ekranı ---------------- */

    public function rsvpShow(string $token)
    {
        if (strlen($token) < 32) {
            abort(404);
        }
        $recipient = InvitationRecipient::with('letter')->where('rsvp_token', $token)->firstOrFail();

        return view('yazisma.davet.rsvp', compact('recipient'));
    }

    public function rsvpRespond(Request $request, string $token): RedirectResponse
    {
        if (strlen($token) < 32) {
            abort(404);
        }
        $recipient = InvitationRecipient::with('letter')->where('rsvp_token', $token)->firstOrFail();

        if ($recipient->status === 'iptal' || $recipient->letter?->status === 'iptal') {
            return back()->with('error', 'Bu davet iptal edilmiştir.');
        }

        $data = $request->validate([
            'response' => ['required', 'in:katilim_onaylandi,katilim_reddedildi'],
            'rsvp_note' => ['nullable', 'string', 'max:500'],
        ]);

        $prev = $recipient->status;
        $recipient->update([
            'status' => $data['response'],
            'rsvp_responded_at' => now(),
            'rsvp_note' => $data['rsvp_note'] ?? null,
        ]);

        CorrespondenceStatusHistory::log($recipient, $prev, $data['response'], 'Davetli RSVP yanıtı: '.($data['rsvp_note'] ?? '—'));
        AuditLog::record('yazisma', 'update', "RSVP yanıtı alındı ({$recipient->full_name}): {$data['response']}", $recipient);

        return back()->with('success', 'Katılım yanıtınız kaydedildi. Teşekkür ederiz.');
    }
}
