<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const PAYMENT_METHODS = [
        'cash' => 'Cash',
        'card' => 'Card',
        'bank_transfer' => 'Bank Transfer',
        'other' => 'Other',
    ];

    protected $fillable = [
        'customer_id',
        'created_by',
        'updated_by',
        'order_no',
        'total_items',
        'sub_total',
        'tax',
        'discount',
        'total',
        'payment_method',
        'paid_amount',
        'change_amount',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'total_items' => 'integer',
            'sub_total' => 'decimal:2',
            'tax' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'change_amount' => 'decimal:2',
        ];
    }

    // ===================== ORM Definition START ===================== //

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function orderDetails(): HasMany
    {
        return $this->hasMany(OrderDetail::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SaleReturn::class);
    }

    // ===================== ORM Definition END ===================== //

    /**
     * Generate a unique invoice/order number for POS checkouts.
     */
    /**
     * Put the sold units back into stock, skipping those a sales return already handled.
     */
    public function restoreStock(): void
    {
        $returned = SaleReturn::where('order_id', $this->id)
            ->get(['product_id', 'quantity'])
            ->groupBy('product_id')
            ->map(fn ($returns): int => (int) $returns->sum('quantity'));

        foreach (OrderDetail::withTrashed()->where('order_id', $this->id)->get() as $detail) {
            $quantity = $detail->quantity - (int) $returned->get($detail->product_id, 0);
            if ($quantity > 0) {
                Product::withTrashed()->where('id', $detail->product_id)->increment('quantity', $quantity);
            }
        }
    }

    /**
     * The most that can be refunded: the price actually paid for these units (after
     * discount and tax), never more than what is left of the order total.
     */
    public function maxRefund(float $unitPrice, int $quantity, ?int $exceptReturnId = null): float
    {
        $subTotal = (float) $this->sub_total;
        $paidShare = $subTotal > 0 ? $unitPrice * $quantity * (float) $this->total / $subTotal : 0.0;
        $refunded = (float) SaleReturn::where('order_id', $this->id)
            ->when($exceptReturnId, fn ($query) => $query->whereKeyNot($exceptReturnId))
            ->sum('return_price');

        return round(max(0, min($paidShare, (float) $this->total - $refunded)), 2);
    }

    public static function generateOrderNumber(): string
    {
        do {
            $candidate = 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
        } while (self::withTrashed()->where('order_no', $candidate)->exists());

        return $candidate;
    }

    public function paymentMethodLabel(): string
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? ucfirst((string) $this->payment_method);
    }
}
