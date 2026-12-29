<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 50)->unique();
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('stock_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 60)->unique();
            $table->string('barcode', 100)->nullable()->index();
            $table->string('category', 100)->nullable()->index();
            $table->string('brand', 100)->nullable();
            $table->string('model', 100)->nullable();
            $table->text('description')->nullable();
            $table->string('unit', 30)->default('Adet');
            $table->decimal('quantity', 14, 2)->default(0);
            $table->decimal('min_stock', 14, 2)->default(0);
            $table->decimal('max_stock', 14, 2)->nullable();
            $table->string('supplier')->nullable();
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->decimal('vat_rate', 5, 2)->default(20);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('stock_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_item_id')->constrained('stock_items')->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->decimal('quantity', 14, 2)->default(0);
            $table->timestamps();

            $table->unique(['stock_item_id', 'warehouse_id']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_item_id')->constrained('stock_items')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('to_warehouse_id')->nullable()->constrained('warehouses')->restrictOnDelete();
            $table->string('type', 20)->index(); // giris|cikis|transfer|sayim|duzeltme
            $table->decimal('quantity', 14, 2);
            $table->decimal('quantity_before', 14, 2);
            $table->decimal('quantity_after', 14, 2);
            $table->decimal('unit_price', 14, 2)->nullable();
            $table->string('reference', 120)->nullable();
            $table->text('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_levels');
        Schema::dropIfExists('stock_items');
        Schema::dropIfExists('warehouses');
    }
};
