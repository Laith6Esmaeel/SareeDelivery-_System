<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_settlements', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 25)->unique();
            $table->foreignId('captain_id')->constrained('captains')->restrictOnDelete();
            $table->foreignId('received_by_staff_id')->constrained('users')->restrictOnDelete();
            $table->decimal('previous_custody', 12, 2);
            $table->decimal('settled_amount', 12, 2);
            $table->decimal('remaining_custody', 12, 2);
            $table->text('notes')->nullable();
            $table->timestamp('settled_at')->useCurrent();
            $table->timestamps();

            $table->index(['captain_id', 'settled_at'], 'idx_settlements_captain_date');
        });

        DB::statement('ALTER TABLE cash_settlements ADD CONSTRAINT chk_settlements_math CHECK (remaining_custody = previous_custody - settled_amount)');

        Schema::create('cash_custody_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('captain_id')->constrained('captains')->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->restrictOnDelete();
            $table->foreignId('settlement_id')->nullable()->constrained('cash_settlements')->restrictOnDelete();
            $table->string('entry_type', 25);
            $table->decimal('signed_amount', 12, 2);
            $table->decimal('balance_after', 12, 2);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['captain_id', 'created_at'], 'idx_ledger_captain_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_custody_ledger');
        Schema::dropIfExists('cash_settlements');
    }
};