<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Demirbaş garanti, tedarikçi, adet ve birim fiyat alanları
        Schema::table('assets', function (Blueprint $table) {
            $table->string('supplier', 160)->nullable()->after('serial_number');
            $table->unsignedInteger('quantity')->default(1)->after('purchase_date');
            $table->decimal('unit_price', 14, 2)->nullable()->after('quantity');
            $table->boolean('has_warranty')->nullable()->after('invoice_path'); // null = bilinmiyor, true = var, false = yok
            $table->date('warranty_start_date')->nullable()->after('has_warranty');
            $table->unsignedSmallInteger('warranty_months')->nullable()->after('warranty_end_date');
            $table->string('warranty_status', 30)->nullable()->after('warranty_months')->index(); // aktif|yaklasiyor|suresi_dolmus|yok|bilinmiyor
        });

        // 2. Eğitim saat ve kategori alanları + katılımcı kayıt durumu
        Schema::table('tto_trainings', function (Blueprint $table) {
            $table->string('category_label', 120)->nullable()->after('type');
            $table->string('start_time', 10)->nullable()->after('start_date');
            $table->string('end_time', 10)->nullable()->after('end_date');
        });

        Schema::table('tto_training_participants', function (Blueprint $table) {
            $table->string('registration_status', 30)->default('kesin_kayit')->after('attendance_status')->index(); // kesin_kayit|beklemede|iptal
            $table->text('notes')->nullable()->after('certificate_issued_at');
        });

        // 3. Proje Yönetimi ve Proje Başvuruları
        Schema::create('tto_projects', function (Blueprint $table) {
            $table->id();
            $table->string('project_no', 60)->unique();
            $table->string('title', 220);
            $table->string('project_type', 80)->nullable()->index(); // arge, tubitak, ab, kosgeb, sanayi, bap
            $table->string('program_name', 140)->nullable();
            $table->string('applicant_name', 160)->nullable();
            $table->string('coordinator_name', 160)->nullable();
            $table->foreignId('coordinator_personnel_id')->nullable()->constrained('personnel')->nullOnDelete();
            $table->string('institution', 190)->nullable();
            $table->text('partners')->nullable();
            $table->text('objective')->nullable();
            $table->longText('summary')->nullable();
            $table->date('start_date')->nullable()->index();
            $table->date('end_date')->nullable();
            $table->unsignedSmallInteger('duration_months')->nullable();
            $table->decimal('total_budget', 15, 2)->nullable();
            $table->decimal('grant_amount', 15, 2)->nullable();
            $table->decimal('co_financing', 15, 2)->nullable();
            $table->text('expected_outputs')->nullable();
            $table->text('expected_results')->nullable();
            $table->string('status', 40)->default('taslak')->index(); // taslak|basvuru|degerlendirmede|desteklendi|devam_ediyor|tamamlandi|reddedildi|iptal
            $table->foreignId('source_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('tto_project_work_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('tto_projects')->cascadeOnDelete();
            $table->string('code', 30)->nullable();
            $table->string('title', 200);
            $table->text('activities')->nullable();
            $table->text('deliverables')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status', 30)->default('planlandi');
            $table->timestamps();
        });

        // 4. Import batch dosya hash, başlık satırı indeksi ve belge önizleme metni
        Schema::table('import_batches', function (Blueprint $table) {
            $table->string('file_hash', 64)->nullable()->after('file_size')->index();
            $table->unsignedSmallInteger('header_row_index')->default(1)->after('selected_sheet');
            $table->longText('content_preview_text')->nullable()->after('analysis_summary_json');
            $table->json('related_modules_json')->nullable()->after('detected_module');
        });
    }

    public function down(): void
    {
        Schema::table('import_batches', function (Blueprint $table) {
            $table->dropColumn(['file_hash', 'header_row_index', 'content_preview_text', 'related_modules_json']);
        });
        Schema::dropIfExists('tto_project_work_packages');
        Schema::dropIfExists('tto_projects');
        Schema::table('tto_training_participants', function (Blueprint $table) {
            $table->dropColumn(['registration_status', 'notes']);
        });
        Schema::table('tto_trainings', function (Blueprint $table) {
            $table->dropColumn(['category_label', 'start_time', 'end_time']);
        });
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn(['supplier', 'quantity', 'unit_price', 'has_warranty', 'warranty_start_date', 'warranty_months', 'warranty_status']);
        });
    }
};
