<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar', 80);
            $table->string('icon_slug', 50);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('store_categories')->restrictOnDelete();
            $table->string('name', 150);
            $table->text('address_text');
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->decimal('commission_rate', 5, 2)->default(10.00);
            $table->boolean('is_open')->default(true);
            $table->timestamps();

            $table->index(['category_id', 'is_open'], 'idx_stores_category_open');
        });

        DB::statement('ALTER TABLE stores ADD location POINT NOT NULL AFTER longitude');
        DB::statement('CREATE SPATIAL INDEX sp_idx_stores_location ON stores (location)');
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
        Schema::dropIfExists('store_categories');
    }
};