<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interns', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 160);
            $table->string('university', 190);
            $table->string('faculty', 190)->nullable();
            $table->string('department', 190);
            $table->string('grade', 40)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('type', 30)->default('zorunlu')->index(); // zorunlu|gonullu|uzun_donem
            $table->date('start_date')->index();
            $table->date('end_date')->index();
            $table->foreignId('supervisor_id')->nullable()->constrained('personnel')->nullOnDelete();
            $table->string('duty_area', 190)->nullable();
            $table->string('status', 30)->default('basvuru_alindi')->index();
            $table->text('decision_note')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('intern_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intern_id')->constrained('interns')->cascadeOnDelete();
            $table->date('date');
            $table->string('status', 20); // geldi|gelmedi|izinli|gec
            $table->string('note', 255)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['intern_id', 'date']);
        });

        Schema::create('intern_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intern_id')->constrained('interns')->cascadeOnDelete();
            $table->date('date');
            $table->string('title', 190);
            $table->text('description')->nullable();
            $table->decimal('hours', 5, 2)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intern_activities');
        Schema::dropIfExists('intern_attendances');
        Schema::dropIfExists('interns');
    }
};
