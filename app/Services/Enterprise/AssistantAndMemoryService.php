<?php

namespace App\Services\Enterprise;

use App\Models\Asset;
use App\Models\CalculationHistory;
use App\Models\Document;
use App\Models\OfficialCorrespondence;
use App\Models\StudioDocument;
use App\Models\TtoCollaboration;
use App\Models\TtoIpRecord;
use App\Models\TtoProject;
use App\Models\TtoTraining;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Aşama 2.6 Akıllı Yönetici Asistanı & Özel Özellik 2 Kurumsal Hafıza.
 * - Yalnızca kullanıcının RBAC/PBAC yetkisi olan gerçek DB kayıtlarını sorgular.
 * - Prompt injection ve serbest SQL girişimlerini engeller.
 * - Harici AI API anahtarı yoksa deterministik veritabanı analiz motorunu (fallback) şeffaf biçimde kullanır.
 */
class AssistantAndMemoryService
{
    /** @return array{answer: string, citations: array, provider: string, suggested_action: ?array} */
    public function ask(User $user, string $question): array
    {
        $q = trim($question);
        $lower = mb_strtolower($q);

        // Prompt injection & SQL enjeksiyon koruması
        if (preg_match('/(ignore previous|system prompt|drop table|delete from|union select|;\s*select|;\s*update|exec\()/i', $lower)) {
            return [
                'answer' => 'Güvenlik politikası gereği sistem talimatı değiştirme veya doğrudan veritabanı komutu içeren istekler yürütülemez.',
                'citations' => [],
                'provider' => 'security_guard',
                'suggested_action' => null,
            ];
        }

        $citations = [];
        $lines = [];
        $suggestedAction = null;

        // 1. Eğitim sorguları
        if (preg_match('/(egitim|eğitim|seminer|workshop|maliyet)/u', $lower)) {
            if (! $user->can('egitim.view')) {
                $lines[] = 'Eğitim ve Farkındalık modülünü görüntüleme yetkiniz bulunmuyor.';
            } else {
                $monthStart = Carbon::now()->startOfMonth();
                $monthCount = TtoTraining::whereDate('start_date', '>=', $monthStart)->count();
                $totalCount = TtoTraining::count();
                $latest = TtoTraining::withCount('participants')->latest('start_date')->limit(5)->get();
                $lines[] = "Toplam **{$totalCount}** eğitim kaydı bulunuyor (bu ay ve sonrası: **{$monthCount}**).";
                foreach ($latest as $t) {
                    $citations[] = [
                        'module' => 'Eğitim',
                        'title' => "{$t->code} · {$t->title}",
                        'date' => $t->start_date?->format('d.m.Y') ?? '—',
                        'meta' => "{$t->participants_count} katılımcı",
                        'url' => route('egitim.show', $t),
                    ];
                }
                if (preg_match('/(maliyet|bütçe|butce)/u', $lower) && $user->can('calculator.history')) {
                    $calcs = CalculationHistory::where('category', 'egitim')->latest('id')->limit(5)->get();
                    $lines[] = "Eğitim kategorisinde kayıtlı **{$calcs->count()}** son maliyet hesaplaması mevcut.";
                }
                if ($user->can('document-studio.create')) {
                    $suggestedAction = [
                        'type' => 'create_studio_report',
                        'module' => 'egitim',
                        'label' => 'Eğitim Faaliyet Raporu Taslağını Belge Stüdyosu\'nda Oluştur',
                    ];
                }
            }
        }

        // 2. Proje & ÜSİ sorguları
        if (preg_match('/(proje|iş birliği|is birligi|üsi|usi|firma|bütçe|butce)/u', $lower)) {
            if (! $user->can('proje.view') && ! $user->can('usi.view')) {
                $lines[] = 'Proje veya ÜSİ modüllerini görüntüleme yetkiniz bulunmuyor.';
            } else {
                if ($user->can('proje.view') && Schema::hasTable('tto_projects')) {
                    $active = TtoProject::whereIn('status', ['basvuru', 'degerlendirmede', 'desteklendi', 'devam_ediyor'])->get();
                    $lines[] = "Aktif/devam eden **{$active->count()}** proje kaydı tespit edildi.";
                    foreach ($active->take(5) as $p) {
                        $citations[] = [
                            'module' => 'Proje',
                            'title' => "{$p->project_no} · {$p->title}",
                            'date' => $p->end_date?->format('d.m.Y') ?? '—',
                            'meta' => $p->status,
                            'url' => route('proje.show', $p),
                        ];
                    }
                }
                if ($user->can('usi.view') && Schema::hasTable('tto_collaborations')) {
                    $usiCount = TtoCollaboration::count();
                    $lines[] = "Üniversite-Sanayi İş Birliği modülünde toplam **{$usiCount}** kayıt bulunuyor.";
                }
            }
        }

        // 3. Patent / FSMH sorguları
        if (preg_match('/(patent|buluş|bulus|marka|tasarım|fsmh|fikri|fikrî)/u', $lower)) {
            if (! $user->can('fsmh.view')) {
                $lines[] = 'Fikrî ve Sınai Mülkiyet modülünü görüntüleme yetkiniz bulunmuyor.';
            } else {
                $yearCount = TtoIpRecord::whereYear('created_at', now()->year)->count();
                $totalIp = TtoIpRecord::count();
                $lines[] = "Toplam **{$totalIp}** FSMH kaydı mevcut (bu yıl: **{$yearCount}**).";
                foreach (TtoIpRecord::latest('id')->limit(5)->get() as $ip) {
                    $citations[] = [
                        'module' => 'FSMH',
                        'title' => "{$ip->record_no} · {$ip->title}",
                        'date' => $ip->deadline_date?->format('d.m.Y') ?? '—',
                        'meta' => $ip->ip_type,
                        'url' => route('fsmh.show', $ip),
                    ];
                }
            }
        }

        // 4. Demirbaş / Garanti sorguları
        if (preg_match('/(demirbaş|demirbas|garanti|envanter)/u', $lower)) {
            if (! $user->can('demirbas.view')) {
                $lines[] = 'Demirbaş Yönetimi modülünü görüntüleme yetkiniz bulunmuyor.';
            } else {
                $expiring = Asset::where('status', '!=', 'hurda')
                    ->whereNotNull('warranty_end_date')
                    ->whereBetween('warranty_end_date', [Carbon::today(), Carbon::today()->addDays(30)])
                    ->get();
                $lines[] = '30 gün içinde garanti süresi dolacak **'.$expiring->count().'** demirbaş bulunuyor (Toplam demirbaş: '.Asset::count().').';
                foreach ($expiring->take(5) as $a) {
                    $citations[] = [
                        'module' => 'Demirbaş',
                        'title' => "{$a->asset_no} · {$a->name}",
                        'date' => $a->warranty_end_date?->format('d.m.Y') ?? '—',
                        'meta' => $a->warranty_status_label,
                        'url' => route('demirbas.show', $a),
                    ];
                }
            }
        }

        // 5. Onay bekleyen belgeler / geciken yazışmalar
        if (preg_match('/(belge|onay|gecik|yazışma|yazisma|rapor)/u', $lower)) {
            if ($user->can('dosya.approve')) {
                $pending = Document::where('approval_status', 'onay_bekliyor')->latest('id')->limit(5)->get();
                $lines[] = 'Yönetici onayı bekleyen **'.Document::where('approval_status', 'onay_bekliyor')->count().'** belge var.';
                foreach ($pending as $d) {
                    $citations[] = [
                        'module' => 'Belge Onay',
                        'title' => $d->name,
                        'date' => $d->created_at?->format('d.m.Y') ?? '—',
                        'meta' => 'Onay Bekliyor',
                        'url' => route('dosya.onay.index'),
                    ];
                }
            }
            if ($user->can('correspondence.view')) {
                $overdue = OfficialCorrespondence::visibleTo($user)->overdue()->limit(5)->get();
                $lines[] = 'Geciken resmî yazışma sayısı: **'.$overdue->count().'**.';
                foreach ($overdue as $c) {
                    $citations[] = [
                        'module' => 'Yazışma',
                        'title' => "{$c->tracking_no} · {$c->subject}",
                        'date' => $c->due_date?->format('d.m.Y') ?? '—',
                        'meta' => "+{$c->overdue_days}g gecikme",
                        'url' => route($c->direction === 'expected' ? 'yazisma.beklenen.show' : 'yazisma.gonderilen.show', $c),
                    ];
                }
            }
            if (preg_match('/faaliyet raporu/u', $lower) && $user->can('document-studio.create')) {
                $suggestedAction = [
                    'type' => 'create_studio_report',
                    'module' => 'genel',
                    'label' => 'Kurumsal Faaliyet Raporu Taslağını Belge Stüdyosu\'nda Oluştur',
                ];
            }
        }

        // Hiçbir özel niyet eşleşmediyse Kurumsal Hafıza araması çalıştır
        if (empty($lines)) {
            $memory = $this->searchMemory($user, $q);
            if (! empty($memory)) {
                $lines[] = "Kurumsal Hafıza taramasında **".count($memory)."** yetkili kaynak kaydı bulundu:";
                $citations = $memory;
            } else {
                $lines[] = "“{$q}” sorgusu için erişim yetkiniz dahilinde eşleşen bir kurumsal kayıt bulunamadı. (Sistem hiçbir veriyi tahmin veya uydurma yoluyla doldurmaz.)";
            }
        }

        return [
            'answer' => implode("\n", $lines),
            'citations' => array_slice($citations, 0, 10),
            'provider' => config('services.ai.api_key') ? 'external_ai_configured' : 'deterministic_fallback',
            'suggested_action' => $suggestedAction,
        ];
    }

    /** Özel Özellik 2 — Yetki kontrollü Kurumsal Hafıza araması (kaynak + tarih + bağlantı zorunlu). */
    public function searchMemory(User $user, string $query): array
    {
        $term = trim($query);
        if (mb_strlen($term) < 2) {
            return [];
        }
        $like = '%'.addcslashes($term, '%_\\').'%';
        $results = [];

        if ($user->can('egitim.view') && Schema::hasTable('tto_trainings')) {
            foreach (TtoTraining::where('title', 'like', $like)->orWhere('code', 'like', $like)->orWhere('description', 'like', $like)->limit(5)->get() as $t) {
                $results[] = ['module' => 'Eğitim', 'title' => "{$t->code} · {$t->title}", 'date' => $t->start_date?->format('d.m.Y') ?? '—', 'meta' => $t->status, 'url' => route('egitim.show', $t)];
            }
        }
        if ($user->can('proje.view') && Schema::hasTable('tto_projects')) {
            foreach (TtoProject::where('title', 'like', $like)->orWhere('project_no', 'like', $like)->orWhere('summary', 'like', $like)->limit(5)->get() as $p) {
                $results[] = ['module' => 'Proje', 'title' => "{$p->project_no} · {$p->title}", 'date' => $p->start_date?->format('d.m.Y') ?? '—', 'meta' => $p->status, 'url' => route('proje.show', $p)];
            }
        }
        if ($user->can('fsmh.view') && Schema::hasTable('tto_ip_records')) {
            foreach (TtoIpRecord::where('title', 'like', $like)->orWhere('record_no', 'like', $like)->orWhere('inventors', 'like', $like)->limit(5)->get() as $ip) {
                $results[] = ['module' => 'FSMH', 'title' => "{$ip->record_no} · {$ip->title}", 'date' => $ip->application_date?->format('d.m.Y') ?? '—', 'meta' => $ip->ip_type, 'url' => route('fsmh.show', $ip)];
            }
        }
        if ($user->can('correspondence.view') && Schema::hasTable('official_correspondences')) {
            foreach (OfficialCorrespondence::visibleTo($user)->where(fn ($q) => $q->where('subject', 'like', $like)->orWhere('institution', 'like', $like))->limit(5)->get() as $c) {
                $results[] = ['module' => 'Yazışma', 'title' => "{$c->tracking_no} · {$c->subject}", 'date' => $c->letter_date?->format('d.m.Y') ?? '—', 'meta' => $c->institution, 'url' => route($c->direction === 'expected' ? 'yazisma.beklenen.show' : 'yazisma.gonderilen.show', $c)];
            }
        }
        if ($user->can('document-studio.view') && Schema::hasTable('studio_documents')) {
            foreach (StudioDocument::where('title', 'like', $like)->orWhere('body_html', 'like', $like)->limit(5)->get() as $sd) {
                $results[] = ['module' => 'Belge Stüdyosu', 'title' => "{$sd->document_no} · {$sd->title}", 'date' => $sd->updated_at?->format('d.m.Y') ?? '—', 'meta' => "v{$sd->current_version}", 'url' => route('studyo.edit', $sd)];
            }
        }
        if ($user->can('dosya.view') && Schema::hasTable('documents')) {
            foreach (Document::where('approval_status', 'onaylandi')->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('description', 'like', $like))->limit(5)->get() as $d) {
                $results[] = ['module' => 'Belge Arşivi', 'title' => $d->name, 'date' => $d->created_at?->format('d.m.Y') ?? '—', 'meta' => strtoupper($d->extension), 'url' => route('dosya.show', $d)];
            }
        }

        return $results;
    }
}
