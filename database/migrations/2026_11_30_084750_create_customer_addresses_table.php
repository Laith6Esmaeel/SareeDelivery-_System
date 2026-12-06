<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('label', 50);
            $table->text('street_details');
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE customer_addresses ADD location POINT NOT NULL AFTER longitude');
        DB::statement('CREATE SPATIAL INDEX sp_idx_customer_addresses_location ON customer_addresses (location)');
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_addresses');
    }
};