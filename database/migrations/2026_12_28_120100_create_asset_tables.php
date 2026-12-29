<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_no', 60)->unique();
            $table->string('name');
            $table->string('category', 100)->nullable()->index();
            $table->string('brand', 100)->nullable();
            $table->string('model', 100)->nullable();
            $table->string('serial_number', 120)->nullable()->index();
            $table->date('purchase_date')->nullable();
            $table->decimal('price', 14, 2)->nullable();
            $table->string('invoice_no', 100)->nullable();
            $table->string('invoice_path')->nullable();
            $table->date('warranty_end_date')->nullable()->index();
            $table->string('location')->nullable();
            $table->string('unit', 120)->nullable();
            $table->foreignId('personnel_id')->nullable()->constrained('personnel')->nullOnDelete();
            $table->string('status', 20)->default('aktif')->index(); // aktif|zimmetli|bakimda|ariza|hurda
            $table->text('notes')->nullable();
            $table->string('qr_token', 64)->unique();
            $table->timestamps();
        });

        Schema::create('asset_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->foreignId('personnel_id')->constrained('personnel')->restrictOnDelete();
            $table->dateTime('assigned_at');
            $table->dateTime('returned_at')->nullable()->index();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('delivery_note')->nullable();
            $table->text('return_note')->nullable();
            $table->string('condition_on_return', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('asset_maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->string('type', 20)->index(); // bakim|onarim
            $table->date('started_at');
            $table->date('completed_at')->nullable();
            $table->decimal('cost', 14, 2)->nullable();
            $table->string('vendor')->nullable();
            $table->text('description');
            $table->string('status', 20)->default('planli')->index(); // planli|devam|tamamlandi
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_maintenances');
        Schema::dropIfExists('asset_assignments');
        Schema::dropIfExists('assets');
    }
};
