<?php

namespace App\Services\Enterprise;

use App\Models\Asset;
use App\Models\BackupRecord;
use App\Models\Budget;
use App\Models\Document;
use App\Models\ExecutiveAlert;
use App\Models\FinancialTransaction;
use App\Models\OfficialCorrespondence;
use App\Models\ProjectTask;
use App\Models\TtoIpRecord;
use App\Models\TtoProject;
use App\Models\TtoTraining;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Özel Özellik 3 — Yönetici Karar Merkezi Erken Uyarı ve Risk Motoru.
 */
class DecisionCenterService
{
    /** Canlı veritabanından gerçek erken uyarıları tarar ve executive_alerts tablosuna yazar. */
    public function scanAndSync(): int
    {
        if (! Schema::hasTable('executive_alerts')) {
            return 0;
        }
        $today = Carbon::today();
        $created = 0;

        // 1. Garanti bitişi yaklaşan veya dolmuş demirbaşlar
        if (Schema::hasTable('assets')) {
            $assets = Asset::where('status', '!=', 'hurda')
                ->whereNotNull('warranty_end_date')
                ->whereDate('warranty_end_date', '<=', $today->copy()->addDays(15))
                ->limit(15)->get();
            foreach ($assets as $a) {
                $expired = $a->warranty_end_date->isPast();
                $created += $this->upsertAlert("garanti:asset:{$a->id}", [
                    'category' => 'garanti',
                    'priority' => $expired ? 'kritik' : 'yuksek',
                    'source_type' => 'demirbas',
                    'source_id' => $a->id,
                    'title' => ($expired ? 'Garanti Süresi Doldu: ' : 'Garanti Bitiyor: ').$a->name,
                    'description' => "{$a->asset_no} demirbaşının garanti bitiş tarihi: {$a->warranty_end_date->format('d.m.Y')}.",
                    'recommended_action' => 'Servis/bakım sözleşmesi veya garanti uzatma değerlendirilmeli.',
                    'url' => route('demirbas.show', $a),
                ]);
            }
        }

        // 2. Geciken resmî yazışmalar
        if (Schema::hasTable('official_correspondences')) {
            foreach (OfficialCorrespondence::whereNotIn('status', ['sonuclandirildi', 'iptal_edildi'])->whereNotNull('due_date')->whereDate('due_date', '<', $today)->limit(15)->get() as $c) {
                $created += $this->upsertAlert("yazisma:overdue:{$c->id}", [
                    'category' => 'yazisma',
                    'priority' => 'kritik',
                    'source_type' => 'yazisma',
                    'source_id' => $c->id,
                    'title' => "Geciken Yazışma: {$c->tracking_no}",
                    'description' => "{$c->subject} ({$c->institution}) — Son tarih {$c->due_date->format('d.m.Y')} geçti.",
                    'recommended_action' => 'Sorumlu personel ile iletişime geçilerek acil cevap hazırlanmalı.',
                    'url' => route($c->direction === 'expected' ? 'yazisma.beklenen.show' : 'yazisma.gonderilen.show', $c),
                ]);
            }
        }

        // 3. Yaklaşan / geciken proje teslimleri ve görevler
        if (Schema::hasTable('tto_projects')) {
            foreach (TtoProject::whereNotIn('status', ['tamamlandi', 'reddedildi', 'iptal'])->whereNotNull('end_date')->whereDate('end_date', '<=', $today->copy()->addDays(14))->limit(15)->get() as $p) {
                $created += $this->upsertAlert("proje:deadline:{$p->id}", [
                    'category' => 'proje',
                    'priority' => $p->end_date->isPast() ? 'kritik' : 'yuksek',
                    'source_type' => 'proje',
                    'source_id' => $p->id,
                    'title' => "Proje Teslim Riski: {$p->project_no}",
                    'description' => "{$p->title} — Bitiş tarihi: {$p->end_date->format('d.m.Y')}.",
                    'recommended_action' => 'Proje görev ilerlemeleri ve teslimat belgeleri kontrol edilmeli.',
                    'url' => route('proje.show', $p),
                ]);
            }
        }

        // 4. Bütçe aşımı riski (> %85 kullanım)
        if (Schema::hasTable('budgets') && Schema::hasTable('financial_transactions')) {
            foreach (Budget::where('planned_amount', '>', 0)->get() as $b) {
                $limit = (float) ($b->revised_amount ?: $b->planned_amount);
                $spent = (float) FinancialTransaction::where('budget_id', $b->id)
                    ->where('type', 'gider')
                    ->whereIn('status', ['onaylandi', 'onay_bekliyor'])
                    ->sum('total_amount');
                $ratio = $limit > 0 ? round(($spent / $limit) * 100, 1) : 0;
                if ($ratio >= 85) {
                    $created += $this->upsertAlert("finans:overrun:{$b->id}", [
                        'category' => 'butce',
                        'priority' => $ratio >= 100 ? 'kritik' : 'yuksek',
                        'source_type' => 'butce',
                        'source_id' => $b->id,
                        'title' => "Bütçe Aşımı Riski (%{$ratio}): {$b->code}",
                        'description' => "{$b->title} bütçesinde ".number_format($spent, 2, ',', '.').' ₺ / '.number_format($limit, 2, ',', '.').' ₺ harcama oluştu.',
                        'recommended_action' => 'Harcama onayı durdurulmalı veya bütçe revizyonu değerlendirilmeli.',
                        'url' => route('finans.index'),
                    ]);
                }
            }
        }

        // 5. Onay bekleyen belgeler
        if (Schema::hasTable('documents')) {
            $pendingCount = Document::where('approval_status', 'onay_bekliyor')->count();
            if ($pendingCount > 0) {
                $created += $this->upsertAlert('belge:pending_summary', [
                    'category' => 'belge',
                    'priority' => 'orta',
                    'source_type' => 'dosya',
                    'source_id' => 0,
                    'title' => "{$pendingCount} Belge Yönetici Onayı Bekliyor",
                    'description' => 'Dosya Onay Merkezi\'nde onay bekleyen kurumsal belgeler bulunuyor.',
                    'recommended_action' => 'Dosya Onay Merkezi açılarak 4-göz ilkesiyle onay/ret işlemleri tamamlanmalı.',
                    'url' => route('dosya.onay.index'),
                ]);
            }
        }

        // 6. Başarısız yedekleme uyarısı
        if (Schema::hasTable('backup_records')) {
            $failedBackup = BackupRecord::where('status', 'basarisiz')->latest('id')->first();
            if ($failedBackup) {
                $created += $this->upsertAlert("yedek:failed:{$failedBackup->id}", [
                    'category' => 'guvenlik',
                    'priority' => 'kritik',
                    'source_type' => 'yedekleme',
                    'source_id' => $failedBackup->id,
                    'title' => "Başarısız Yedekleme: {$failedBackup->backup_code}",
                    'description' => $failedBackup->notes ?: 'Veritabanı/dosya yedekleme işlemi başarısız oldu.',
                    'recommended_action' => 'Yedekleme ve Felaket Kurtarma ekranından manuel yedek alınıp bütünlük doğrulanmalı.',
                    'url' => route('yedekleme.index'),
                ]);
            }
        }

        return $created;
    }

    /** @return array<string, mixed> */
    public function summaryMetrics(): array
    {
        $today = Carbon::today();
        $planned = Schema::hasTable('budgets') ? (float) Budget::sum('planned_amount') : 0.0;
        $spent = Schema::hasTable('financial_transactions')
            ? (float) FinancialTransaction::where('type', 'gider')->where('status', 'onaylandi')->sum('total_amount')
            : 0.0;

        return [
            'active_projects' => Schema::hasTable('tto_projects') ? TtoProject::whereNotIn('status', ['tamamlandi', 'reddedildi', 'iptal'])->count() : 0,
            'active_trainings' => Schema::hasTable('tto_trainings') ? TtoTraining::whereNotIn('status', ['tamamlandi', 'iptal'])->count() : 0,
            'pending_approvals' => Schema::hasTable('documents') ? Document::where('approval_status', 'onay_bekliyor')->count() : 0,
            'overdue_tasks' => Schema::hasTable('project_tasks') ? ProjectTask::where('status', '!=', 'tamamlandi')->whereDate('end_date', '<', $today)->count() : 0,
            'budget_ratio' => $planned > 0 ? round(($spent / $planned) * 100, 1) : 0.0,
            'expiring_warranties' => Schema::hasTable('assets') ? Asset::where('status', '!=', 'hurda')->whereNotNull('warranty_end_date')->whereDate('warranty_end_date', '<=', $today->copy()->addDays(30))->count() : 0,
            'upcoming_fsmh' => Schema::hasTable('tto_ip_records') ? TtoIpRecord::whereNotIn('status', ['tescil_edildi', 'reddedildi', 'iptal'])->whereNotNull('deadline_date')->whereDate('deadline_date', '<=', $today->copy()->addDays(30))->count() : 0,
            'open_alerts' => Schema::hasTable('executive_alerts') ? ExecutiveAlert::where('status', 'acik')->count() : 0,
        ];
    }

    private function upsertAlert(string $key, array $attrs): int
    {
        $existing = ExecutiveAlert::where('alert_key', $key)->first();
        if ($existing) {
            if ($existing->status === 'acik') {
                $existing->update($attrs);
            }

            return 0;
        }
        ExecutiveAlert::create(array_merge(['alert_key' => $key, 'status' => 'acik'], $attrs));

        return 1;
    }
}
