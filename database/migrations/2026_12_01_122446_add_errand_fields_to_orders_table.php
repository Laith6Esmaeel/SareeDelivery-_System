<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('order_type', ['store_order', 'custom_errand'])
                ->default('store_order')
                ->after('id')
                ->index();

            $table->string('errand_category')->nullable()->after('order_type'); // مثال: غاز، مخبر، خياط، شحنة
            $table->text('errand_description')->nullable()->after('errand_category');
            $table->string('errand_attachment')->nullable()->after('errand_description'); // صورة وصل أو ورقة
            $table->string('pickup_address')->nullable()->after('errand_attachment');
            $table->boolean('requires_cash_advance')->default(false)->after('pickup_address');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'order_type',
                'errand_category',
                'errand_description',
                'errand_attachment',
                'pickup_address',
                'requires_cash_advance',
            ]);
        });
    }
};