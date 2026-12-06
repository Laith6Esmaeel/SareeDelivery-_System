<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2);
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->index(['store_id', 'is_available'], 'idx_products_store_available');
        });

        DB::statement('ALTER TABLE products ADD CONSTRAINT chk_products_price CHECK (price >= 0.00)');
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};