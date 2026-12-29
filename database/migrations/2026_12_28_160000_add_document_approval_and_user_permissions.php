<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Mevcut documents tablosuna geriye uyumlu yönetici onay alanları ekle
        Schema::table('documents', function (Blueprint $table) {
            $table->string('approval_status', 30)->default('onaylandi')->after('status')->index();
            // taslak, onay_bekliyor, onaylandi, reddedildi, arsivlendi
            $table->string('module_key', 50)->nullable()->after('approval_status')->index();
            $table->foreignId('approved_by')->nullable()->after('uploaded_by')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->text('rejection_reason')->nullable()->after('approved_at');
        });

        // 2. Kullanıcı ve sekme bazlı gelişmiş yetkilendirme tablosu (allow / deny override)
        Schema::create('user_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->string('effect', 10)->default('allow'); // allow | deny
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'permission_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_permissions');
        Schema::table('documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['approval_status', 'module_key', 'approved_at', 'rejection_reason']);
        });
    }
};
