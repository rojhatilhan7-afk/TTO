<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Yeniden kullanılabilir sütun eşleştirme şablonları
        Schema::create('import_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 140);
            $table->string('target_module', 40)->index();
            $table->json('mapping_json');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['name', 'target_module']);
        });

        // 2. Merkezi dosya işleme ve veri aktarım geçmişi
        Schema::create('import_batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_code', 50)->unique();
            $table->string('original_name', 200);
            $table->string('stored_path', 255);
            $table->string('extension', 16);
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('detected_module', 40)->nullable();
            $table->unsignedTinyInteger('detection_confidence')->default(0);
            $table->string('target_module', 40)->nullable()->index();
            $table->string('selected_sheet', 140)->nullable();
            $table->json('sheets_json')->nullable();
            $table->json('headers_json')->nullable();
            $table->json('mapping_json')->nullable();
            $table->json('mapping_confidence_json')->nullable();
            $table->string('status', 30)->default('yuklendi')->index();
            // yuklendi, analiz_edildi, onay_bekliyor, kuyrukta, isleniyor, tamamlandi, kismi_tamamlandi, basarisiz, geri_alindi
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('valid_rows')->default(0);
            $table->unsignedInteger('missing_rows')->default(0);
            $table->unsignedInteger('error_rows')->default(0);
            $table->unsignedInteger('duplicate_rows')->default(0);
            $table->unsignedInteger('new_rows')->default(0);
            $table->unsignedInteger('update_candidate_rows')->default(0);
            $table->unsignedInteger('imported_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->json('analysis_summary_json')->nullable();
            $table->json('selected_rows_json')->nullable();
            $table->boolean('update_existing')->default(false);
            $table->text('last_error')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('rolled_back_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rolled_back_at')->nullable();
            $table->timestamps();
        });

        // 3. Satır düzeyinde veri kaynağı takibi, önizleme ve güvenli geri alma kaydı
        Schema::create('import_batch_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_batch_id')->constrained('import_batches')->cascadeOnDelete();
            $table->string('sheet_name', 140)->nullable();
            $table->unsignedInteger('row_number');
            $table->string('classification', 30)->default('new')->index(); // new, existing_match, error, duplicate
            $table->string('action', 30)->default('pending')->index(); // pending, created, updated, skipped, failed, rolled_back
            $table->string('target_type', 60)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->unsignedBigInteger('matched_record_id')->nullable();
            $table->json('raw_data_json')->nullable();
            $table->json('normalized_data_json')->nullable();
            $table->json('errors_json')->nullable();
            $table->json('suggestions_json')->nullable();
            $table->timestamp('record_updated_at_snapshot')->nullable();
            $table->timestamps();

            $table->index(['import_batch_id', 'row_number']);
            $table->index(['target_type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_batch_items');
        Schema::dropIfExists('import_batches');
        Schema::dropIfExists('import_templates');
    }
};
