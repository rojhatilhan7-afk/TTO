<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Aşama 2.6 — Akıllı Yönetici Asistanı
        if (! Schema::hasTable('ai_conversations')) {
            Schema::create('ai_conversations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('title', 200);
                $table->string('provider', 50)->default('deterministic_fallback');
                $table->string('model', 80)->nullable();
                $table->unsignedInteger('prompt_tokens')->default(0);
                $table->unsignedInteger('completion_tokens')->default(0);
                $table->json('messages_json')->nullable();
                $table->json('pending_action_json')->nullable();
                $table->string('action_status', 30)->nullable(); // onay_bekliyor, uygulandi, iptal
                $table->timestamps();
                $table->index(['user_id', 'updated_at']);
            });
        }

        // Özel Özellik 1 — Akıllı Veri İlişkilendirme Motoru
        if (! Schema::hasTable('entity_links')) {
            Schema::create('entity_links', function (Blueprint $table) {
                $table->id();
                $table->string('source_type', 50);
                $table->unsignedBigInteger('source_id');
                $table->string('target_type', 50);
                $table->unsignedBigInteger('target_id');
                $table->string('relation_type', 60)->default('iliskili');
                $table->unsignedTinyInteger('confidence')->default(100);
                $table->string('status', 20)->default('onayli'); // onayli, oneri
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['source_type', 'source_id']);
                $table->index(['target_type', 'target_id']);
            });
        }

        // Özel Özellik 3 — Yönetici Karar Merkezi Uyarıları
        if (! Schema::hasTable('executive_alerts')) {
            Schema::create('executive_alerts', function (Blueprint $table) {
                $table->id();
                $table->string('alert_key', 190)->unique();
                $table->string('category', 50)->index();
                $table->string('priority', 20)->default('yuksek'); // dusuk, orta, yuksek, kritik
                $table->string('source_type', 50)->nullable();
                $table->unsignedBigInteger('source_id')->nullable();
                $table->string('title', 200);
                $table->text('description');
                $table->text('recommended_action')->nullable();
                $table->string('url', 255)->nullable();
                $table->foreignId('responsible_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status', 25)->default('acik'); // acik, inceleniyor, cozuldu, kapatildi
                $table->text('closed_reason')->nullable();
                $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('closed_at')->nullable();
                $table->timestamps();
            });
        }

        // Aşama 2.7 — Gelişmiş İş Akışı ve Onay Otomasyonu
        if (! Schema::hasTable('workflow_definitions')) {
            Schema::create('workflow_definitions', function (Blueprint $table) {
                $table->id();
                $table->string('code', 60)->unique();
                $table->string('name', 180);
                $table->string('module', 50)->index();
                $table->unsignedInteger('version')->default(1);
                $table->json('steps_json'); // [{order, title, role_slug, due_days, condition}]
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('workflow_instances')) {
            Schema::create('workflow_instances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('workflow_definition_id')->constrained('workflow_definitions')->cascadeOnDelete();
                $table->unsignedInteger('definition_version')->default(1);
                $table->string('subject_type', 50);
                $table->unsignedBigInteger('subject_id');
                $table->string('subject_label', 200)->nullable();
                $table->unsignedInteger('current_step')->default(1);
                $table->string('status', 30)->default('devam_ediyor'); // devam_ediyor, onaylandi, reddedildi, iptal
                $table->json('step_logs_json')->nullable();
                $table->foreignId('started_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
                $table->index(['subject_type', 'subject_id']);
            });
        }

        // Aşama 2.8 — Kurumsal Takvim ve Rezervasyon
        if (! Schema::hasTable('calendar_events')) {
            Schema::create('calendar_events', function (Blueprint $table) {
                $table->id();
                $table->string('title', 200);
                $table->string('module', 50)->default('genel')->index();
                $table->string('source_type', 50)->nullable();
                $table->unsignedBigInteger('source_id')->nullable();
                $table->dateTime('start_at');
                $table->dateTime('end_at')->nullable();
                $table->boolean('all_day')->default(false);
                $table->string('location', 180)->nullable();
                $table->string('color', 20)->default('#2563EB');
                $table->text('description')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['start_at', 'end_at']);
            });
        }

        if (! Schema::hasTable('resource_reservations')) {
            Schema::create('resource_reservations', function (Blueprint $table) {
                $table->id();
                $table->string('resource_type', 30); // salon, arac, ekipman
                $table->string('resource_name', 160);
                $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
                $table->dateTime('start_at');
                $table->dateTime('end_at');
                $table->string('purpose', 255);
                $table->string('related_type', 50)->nullable();
                $table->unsignedBigInteger('related_id')->nullable();
                $table->string('status', 30)->default('onay_bekliyor'); // onay_bekliyor, onaylandi, reddedildi, iptal, teslim_edildi, iade_edildi
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->index(['resource_type', 'resource_name', 'start_at', 'end_at'], 'res_conflict_idx');
            });
        }

        // Aşama 2.9 — Gelişmiş Proje Yönetimi (Görevler, Gantt, Riskler)
        if (! Schema::hasTable('project_tasks')) {
            Schema::create('project_tasks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained('tto_projects')->cascadeOnDelete();
                $table->foreignId('work_package_id')->nullable()->constrained('tto_project_work_packages')->nullOnDelete();
                $table->foreignId('depends_on_task_id')->nullable()->constrained('project_tasks')->nullOnDelete();
                $table->string('title', 200);
                $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->date('actual_end_date')->nullable();
                $table->unsignedTinyInteger('progress_percent')->default(0);
                $table->string('priority', 20)->default('normal');
                $table->string('status', 30)->default('yapilacak'); // yapilacak, devam_ediyor, tamamlandi, gecikti
                $table->string('deliverable', 200)->nullable();
                $table->timestamps();
                $table->index(['project_id', 'status']);
            });
        }

        if (! Schema::hasTable('project_risks')) {
            Schema::create('project_risks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained('tto_projects')->cascadeOnDelete();
                $table->string('title', 200);
                $table->string('category', 50)->default('operasyonel'); // butce, takvim, belge, teknik, operasyonel
                $table->unsignedTinyInteger('probability')->default(3); // 1-5
                $table->unsignedTinyInteger('impact')->default(3); // 1-5
                $table->string('risk_level', 20)->default('orta'); // dusuk, orta, yuksek, kritik
                $table->text('mitigation_plan')->nullable();
                $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
                $table->date('due_date')->nullable();
                $table->string('status', 25)->default('acik'); // acik, azaltildi, kapali
                $table->boolean('is_auto_detected')->default(false);
                $table->timestamps();
            });
        }

        // Aşama 3.0 — Finans ve Bütçe Yönetimi
        if (! Schema::hasTable('budgets')) {
            Schema::create('budgets', function (Blueprint $table) {
                $table->id();
                $table->string('code', 60)->unique();
                $table->string('title', 200);
                $table->unsignedSmallInteger('fiscal_year');
                $table->string('scope_type', 30)->default('kurumsal'); // kurumsal, birim, modul, proje, egitim
                $table->unsignedBigInteger('scope_id')->nullable();
                $table->string('department', 120)->nullable();
                $table->decimal('planned_amount', 14, 2)->default(0);
                $table->decimal('revised_amount', 14, 2)->nullable();
                $table->string('status', 25)->default('taslak'); // taslak, onaylandi, kilitli
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['fiscal_year', 'scope_type']);
            });
        }

        if (! Schema::hasTable('financial_transactions')) {
            Schema::create('financial_transactions', function (Blueprint $table) {
                $table->id();
                $table->string('tx_no', 60)->unique();
                $table->foreignId('budget_id')->nullable()->constrained('budgets')->nullOnDelete();
                $table->string('type', 20)->default('gider'); // gelir, gider
                $table->string('category', 80);
                $table->decimal('amount', 14, 2);
                $table->decimal('vat_rate', 5, 2)->default(0);
                $table->decimal('vat_amount', 14, 2)->default(0);
                $table->decimal('total_amount', 14, 2);
                $table->date('tx_date');
                $table->string('payment_status', 25)->default('bekliyor'); // bekliyor, odendi, iptal
                $table->date('payment_date')->nullable();
                $table->string('supplier', 160)->nullable();
                $table->string('accounting_code', 60)->nullable();
                $table->string('related_type', 50)->nullable();
                $table->unsignedBigInteger('related_id')->nullable();
                $table->foreignId('calculation_history_id')->nullable()->constrained('calculation_histories')->nullOnDelete();
                $table->string('status', 25)->default('onay_bekliyor'); // taslak, onay_bekliyor, onaylandi, ters_kayit
                $table->unsignedBigInteger('reversed_of_id')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->text('description')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['type', 'tx_date']);
            });
        }

        // Aşama 3.1 — İnsan Kaynakları (İzin ve Görevlendirme)
        if (! Schema::hasTable('personnel_leaves')) {
            Schema::create('personnel_leaves', function (Blueprint $table) {
                $table->id();
                $table->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
                $table->string('leave_type', 30); // yillik, mazeret, hastalik, gorevlendirme
                $table->date('start_date');
                $table->date('end_date');
                $table->unsignedSmallInteger('days')->default(1);
                $table->text('reason')->nullable();
                $table->string('status', 25)->default('onay_bekliyor'); // onay_bekliyor, onaylandi, reddedildi, iptal
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->text('rejection_reason')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['personnel_id', 'start_date']);
            });
        }

        // Aşama 3.2 — Kurumsal Belge OCR İşlemleri
        if (! Schema::hasTable('document_ocr_jobs')) {
            Schema::create('document_ocr_jobs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
                $table->string('status', 25)->default('bekliyor'); // bekliyor, isleniyor, onay_bekliyor, onaylandi, basarisiz
                $table->longText('extracted_text')->nullable();
                $table->json('detected_fields_json')->nullable();
                $table->unsignedTinyInteger('confidence_score')->default(0);
                $table->string('engine', 50)->default('text_extract');
                $table->text('error_message')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
            });
        }

        // Aşama 3.4 — E-İmza ve Resmî Entegrasyon Hazırlığı
        if (! Schema::hasTable('esign_requests')) {
            Schema::create('esign_requests', function (Blueprint $table) {
                $table->id();
                $table->string('request_no', 60)->unique();
                $table->foreignId('document_id')->nullable()->constrained('documents')->nullOnDelete();
                $table->foreignId('studio_document_id')->nullable()->constrained('studio_documents')->nullOnDelete();
                $table->string('provider', 40)->default('saglayici_bekliyor'); // saglayici_bekliyor, kep, uets, eimza
                $table->string('document_hash', 64)->nullable();
                $table->json('signers_json')->nullable();
                $table->string('status', 30)->default('saglayici_bekliyor'); // taslak, saglayici_bekliyor, imza_bekliyor, imzalandi, iptal, hata
                $table->text('verification_note')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // Aşama 3.5 — Yedekleme ve Felaket Kurtarma
        if (! Schema::hasTable('backup_records')) {
            Schema::create('backup_records', function (Blueprint $table) {
                $table->id();
                $table->string('backup_code', 60)->unique();
                $table->string('type', 25)->default('veritabani'); // veritabani, dosya, tam
                $table->string('file_path', 255)->nullable();
                $table->unsignedBigInteger('file_size')->default(0);
                $table->string('sha256_hash', 64)->nullable();
                $table->string('status', 25)->default('basarili'); // basarili, basarisiz, dogrulandi
                $table->timestamp('verified_at')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_records');
        Schema::dropIfExists('esign_requests');
        Schema::dropIfExists('document_ocr_jobs');
        Schema::dropIfExists('personnel_leaves');
        Schema::dropIfExists('financial_transactions');
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('project_risks');
        Schema::dropIfExists('project_tasks');
        Schema::dropIfExists('resource_reservations');
        Schema::dropIfExists('calendar_events');
        Schema::dropIfExists('workflow_instances');
        Schema::dropIfExists('workflow_definitions');
        Schema::dropIfExists('executive_alerts');
        Schema::dropIfExists('entity_links');
        Schema::dropIfExists('ai_conversations');
    }
};
