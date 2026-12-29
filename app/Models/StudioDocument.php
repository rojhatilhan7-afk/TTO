<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudioDocument extends Model
{
    use Auditable;

    public static string $auditModule = 'studyo';

    protected $fillable = [
        'document_no', 'title', 'doc_type', 'template_id', 'source_module', 'source_record_id',
        'body_html', 'header_text', 'footer_text', 'page_settings_json',
        'status', 'current_version', 'rejection_reason', 'archived_document_id',
        'created_by', 'updated_by', 'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'page_settings_json' => 'array',
            'current_version' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    public static function docTypes(): array
    {
        return [
            'resmi_yazi' => 'Resmî Yazı',
            'kurumsal_yazisma' => 'Kurumsal Yazışma',
            'dilekce' => 'Dilekçe',
            'rapor' => 'Rapor',
            'toplanti_tutanagi' => 'Toplantı Tutanağı',
            'faaliyet_raporu' => 'Faaliyet Raporu',
            'proje_raporu' => 'Proje Raporu',
            'egitim_belgesi' => 'Eğitim Belgesi',
            'katilim_belgesi' => 'Katılım Belgesi',
            'sertifika' => 'Sertifika',
            'basvuru_belgesi' => 'Başvuru Belgesi',
            'sozlesme' => 'Sözleşme',
            'protokol' => 'Protokol',
            'gorevlendirme' => 'Görevlendirme Yazısı',
            'izin_belgesi' => 'İzin Belgesi',
            'form' => 'Form',
            'tablo' => 'Tablo',
            'sunum' => 'Sunum',
            'serbest' => 'Serbest Tasarım',
        ];
    }

    public static function statuses(): array
    {
        return [
            'taslak' => 'Taslak',
            'incelemede' => 'İncelemede',
            'onay_bekliyor' => 'Onay Bekliyor',
            'onaylandi' => 'Onaylandı',
            'reddedildi' => 'Reddedildi',
            'arsivlendi' => 'Arşivlendi',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statuses()[$this->status] ?? $this->status;
    }

    public function getDocTypeLabelAttribute(): string
    {
        return self::docTypes()[$this->doc_type] ?? $this->doc_type;
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(StudioTemplate::class, 'template_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(StudioDocumentVersion::class)->orderByDesc('version');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function archivedDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'archived_document_id');
    }
}
