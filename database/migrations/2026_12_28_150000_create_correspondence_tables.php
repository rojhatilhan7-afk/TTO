<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Yapılandırılabilir Evrak Numaralandırma ve Hatırlatma Ayarları
        Schema::create('correspondence_settings', function (Blueprint $table) {
            $table->id();
            $table->string('incoming_prefix', 30)->default('GEL');
            $table->string('outgoing_prefix', 30)->default('GID');
            $table->string('expected_prefix', 30)->default('BKL');
            $table->string('official_outgoing_prefix', 30)->default('YAZ');
            $table->boolean('include_year')->default(true);
            $table->unsignedTinyInteger('sequence_padding')->default(5);
            $table->unsignedInteger('last_incoming_seq')->default(0);
            $table->unsignedInteger('last_outgoing_seq')->default(0);
            $table->unsignedInteger('last_expected_seq')->default(0);
            $table->unsignedInteger('last_official_outgoing_seq')->default(0);
            $table->unsignedSmallInteger('reminder_days_before')->default(3);
            $table->unsignedSmallInteger('reminder_interval_hours')->default(24);
            $table->unsignedSmallInteger('stale_days')->default(7);
            $table->string('e_signature_provider', 80)->nullable();
            $table->string('kep_provider', 80)->nullable();
            $table->string('uets_provider', 80)->nullable();
            $table->text('numbering_note')->nullable();
            $table->timestamps();
        });

        // 2. Kurumsal E-Posta Hesapları (sağlayıcıdan bağımsız, şifreli kimlik bilgileri)
        Schema::create('email_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 190)->unique();
            $table->string('provider', 40)->default('imap_smtp'); // imap_smtp, gmail_oauth, microsoft_graph, custom
            $table->string('imap_host', 190)->nullable();
            $table->unsignedSmallInteger('imap_port')->nullable();
            $table->string('imap_encryption', 10)->nullable(); // ssl, tls, none
            $table->string('smtp_host', 190)->nullable();
            $table->unsignedSmallInteger('smtp_port')->nullable();
            $table->string('smtp_encryption', 10)->nullable(); // tls, ssl, none
            $table->string('username', 190)->nullable();
            $table->text('encrypted_password')->nullable();
            $table->text('encrypted_oauth_tokens')->nullable();
            $table->string('oauth_status', 30)->default('disconnected'); // disconnected, connected, expired, error
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sync_interval_minutes')->default(15);
            $table->timestamp('last_synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 3. E-Posta Senkronizasyon Logları
        Schema::create('email_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('email_account_id')->constrained('email_accounts')->cascadeOnDelete();
            $table->string('status', 20)->default('running'); // running, success, failed
            $table->unsignedInteger('fetched_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('finished_at')->nullable();
        });

        // 4. Beklenen ve Gönderilen Resmî Yazılar
        Schema::create('official_correspondences', function (Blueprint $table) {
            $table->id();
            $table->string('direction', 20)->index(); // expected, outgoing
            $table->string('tracking_no', 60)->unique();
            $table->string('institution', 190)->index();
            $table->string('institution_unit', 160)->nullable();
            $table->string('contact_person', 140)->nullable();
            $table->string('subject', 255);
            $table->text('description')->nullable();
            $table->string('expected_document_type', 120)->nullable();
            $table->date('letter_date')->nullable()->index();
            $table->date('due_date')->nullable()->index();
            $table->date('response_date')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->string('priority', 20)->default('normal')->index(); // dusuk, normal, yuksek, acil
            $table->string('status', 30)->default('hazirlik')->index();
            $table->boolean('is_private')->default(false)->index();
            $table->boolean('expects_reply')->default(false);
            $table->foreignId('responsible_personnel_id')->nullable()->constrained('personnel')->nullOnDelete();
            $table->foreignId('prepared_by_id')->nullable()->constrained('personnel')->nullOnDelete();
            $table->foreignId('approved_by_id')->nullable()->constrained('personnel')->nullOnDelete();
            // İmza & Tebligat ayrımı (hazırlık noktaları)
            $table->string('signature_status', 30)->default('yok'); // yok, imza_bekliyor, islak_imzali, e_imza_hazirlik
            $table->string('delivery_method', 30)->nullable(); // eposta, elden, kargo, posta, kep_hazirlik, uets_hazirlik
            $table->string('delivery_proof_type', 40)->nullable(); // eposta_gonderim, eposta_teslim, fiziksel_teslim, kep_kaniti, e_imza_dogrulama, resmi_tebligat
            $table->timestamp('delivery_proof_date')->nullable();
            $table->string('delivery_proof_status', 30)->default('belirsiz'); // belirsiz, dogrulanmadi, dogrulandi
            $table->text('delivery_proof_note')->nullable();
            $table->text('result_note')->nullable();
            $table->string('project_ref', 140)->nullable();
            $table->string('event_ref', 140)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 5. Kurumsal E-Postalar (Gelen & Gönderilen)
        Schema::create('emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('email_account_id')->nullable()->constrained('email_accounts')->nullOnDelete();
            $table->string('direction', 20)->index(); // incoming, outgoing
            $table->string('message_id', 190)->nullable()->index();
            $table->string('provider_uid', 120)->nullable();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->string('from_address', 190)->index();
            $table->string('from_name', 160)->nullable();
            $table->json('to_addresses');
            $table->json('cc_addresses')->nullable();
            $table->json('bcc_addresses')->nullable();
            $table->string('subject', 255);
            $table->longText('body_text')->nullable();
            $table->longText('body_html')->nullable();
            $table->timestamp('sent_at')->nullable()->index();
            $table->timestamp('received_at')->nullable()->index();
            $table->boolean('is_read')->default(false)->index();
            $table->boolean('is_private')->default(false)->index();
            $table->string('status', 30)->default('okunmadi')->index();
            // Teknik ayrım: gönderildi / teslim_edildi / basarisiz / teslim_bilgisi_alinamadi / bekliyor
            $table->string('delivery_status', 35)->default('bekliyor')->index();
            $table->unsignedTinyInteger('send_attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->foreignId('assigned_personnel_id')->nullable()->constrained('personnel')->nullOnDelete();
            $table->foreignId('official_correspondence_id')->nullable()->constrained('official_correspondences')->nullOnDelete();
            $table->string('project_ref', 140)->nullable();
            $table->string('event_ref', 140)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['email_account_id', 'message_id'], 'emails_account_message_unique');
        });

        // 6. E-Posta Ekleri -> mevcut documents tablosuna referans (mükerrer kopya yok)
        Schema::create('email_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('email_id')->constrained('emails')->cascadeOnDelete();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['email_id', 'document_id']);
        });

        // 7. Gelen ve Giden Evrak Kayıt Defteri
        Schema::create('document_registers', function (Blueprint $table) {
            $table->id();
            $table->string('direction', 20)->index(); // incoming, outgoing
            $table->string('register_no', 60)->unique();
            $table->date('document_date')->index();
            $table->timestamp('received_or_sent_at')->nullable();
            $table->string('institution', 190)->index();
            $table->string('sender_or_recipient', 160)->nullable();
            $table->string('subject', 255);
            $table->string('document_type', 100)->nullable();
            $table->string('unit', 120)->nullable();
            $table->string('delivery_method', 30)->nullable();
            $table->string('delivery_proof_type', 40)->nullable();
            $table->string('delivery_proof_status', 30)->default('belirsiz');
            $table->text('delivery_proof_note')->nullable();
            $table->string('status', 30)->default('kaydedildi')->index(); // kaydedildi, islemde, tamamlandi, arsivlendi
            $table->boolean('is_private')->default(false)->index();
            $table->foreignId('related_personnel_id')->nullable()->constrained('personnel')->nullOnDelete();
            $table->foreignId('prepared_by_id')->nullable()->constrained('personnel')->nullOnDelete();
            $table->foreignId('approved_by_id')->nullable()->constrained('personnel')->nullOnDelete();
            $table->foreignId('official_correspondence_id')->nullable()->constrained('official_correspondences')->nullOnDelete();
            $table->text('result_note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 8. Davet Mektupları ve Katılımcı Takibi (RSVP)
        Schema::create('invitation_letters', function (Blueprint $table) {
            $table->id();
            $table->string('title', 190);
            $table->string('event_name', 190);
            $table->date('event_date')->nullable()->index();
            $table->date('invitation_date')->nullable();
            $table->string('subject', 255);
            $table->longText('body');
            $table->string('status', 30)->default('taslak')->index(); // taslak, hazirlaniyor, gonderildi, tamamlandi, iptal
            $table->foreignId('email_account_id')->nullable()->constrained('email_accounts')->nullOnDelete();
            $table->string('event_ref', 140)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('invitation_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_letter_id')->constrained('invitation_letters')->cascadeOnDelete();
            $table->string('full_name', 160);
            $table->string('institution', 190)->nullable();
            $table->string('email', 190)->index();
            $table->string('status', 30)->default('taslak')->index();
            $table->string('rsvp_token', 80)->unique();
            $table->timestamp('rsvp_responded_at')->nullable();
            $table->text('rsvp_note')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->foreignId('email_id')->nullable()->constrained('emails')->nullOnDelete();
            $table->foreignId('pdf_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->timestamps();
        });

        // 9. Durum Geçiş Geçmişi (Polimorfik)
        Schema::create('correspondence_status_histories', function (Blueprint $table) {
            $table->id();
            $table->string('trackable_type', 60);
            $table->unsignedBigInteger('trackable_id');
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->text('note')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['trackable_type', 'trackable_id'], 'corr_status_hist_morph_idx');
        });

        // 10. Bildirim Tekilleştirme & Hatırlatma Tablosu
        Schema::create('correspondence_reminders', function (Blueprint $table) {
            $table->id();
            $table->string('dedup_key', 160)->unique();
            $table->string('trackable_type', 60);
            $table->unsignedBigInteger('trackable_id');
            $table->string('reminder_type', 40); // approaching, overdue, invitation_no_reply, failed_email, unassigned_email, stale
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('sent_at')->useCurrent();
            $table->timestamp('next_remind_at')->nullable();

            $table->index(['trackable_type', 'trackable_id'], 'corr_reminders_morph_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('correspondence_reminders');
        Schema::dropIfExists('correspondence_status_histories');
        Schema::dropIfExists('invitation_recipients');
        Schema::dropIfExists('invitation_letters');
        Schema::dropIfExists('document_registers');
        Schema::dropIfExists('email_attachments');
        Schema::dropIfExists('emails');
        Schema::dropIfExists('official_correspondences');
        Schema::dropIfExists('email_sync_logs');
        Schema::dropIfExists('email_accounts');
        Schema::dropIfExists('correspondence_settings');
    }
};
