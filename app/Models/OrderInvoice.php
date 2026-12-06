<?php

namespace App\Models;

use App\Events\OrderStepProgressed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderInvoice extends Model
{
    protected $fillable = [
        'order_id',
        'created_by',
        'vendor_name',
        'vendor_phone',
        'items_details',
        'items_total',
        'delivery_fee',
        'grand_total',
        'receipt_image',
        'dispute_status',
        'dispute_notes',
    ];

    protected $appends = ['receipt_image_url'];

    protected function casts(): array
    {
        return [
            'items_details' => 'array',
            'items_total' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'grand_total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (OrderInvoice $invoice): void {
            $itemsTotal = collect($invoice->items_details ?? [])->sum(
                fn ($item) => ((float) ($item['quantity'] ?? 1)) * ((float) ($item['price'] ?? 0))
            );

            $invoice->items_total = round($itemsTotal, 2);
            $invoice->grand_total = round($itemsTotal + (float) ($invoice->delivery_fee ?? 0), 2);
        });

        static::saved(function (OrderInvoice $invoice): void {
            $invoice->syncTotalsToParentOrder();
        });

        static::deleted(function (OrderInvoice $invoice): void {
            $invoice->syncTotalsToParentOrder();
        });
    }

    public function syncTotalsToParentOrder(): void
    {
        $order = $this->order;
        if (! $order) {
            return;
        }

        $invoices = $order->invoices()->get();
        if ($invoices->isEmpty()) {
            return;
        }

        $totalItems = round((float) $invoices->sum('items_total'), 2);
        $totalDelivery = round((float) $invoices->sum('delivery_fee'), 2);
        $grandTotal = round($totalItems + $totalDelivery, 2);

        $order->update([
            'items_total_amount' => $totalItems,
            'shared_delivery_fee' => $totalDelivery,
            'total_cash_to_collect' => $grandTotal,
        ]);

        broadcast(new OrderStepProgressed($order->fresh()));
    }

    public function getReceiptImageUrlAttribute(): ?string
    {
        return $this->receipt_image ? asset('storage/' . $this->receipt_image) : null;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}