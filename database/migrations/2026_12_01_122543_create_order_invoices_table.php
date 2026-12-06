<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            // بيانات مكان الشراء للتدقيق والشفافية
            $table->string('vendor_name');
            $table->string('vendor_phone', 30);

            // تفاصيل الأغراض والمبالغ
            $table->json('items_details')->nullable(); // [{item_name, quantity, price}]
            $table->decimal('items_total', 12, 2)->default(0);
            $table->decimal('delivery_fee', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2)->default(0);

            // صورة الفاتورة الورقية (اختياري)
            $table->string('receipt_image')->nullable();

            // حالة التدقيق والشكاوى
            $table->enum('dispute_status', ['none', 'under_review', 'resolved'])->default('none')->index();
            $table->text('dispute_notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_invoices');
    }
};