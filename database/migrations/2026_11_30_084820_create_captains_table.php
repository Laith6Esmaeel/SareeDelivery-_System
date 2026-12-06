<?php

use App\Enums\CaptainStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('captains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('vehicle_plate', 30)->unique();
            $table->string('vehicle_model', 80);
            $table->boolean('is_online')->default(false);
            $table->string('status', 20)->default(CaptainStatus::IDLE->value);
            $table->decimal('current_cash_custody', 12, 2)->default(0.00);
            $table->decimal('max_cash_limit', 12, 2)->default(500000.00);
            $table->decimal('current_lat', 10, 8)->default(33.51380000);
            $table->decimal('current_lng', 11, 8)->default(36.27650000);
            $table->timestamp('last_location_at')->nullable();
            $table->timestamps();

            $table->index(
                ['is_online', 'status', 'current_cash_custody', 'max_cash_limit'],
                'idx_captains_dispatch_pool'
            );
        });

        DB::statement('ALTER TABLE captains ADD current_location POINT NOT NULL AFTER current_lng');
        DB::statement('CREATE SPATIAL INDEX sp_idx_captains_location ON captains (current_location)');
        DB::statement('ALTER TABLE captains ADD CONSTRAINT chk_captains_custody_non_negative CHECK (current_cash_custody >= 0.00)');
        DB::statement('ALTER TABLE captains ADD CONSTRAINT chk_captains_limit_positive CHECK (max_cash_limit > 0.00)');
    }

    public function down(): void
    {
        Schema::dropIfExists('captains');
    }
};