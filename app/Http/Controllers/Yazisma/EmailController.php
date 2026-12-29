<?php

namespace App\Http\Controllers\Yazisma;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CorrespondenceStatusHistory;
use App\Models\Document;
use App\Models\Email;
use App\Models\EmailAccount;
use App\Models\OfficialCorrespondence;
use App\Models\Personnel;
use App\Models\User;
use App\Notifications\AlertNotification;
use App\Services\Correspondence\EmailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailController extends Controller
{
    public function incoming(Request $request)
    {
        return $this->listing($request, 'incoming');
    }

    public function outgoing(Request $request)
    {
        return $this->listing($request, 'outgoing');
    }

    private function listing(Request $request, string $direction)
    {
        $user = $request->user();
        $emails = Email::with(['account', 'assignedPersonnel', 'officialCorrespondence'])
            ->withCount('attachments')
            ->visibleTo($user)
            ->where('direction', $direction)
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('subject', 'like', "%{$request->q}%")
                ->orWhere('from_address', 'like', "%{$request->q}%")
                ->orWhere('from_name', 'like', "%{$request->q}%")
                ->orWhere('project_ref', 'like', "%{$request->q}%")
                ->orWhere('event_ref', 'like', "%{$request->q}%")))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('personnel_id'), fn ($q) => $q->where('assigned_personnel_id', $request->personnel_id))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->latest('id')
            ->paginate(20)->withQueryString();

        return view('yazisma.eposta.index', [
            'direction' => $direction,
            'emails' => $emails,
            'statuses' => $direction === 'incoming' ? Email::incomingStatuses() : Email::outgoingStatuses(),
            'personnel' => Personnel::orderBy('first_name')->get(),
            'accounts' => EmailAccount::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request)
    {
        return view('yazisma.eposta.create', [
            'accounts' => EmailAccount::where('is_active', true)->orderBy('name')->get(),
            'correspondences' => OfficialCorrespondence::visibleTo($request->user())->latest('id')->limit(50)->get(),
            'personnel' => Personnel::active()->orderBy('first_name')->get(),
            'selectedCorrespondenceId' => $request->query('official_correspondence_id'),
        ]);
    }

    public function store(Request $request, EmailService $emailService): RedirectResponse
    {
        $action = $request->input('submit_action', 'draft');
        if ($action === 'send') {
            $this->authorize('correspondence.send');
        }

        $data = $request->validate([
            'email_account_id' => ['nullable', 'exists:email_accounts,id'],
            'to' => ['required', 'string'],
            'cc' => ['nullable', 'string'],
            'bcc' => ['nullable', 'string'],
            'subject' => ['required', 'string', 'max:255'],
            'body_text' => ['required', 'string'],
            'is_private' => ['sometimes', 'boolean'],
            'official_correspondence_id' => ['nullable', 'exists:official_correspondences,id'],
            'project_ref' => ['nullable', 'string', 'max:140'],
            'event_ref' => ['nullable', 'string', 'max:140'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:20480', 'mimes:'.implode(',', Document::ALLOWED_EXTENSIONS)],
        ]);

        $to = $this->parseEmails($data['to']);
        if (empty($to)) {
            return back()->withErrors(['to' => 'En az bir geçerli alıcı e-posta adresi giriniz.'])->withInput();
        }

        $account = ! empty($data['email_account_id']) ? EmailAccount::find($data['email_account_id']) : null;

        $email = Email::create([
            'email_account_id' => $account?->id,
            'direction' => 'outgoing',
            'from_address' => $account?->email ?? $request->user()->email,
            'from_name' => $account?->name ?? $request->user()->name,
            'to_addresses' => $to,
            'cc_addresses' => $this->parseEmails($data['cc'] ?? ''),
            'bcc_addresses' => $this->parseEmails($data['bcc'] ?? ''),
            'subject' => $data['subject'],
            'body_text' => $data['body_text'],
            'is_read' => true,
            'is_private' => (bool) ($data['is_private'] ?? false),
            'status' => 'taslak',
            'delivery_status' => 'bekliyor',
            'official_correspondence_id' => $data['official_correspondence_id'] ?? null,
            'project_ref' => $data['project_ref'] ?? null,
            'event_ref' => $data['event_ref'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        CorrespondenceStatusHistory::log($email, null, 'taslak', 'E-posta taslağı oluşturuldu');

        if ($request->hasFile('attachments')) {
            $emailService->attachUploadedFiles($email, $request->file('attachments'), $request->user()->id);
        }

        if ($action === 'send') {
            $emailService->queueSend($email);

            return redirect()->route('yazisma.eposta.show', $email)->with('success', 'E-posta gönderim kuyruğuna alındı.');
        }

        return redirect()->route('yazisma.eposta.show', $email)->with('success', 'E-posta taslak olarak kaydedildi.');
    }

    public function storeIncoming(Request $request, EmailService $emailService): RedirectResponse
    {
        $data = $request->validate([
            'email_account_id' => ['nullable', 'exists:email_accounts,id'],
            'from_address' => ['required', 'email', 'max:190'],
            'from_name' => ['nullable', 'string', 'max:160'],
            'to' => ['required', 'string'],
            'subject' => ['required', 'string', 'max:255'],
            'body_text' => ['nullable', 'string'],
            'message_id' => ['nullable', 'string', 'max:190'],
            'is_private' => ['sometimes', 'boolean'],
            'official_correspondence_id' => ['nullable', 'exists:official_correspondences,id'],
            'project_ref' => ['nullable', 'string', 'max:140'],
            'event_ref' => ['nullable', 'string', 'max:140'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:20480', 'mimes:'.implode(',', Document::ALLOWED_EXTENSIONS)],
        ]);

        $account = ! empty($data['email_account_id']) ? EmailAccount::find($data['email_account_id']) : null;
        $res = $emailService->ingestIncoming([
            'message_id' => $data['message_id'] ?? null,
            'from_address' => $data['from_address'],
            'from_name' => $data['from_name'] ?? null,
            'to' => $this->parseEmails($data['to']) ?: [$account?->email ?? 'tto@local'],
            'subject' => $data['subject'],
            'body_text' => $data['body_text'] ?? null,
            'is_private' => (bool) ($data['is_private'] ?? false),
            'official_correspondence_id' => $data['official_correspondence_id'] ?? null,
            'project_ref' => $data['project_ref'] ?? null,
            'event_ref' => $data['event_ref'] ?? null,
        ], $account);

        if (! $res['created']) {
            return back()->with('warning', 'Bu Message-ID ile aynı e-posta zaten kayıtlı (mükerrer kayıt engellendi).');
        }

        if ($request->hasFile('attachments')) {
            $emailService->attachUploadedFiles($res['email'], $request->file('attachments'), $request->user()->id);
        }

        return redirect()->route('yazisma.eposta.show', $res['email'])->with('success', 'Gelen e-posta kaydedildi.');
    }

    public function show(Request $request, Email $eposta)
    {
        abort_unless($eposta->isAccessibleBy($request->user()), 403);

        if ($eposta->direction === 'incoming' && ! $eposta->is_read) {
            $eposta->forceFill([
                'is_read' => true,
                'status' => $eposta->status === 'okunmadi' ? 'okundu' : $eposta->status,
            ])->saveQuietly();
        }

        $eposta->load(['account', 'assignedPersonnel', 'officialCorrespondence', 'attachments', 'statusHistories.user', 'creator']);

        return view('yazisma.eposta.show', [
            'email' => $eposta,
            'statuses' => $eposta->direction === 'incoming' ? Email::incomingStatuses() : Email::outgoingStatuses(),
            'personnel' => Personnel::active()->orderBy('first_name')->get(),
            'correspondences' => OfficialCorrespondence::visibleTo($request->user())->latest('id')->limit(50)->get(),
        ]);
    }

    public function updateStatus(Request $request, Email $eposta): RedirectResponse
    {
        abort_unless($eposta->isAccessibleBy($request->user()), 403);
        $allowed = array_keys($eposta->direction === 'incoming' ? Email::incomingStatuses() : Email::outgoingStatuses());

        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', $allowed)],
            'official_correspondence_id' => ['nullable', 'exists:official_correspondences,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($data['status'] === 'arsivlendi') {
            $this->authorize('correspondence.archive');
        }

        $prev = $eposta->status;
        $eposta->update([
            'status' => $data['status'],
            'official_correspondence_id' => $data['official_correspondence_id'] ?? $eposta->official_correspondence_id,
        ]);
        CorrespondenceStatusHistory::log($eposta, $prev, $data['status'], $data['note'] ?? null);

        return back()->with('success', 'E-posta durumu güncellendi.');
    }

    public function assign(Request $request, Email $eposta): RedirectResponse
    {
        abort_unless($eposta->isAccessibleBy($request->user()), 403);
        $data = $request->validate([
            'assigned_personnel_id' => ['required', 'exists:personnel,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $personnel = Personnel::findOrFail($data['assigned_personnel_id']);
        $prev = $eposta->status;
        $eposta->update([
            'assigned_personnel_id' => $personnel->id,
            'status' => $eposta->direction === 'incoming' ? 'atandi' : $eposta->status,
        ]);

        CorrespondenceStatusHistory::log($eposta, $prev, $eposta->status, "Atanan personel: {$personnel->full_name}".(! empty($data['note']) ? " · {$data['note']}" : ''));
        AuditLog::record('yazisma', 'assign', "E-posta personele atandı: {$personnel->full_name}", $eposta);

        if ($personnel->user_id && ($targetUser = User::find($personnel->user_id))) {
            $targetUser->notify(new AlertNotification([
                'key' => "email-assign-{$eposta->id}-{$personnel->id}-".now()->timestamp,
                'title' => "Size e-posta atandı: {$eposta->subject}",
                'body' => "Gönderen: {$eposta->from_address}",
                'tone' => 'primary',
                'icon' => 'bi-envelope-check',
                'url' => route('yazisma.eposta.show', $eposta),
                'permission' => 'correspondence.view',
            ]));
        }

        return back()->with('success', "E-posta {$personnel->full_name} personeline atandı.");
    }

    public function send(Request $request, Email $eposta, EmailService $emailService): RedirectResponse
    {
        abort_unless($eposta->isAccessibleBy($request->user()), 403);
        if ($eposta->direction !== 'outgoing') {
            return back()->with('error', 'Yalnızca giden e-postalar gönderilebilir.');
        }
        $emailService->queueSend($eposta);

        return back()->with('success', 'E-posta gönderim kuyruğuna alındı.');
    }

    public function destroy(Request $request, Email $eposta): RedirectResponse
    {
        abort_unless($eposta->isAccessibleBy($request->user()), 403);
        $direction = $eposta->direction;
        $eposta->delete();

        return redirect()->route($direction === 'incoming' ? 'yazisma.eposta.gelen' : 'yazisma.eposta.giden')
            ->with('success', 'E-posta kaydı silindi.');
    }

    /** @return array<int, string> */
    private function parseEmails(string $raw): array
    {
        return collect(preg_split('/[,;\s]+/', $raw))
            ->map(fn ($e) => trim($e))
            ->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL) !== false)
            ->unique()
            ->values()
            ->all();
    }
}
