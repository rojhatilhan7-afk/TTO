<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('icon', 60)->default('bi-database');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('data_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('data_category_id')->constrained('data_categories')->cascadeOnDelete();
            $table->string('label');
            $table->string('key', 100);
            $table->string('type', 30)->default('text');
            $table->json('options')->nullable();
            $table->boolean('is_required')->default(false);
            $table->integer('sort_order')->default(0);
            $table->boolean('show_in_list')->default(true);
            $table->timestamps();

            $table->unique(['data_category_id', 'key']);
        });

        Schema::create('data_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('data_category_id')->constrained('data_categories')->restrictOnDelete();
            $table->string('title');
            $table->json('data');
            $table->string('status', 20)->default('aktif');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['data_category_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_records');
        Schema::dropIfExists('data_fields');
        Schema::dropIfExists('data_categories');
    }
};
