<?php

use App\Enums\AssignmentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('captain_id')->constrained('captains')->restrictOnDelete();
            $table->string('dispatch_type', 20);
            $table->string('status', 20)->default(AssignmentStatus::OFFERED->value);
            $table->dateTime('assigned_at');
            $table->dateTime('expires_at');
            $table->dateTime('responded_at')->nullable();
            $table->string('rejection_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status'], 'idx_assignments_order_status');
            $table->index(['status', 'expires_at'], 'idx_assignments_expiry');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_assignments');
    }
};