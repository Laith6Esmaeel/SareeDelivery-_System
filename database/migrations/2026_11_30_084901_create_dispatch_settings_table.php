<?php

use App\Enums\DispatchMode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispatch_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary()->default(1);
            $table->string('dispatch_mode', 20)->default(DispatchMode::AUTO_SMART->value);
            $table->unsignedInteger('max_search_radius_meters')->default(5000);
            $table->unsignedInteger('offer_timeout_seconds')->default(45);
            $table->foreignId('updated_by_staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        DB::table('dispatch_settings')->insert([
            'id' => 1,
            'dispatch_mode' => DispatchMode::AUTO_SMART->value,
            'max_search_radius_meters' => 5000,
            'offer_timeout_seconds' => 45,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('dispatch_settings');
    }
};