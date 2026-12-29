<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personnel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('email', 190)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('department', 120)->nullable()->index();
            $table->string('title', 120)->nullable();
            $table->string('duty', 190)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status', 20)->default('aktif')->index(); // aktif, izinli, pasif, ayrildi
            $table->string('photo_path')->nullable();
            // Hassas veriler (yalnızca personel.sensitive yetkisi görür)
            $table->text('national_id')->nullable();   // şifreli
            $table->date('birth_date')->nullable();
            $table->text('address')->nullable();
            $table->string('emergency_contact')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('personnel_position_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $table->string('department', 120)->nullable();
            $table->string('title', 120)->nullable();
            $table->string('duty', 190)->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personnel_position_histories');
        Schema::dropIfExists('personnel');
    }
};
