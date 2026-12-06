<?php

use App\Enums\OrderStatus;
use App\Enums\SubOrderPickupStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 20)->unique();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('address_id')->constrained('customer_addresses')->restrictOnDelete();
            $table->foreignId('captain_id')->nullable()->constrained('captains')->restrictOnDelete();
            $table->string('status', 30)->default(OrderStatus::PENDING_DISPATCH->value);
            $table->enum('payment_method', ['COD'])->default('COD');
            $table->decimal('items_total_amount', 12, 2);
            $table->decimal('shared_delivery_fee', 12, 2);
            $table->decimal('total_cash_to_collect', 12, 2);
            $table->string('cash_note', 255)->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'idx_orders_status_created');
            $table->index(['customer_id', 'created_at'], 'idx_orders_customer');
            $table->index(['captain_id', 'status'], 'idx_orders_captain');
        });

        DB::statement('ALTER TABLE orders ADD CONSTRAINT chk_orders_totals CHECK (total_cash_to_collect = items_total_amount + shared_delivery_fee)');

        Schema::create('sub_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
            $table->unsignedTinyInteger('pickup_sequence')->default(1);
            $table->string('pickup_status', 20)->default(SubOrderPickupStatus::PENDING->value);
            $table->decimal('store_subtotal', 12, 2);
            $table->timestamp('arrived_at_store_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'store_id'], 'uk_sub_orders_order_store');
            $table->index(['order_id', 'pickup_sequence'], 'idx_sub_orders_sequence');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_order_id')->constrained('sub_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->string('item_note', 255)->nullable();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE order_items ADD CONSTRAINT chk_order_items_qty CHECK (quantity > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('sub_orders');
        Schema::dropIfExists('orders');
    }
};