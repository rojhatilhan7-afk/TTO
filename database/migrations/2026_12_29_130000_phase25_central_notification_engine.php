<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notification_rules')) {
            Schema::create('notification_rules', function (Blueprint $table) {
                $table->id();
                $table->string('category', 50)->unique(); // egitim, garanti, yazisma, proje, fsmh, stajyer, belge_onay, guvenlik
                $table->string('label', 140);
                $table->json('days_before_json'); // ör. [30, 15, 7, 3, 1, 0]
                $table->boolean('notify_overdue')->default(true);
                $table->unsignedInteger('overdue_repeat_days')->default(1);
                $table->boolean('is_active')->default(true);
                $table->boolean('is_mandatory')->default(false); // true ise kullanıcı kapatamaz
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('notification_preferences')) {
            Schema::create('notification_preferences', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('category', 50);
                $table->boolean('in_app_enabled')->default(true);
                $table->boolean('email_enabled')->default(false);
                $table->boolean('push_enabled')->default(false);
                $table->timestamps();
                $table->unique(['user_id', 'category']);
            });
        }

        if (! Schema::hasTable('notification_deliveries')) {
            Schema::create('notification_deliveries', function (Blueprint $table) {
                $table->id();
                $table->string('dedup_key', 190)->unique(); // user_id:source_type:source_id:reminder_type:scheduled_date:channel
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('category', 50)->index();
                $table->string('source_type', 60);
                $table->unsignedBigInteger('source_id');
                $table->string('reminder_type', 60); // ör. before_7d, due_today, overdue
                $table->date('scheduled_date');
                $table->string('channel', 20)->default('in_app'); // in_app, email, push
                $table->string('priority', 20)->default('normal'); // dusuk, normal, yuksek, kritik
                $table->string('title', 200);
                $table->text('body');
                $table->string('url', 255)->nullable();
                $table->string('status', 25)->default('gonderildi'); // planlandi, gonderildi, basarisiz, iptal_edildi
                $table->text('error_message')->nullable();
                $table->string('notification_id', 60)->nullable(); // Laravel notifications UUID
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
                $table->index(['source_type', 'source_id']);
                $table->index(['user_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('notification_rules');
    }
};
