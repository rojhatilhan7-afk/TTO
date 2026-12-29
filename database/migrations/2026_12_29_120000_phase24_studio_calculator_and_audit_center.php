<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Belge Stüdyosu tabloları
        if (! Schema::hasTable('studio_templates')) {
            Schema::create('studio_templates', function (Blueprint $table) {
                $table->id();
                $table->string('name', 160);
                $table->string('slug', 160)->unique();
                $table->string('doc_type', 60)->default('resmi_yazi');
                $table->text('description')->nullable();
                $table->longText('body_html');
                $table->json('page_settings_json')->nullable();
                $table->json('placeholders_json')->nullable();
                $table->boolean('is_system')->default(false);
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('studio_documents')) {
            Schema::create('studio_documents', function (Blueprint $table) {
                $table->id();
                $table->string('document_no', 60)->unique();
                $table->string('title', 200);
                $table->string('doc_type', 60)->default('resmi_yazi');
                $table->foreignId('template_id')->nullable()->constrained('studio_templates')->nullOnDelete();
                $table->string('source_module', 40)->nullable();
                $table->unsignedBigInteger('source_record_id')->nullable();
                $table->longText('body_html')->nullable();
                $table->string('header_text', 255)->nullable();
                $table->string('footer_text', 255)->nullable();
                $table->json('page_settings_json')->nullable(); // size, orientation, margins, show_page_numbers, font_family
                $table->string('status', 30)->default('taslak'); // taslak, incelemede, onay_bekliyor, onaylandi, reddedildi, arsivlendi
                $table->unsignedInteger('current_version')->default(1);
                $table->text('rejection_reason')->nullable();
                $table->foreignId('archived_document_id')->nullable()->constrained('documents')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
                $table->index(['doc_type', 'status']);
                $table->index(['source_module', 'source_record_id']);
            });
        }

        if (! Schema::hasTable('studio_document_versions')) {
            Schema::create('studio_document_versions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('studio_document_id')->constrained('studio_documents')->cascadeOnDelete();
                $table->unsignedInteger('version');
                $table->string('title', 200);
                $table->longText('body_html')->nullable();
                $table->json('page_settings_json')->nullable();
                $table->string('change_note', 255)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('created_at')->useCurrent();
                $table->unique(['studio_document_id', 'version']);
            });
        }

        // 2. Hesaplama Merkezi geçmişi
        if (! Schema::hasTable('calculation_histories')) {
            Schema::create('calculation_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('category', 40); // standart, finansal, proje, egitim, demirbas
                $table->string('operation', 80);
                $table->string('title', 180)->nullable();
                $table->json('inputs_json');
                $table->json('outputs_json');
                $table->string('expression', 255)->nullable();
                $table->string('source_module', 40)->nullable();
                $table->unsignedBigInteger('source_record_id')->nullable();
                $table->timestamps();
                $table->index(['category', 'created_at']);
            });
        }

        // 3. Kullanıcı Oturum Takibi (Gerçek zamanlı online / heartbeat)
        if (! Schema::hasTable('user_sessions')) {
            Schema::create('user_sessions', function (Blueprint $table) {
                $table->id();
                $table->string('session_id', 120)->index();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->string('browser', 60)->nullable();
                $table->string('os', 60)->nullable();
                $table->string('device_type', 30)->nullable();
                $table->string('current_module', 80)->nullable();
                $table->string('current_url', 255)->nullable();
                $table->timestamp('logged_in_at')->useCurrent();
                $table->timestamp('last_activity_at')->useCurrent();
                $table->timestamp('logged_out_at')->nullable();
                $table->string('status', 30)->default('online'); // online, bosta, suresi_dolmus, cikis_yapmis
                $table->timestamps();
                $table->index(['user_id', 'last_activity_at']);
            });
        }

        // 4. Audit Logs zenginleştirme + bütünlük hash zinciri
        if (Schema::hasTable('audit_logs')) {
            Schema::table('audit_logs', function (Blueprint $table) {
                if (! Schema::hasColumn('audit_logs', 'role_name')) {
                    $table->string('role_name', 80)->nullable()->after('user_name');
                }
                if (! Schema::hasColumn('audit_logs', 'session_id')) {
                    $table->string('session_id', 120)->nullable()->after('ip_address');
                }
                if (! Schema::hasColumn('audit_logs', 'result')) {
                    $table->string('result', 25)->default('basarili')->after('action'); // basarili, basarisiz, reddedildi
                }
                if (! Schema::hasColumn('audit_logs', 'browser')) {
                    $table->string('browser', 60)->nullable()->after('session_id');
                }
                if (! Schema::hasColumn('audit_logs', 'os')) {
                    $table->string('os', 60)->nullable()->after('browser');
                }
                if (! Schema::hasColumn('audit_logs', 'device_type')) {
                    $table->string('device_type', 30)->nullable()->after('os');
                }
                if (! Schema::hasColumn('audit_logs', 'prev_hash')) {
                    $table->string('prev_hash', 64)->nullable()->after('device_type');
                }
                if (! Schema::hasColumn('audit_logs', 'entry_hash')) {
                    $table->string('entry_hash', 64)->nullable()->after('prev_hash');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('audit_logs')) {
            Schema::table('audit_logs', function (Blueprint $table) {
                $cols = ['role_name', 'session_id', 'result', 'browser', 'os', 'device_type', 'prev_hash', 'entry_hash'];
                $existing = array_filter($cols, fn ($c) => Schema::hasColumn('audit_logs', $c));
                if ($existing) {
                    $table->dropColumn($existing);
                }
            });
        }
        Schema::dropIfExists('user_sessions');
        Schema::dropIfExists('calculation_histories');
        Schema::dropIfExists('studio_document_versions');
        Schema::dropIfExists('studio_documents');
        Schema::dropIfExists('studio_templates');
    }
};
