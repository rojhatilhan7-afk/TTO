<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ortak Firma / Kurum Kayıtları (ÜSİ, Girişimcilik, Destek, FSMH arasında mükerrersiz paylaşım)
        Schema::create('tto_organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 190)->index();
            $table->string('tax_no', 30)->nullable()->unique();
            $table->string('sector', 120)->nullable()->index();
            $table->string('city', 80)->nullable();
            $table->string('contact_person', 140)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('website', 190)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 1. Eğitim ve Farkındalık
        Schema::create('tto_trainings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('title', 200);
            $table->string('type', 40)->default('egitim_programi')->index(); // egitim_programi, seminer, konferans, workshop
            $table->text('description')->nullable();
            $table->string('trainer_name', 160)->nullable();
            $table->string('trainer_institution', 160)->nullable();
            $table->foreignId('trainer_personnel_id')->nullable()->constrained('personnel')->nullOnDelete();
            $table->string('location', 180)->nullable();
            $table->date('start_date')->index();
            $table->date('end_date')->nullable();
            $table->decimal('duration_hours', 6, 1)->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->string('status', 30)->default('planlandi')->index(); // planlandi, kayit_acik, devam_ediyor, tamamlandi, iptal
            $table->foreignId('responsible_personnel_id')->nullable()->constrained('personnel')->nullOnDelete();
            $table->text('result_summary')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('tto_training_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_id')->constrained('tto_trainings')->cascadeOnDelete();
            $table->string('full_name', 160);
            $table->string('email', 190)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('institution', 160)->nullable();
            $table->string('role_type', 40)->default('akademisyen'); // akademisyen, ogrenci, firma, personel
            $table->string('attendance_status', 30)->default('kayitli')->index(); // kayitli, katildi, katilmadi
            $table->string('certificate_no', 60)->nullable()->unique();
            $table->date('certificate_issued_at')->nullable();
            $table->timestamps();
        });

        // 2. Destek Hizmetleri
        Schema::create('tto_support_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_no', 50)->unique();
            $table->string('title', 200);
            $table->string('requester_type', 40)->default('akademisyen'); // akademisyen, firma, girisimci
            $table->string('requester_name', 160);
            $table->string('requester_email', 190)->nullable();
            $table->foreignId('organization_id')->nullable()->constrained('tto_organizations')->nullOnDelete();
            $table->string('category', 50)->default('proje_hazirlama')->index(); // proje_hazirlama, fon_hibe, akademik_danismanlik, teknik_destek
            $table->string('priority', 20)->default('normal')->index(); // dusuk, normal, yuksek, acil
            $table->string('status', 30)->default('basvuru_alindi')->index(); // basvuru_alindi, inceleniyor, atandi, islemde, degerlendirildi, tamamlandi, reddedildi
            $table->foreignId('responsible_personnel_id')->nullable()->constrained('personnel')->nullOnDelete();
            $table->text('description')->nullable();
            $table->text('evaluation_note')->nullable();
            $table->text('result_note')->nullable();
            $table->date('due_date')->nullable()->index();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 3. Girişimcilik
        Schema::create('tto_ventures', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 200);
            $table->string('founder_name', 160);
            $table->string('founder_email', 190)->nullable();
            $table->string('founder_phone', 30)->nullable();
            $table->text('team_members')->nullable();
            $table->string('stage', 40)->default('basvuru')->index(); // basvuru, is_fikri, is_plani, on_kulucka, kulucka, mezun, yatirim_sureci, reddedildi
            $table->string('sector', 120)->nullable()->index();
            $table->foreignId('organization_id')->nullable()->constrained('tto_organizations')->nullOnDelete();
            $table->foreignId('mentor_personnel_id')->nullable()->constrained('personnel')->nullOnDelete();
            $table->foreignId('training_id')->nullable()->constrained('tto_trainings')->nullOnDelete();
            $table->text('business_idea')->nullable();
            $table->unsignedTinyInteger('evaluation_score')->nullable();
            $table->text('evaluation_note')->nullable();
            $table->string('investment_status', 80)->nullable();
            $table->date('applied_at')->nullable()->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('tto_venture_mentorings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venture_id')->constrained('tto_ventures')->cascadeOnDelete();
            $table->string('mentor_name', 160);
            $table->foreignId('mentor_personnel_id')->nullable()->constrained('personnel')->nullOnDelete();
            $table->date('session_date')->index();
            $table->string('topic', 200);
            $table->text('notes')->nullable();
            $table->text('next_steps')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 4. Üniversite-Sanayi İş Birliği
        Schema::create('tto_collaborations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('title', 200);
            $table->string('type', 40)->default('is_birligi_talebi')->index(); // is_birligi_talebi, eslestirme, sanayi_problemi, ortak_proje, danismanlik_arge, protokol
            $table->foreignId('organization_id')->constrained('tto_organizations')->restrictOnDelete();
            $table->string('academic_name', 160)->nullable();
            $table->string('academic_department', 160)->nullable();
            $table->foreignId('responsible_personnel_id')->nullable()->constrained('personnel')->nullOnDelete();
            $table->foreignId('support_request_id')->nullable()->constrained('tto_support_requests')->nullOnDelete();
            $table->string('status', 30)->default('talep')->index(); // talep, eslestirme, gorusme, protokol, aktif_proje, tamamlandi, iptal
            $table->date('start_date')->nullable()->index();
            $table->date('end_date')->nullable();
            $table->decimal('budget', 14, 2)->nullable();
            $table->text('description')->nullable();
            $table->text('result_note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('tto_collaboration_meetings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collaboration_id')->constrained('tto_collaborations')->cascadeOnDelete();
            $table->dateTime('meeting_date')->index();
            $table->string('location', 180)->nullable();
            $table->text('participants')->nullable();
            $table->text('summary');
            $table->text('decisions')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 5. Fikrî ve Sınai Mülkiyet (FSMH)
        Schema::create('tto_ip_records', function (Blueprint $table) {
            $table->id();
            $table->string('record_no', 50)->unique();
            $table->string('title', 220);
            $table->string('ip_type', 40)->default('bulus_bildirimi')->index(); // bulus_bildirimi, patent, faydali_model, marka, tasarim
            $table->text('inventors');
            $table->foreignId('academic_personnel_id')->nullable()->constrained('personnel')->nullOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained('tto_organizations')->nullOnDelete();
            $table->foreignId('venture_id')->nullable()->constrained('tto_ventures')->nullOnDelete();
            $table->string('application_no', 80)->nullable()->index();
            $table->date('application_date')->nullable()->index();
            $table->date('deadline_date')->nullable()->index();
            $table->string('attorney_name', 160)->nullable();
            $table->string('registry_office', 120)->nullable(); // TÜRKPATENT, EPO, WIPO vb.
            $table->string('status', 40)->default('bildirim_alindi')->index(); // bulus/basvuru/tescil/lisanslama/ticarilestirme
            $table->text('evaluation_note')->nullable();
            $table->string('licensing_status', 100)->nullable();
            $table->text('commercialization_note')->nullable();
            $table->foreignId('responsible_personnel_id')->nullable()->constrained('personnel')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tto_ip_records');
        Schema::dropIfExists('tto_collaboration_meetings');
        Schema::dropIfExists('tto_collaborations');
        Schema::dropIfExists('tto_venture_mentorings');
        Schema::dropIfExists('tto_ventures');
        Schema::dropIfExists('tto_support_requests');
        Schema::dropIfExists('tto_training_participants');
        Schema::dropIfExists('tto_trainings');
        Schema::dropIfExists('tto_organizations');
    }
};
