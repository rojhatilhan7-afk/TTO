<?php

namespace App\Http\Controllers\Enterprise;

use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Models\AuditLog;
use App\Models\EntityLink;
use App\Models\StudioDocument;
use App\Models\StudioDocumentVersion;
use App\Services\Enterprise\AssistantAndMemoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AssistantController extends Controller
{
    public function index(Request $request, AssistantAndMemoryService $service)
    {
        $user = $request->user();
        $conversations = AiConversation::where('user_id', $user->id)->latest('updated_at')->limit(15)->get();
        $activeConv = $request->filled('konusma')
            ? AiConversation::where('user_id', $user->id)->find($request->integer('konusma'))
            : $conversations->first();

        $memoryQuery = trim((string) $request->query('hafiza', ''));
        $memoryResults = $memoryQuery !== '' ? $service->searchMemory($user, $memoryQuery) : [];

        $links = EntityLink::latest('id')->limit(20)->get();

        return view('asistan.index', [
            'conversations' => $conversations,
            'activeConv' => $activeConv,
            'memoryQuery' => $memoryQuery,
            'memoryResults' => $memoryResults,
            'links' => $links,
            'aiConfigured' => (bool) config('services.ai.api_key'),
        ]);
    }

    public function ask(Request $request, AssistantAndMemoryService $service): RedirectResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:500'],
            'conversation_id' => ['nullable', 'integer'],
        ]);

        $user = $request->user();
        $res = $service->ask($user, $data['question']);

        $conv = ! empty($data['conversation_id'])
            ? AiConversation::where('user_id', $user->id)->find($data['conversation_id'])
            : null;

        $messages = $conv?->messages_json ?? [];
        $messages[] = ['role' => 'user', 'text' => $data['question'], 'at' => now()->format('H:i')];
        $messages[] = [
            'role' => 'assistant',
            'text' => $res['answer'],
            'citations' => $res['citations'],
            'provider' => $res['provider'],
            'at' => now()->format('H:i'),
        ];

        if ($conv) {
            $conv->update([
                'provider' => $res['provider'],
                'messages_json' => $messages,
                'pending_action_json' => $res['suggested_action'],
                'action_status' => $res['suggested_action'] ? 'onay_bekliyor' : $conv->action_status,
            ]);
        } else {
            $conv = AiConversation::create([
                'user_id' => $user->id,
                'title' => Str::limit($data['question'], 80),
                'provider' => $res['provider'],
                'messages_json' => $messages,
                'pending_action_json' => $res['suggested_action'],
                'action_status' => $res['suggested_action'] ? 'onay_bekliyor' : null,
            ]);
        }

        AuditLog::record('asistan', 'create', 'Yönetici Asistanı sorgusu çalıştırıldı', $conv);

        return redirect()->route('asistan.index', ['konusma' => $conv->id]);
    }

    /** Kontrollü işlem yürütme: yalnızca kullanıcının açık onayı ve RBAC yetkisi ile taslak belge üretir. */
    public function confirmAction(Request $request, AiConversation $konusma): RedirectResponse
    {
        abort_unless($konusma->user_id === $request->user()->id || $request->user()->isSuperAdmin(), 403);
        abort_unless($request->user()->can('asistan.execute') && $request->user()->can('document-studio.create'), 403);
        abort_unless($konusma->action_status === 'onay_bekliyor' && ! empty($konusma->pending_action_json), 422);

        $docNo = 'BLG-'.now()->format('Y').'-'.strtoupper(Str::random(5));
        $lastAssistant = collect($konusma->messages_json ?? [])->where('role', 'assistant')->last();
        $html = '<h1>'.e($konusma->pending_action_json['label'] ?? 'Asistan Rapor Taslağı').'</h1>'
            .'<p><strong>Belge No:</strong> '.e($docNo).' · <strong>Tarih:</strong> '.now()->format('d.m.Y H:i').'</p>'
            .'<p>'.nl2br(e($lastAssistant['text'] ?? '')).'</p>';

        $doc = StudioDocument::create([
            'document_no' => $docNo,
            'title' => Str::limit($konusma->pending_action_json['label'] ?? 'Asistan Rapor Taslağı', 180),
            'doc_type' => 'faaliyet_raporu',
            'source_module' => 'asistan',
            'source_record_id' => $konusma->id,
            'body_html' => $html,
            'header_text' => 'Teknoloji Transfer Ofisi · Akıllı Asistan Taslağı',
            'footer_text' => 'TTO Management',
            'page_settings_json' => ['size' => 'a4', 'orientation' => 'portrait', 'margin_mm' => 20, 'show_page_numbers' => true, 'font_family' => 'DejaVu Sans'],
            'status' => 'taslak',
            'current_version' => 1,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        StudioDocumentVersion::create([
            'studio_document_id' => $doc->id,
            'version' => 1,
            'title' => $doc->title,
            'body_html' => $doc->body_html,
            'change_note' => 'Akıllı Asistan onaylı aksiyonu ile oluşturuldu',
            'created_by' => $request->user()->id,
        ]);

        $konusma->update(['action_status' => 'uygulandi']);
        AuditLog::record('asistan', 'approve', "Asistan işlem taslağı kullanıcı onayıyla yürütüldü → {$doc->document_no}", $doc);

        return redirect()->route('studyo.edit', $doc)->with('success', 'Onayınızla Belge Stüdyosu taslağı oluşturuldu.');
    }

    /** Özel Özellik 1 — Akıllı Veri İlişkilendirme kaydı oluşturma. */
    public function storeLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'source_type' => ['required', 'string', 'max:50'],
            'source_id' => ['required', 'integer', 'min:1'],
            'target_type' => ['required', 'string', 'max:50'],
            'target_id' => ['required', 'integer', 'min:1'],
            'relation_type' => ['required', 'string', 'max:60'],
        ]);

        $link = EntityLink::create(array_merge($data, [
            'confidence' => 100,
            'status' => 'onayli',
            'created_by' => $request->user()->id,
        ]));
        AuditLog::record('asistan', 'create', "Kurumsal veri ilişkisi eklendi: {$link->source_type}#{$link->source_id} → {$link->target_type}#{$link->target_id}", $link);

        return back()->with('success', 'Kurumsal veri ilişkisi kaydedildi.');
    }
}
