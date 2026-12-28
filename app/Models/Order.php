<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    /**
     * What customers see for each status the admin panel can set.
     */
    public const STATUS_LABELS = [
        'pending' => 'Processing',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];

    /**
     * Stored values behind each status. The admin order filter has both spellings of cancelled.
     */
    public const STATUS_VALUES = [
        'pending' => ['pending', 'processing'],
        'shipped' => ['shipped'],
        'delivered' => ['delivered'],
        'cancelled' => ['cancelled', 'canceled'],
    ];


    protected $fillable = [
        'customer_info_id',
        'order_status',
        'payment_status',
        'total_amount',
        'currency',
        'exchange_rate',
        'user_id',
        'payment_option',
        'payment_id',
        'payhere_payment_id',
        'payment_method_used',
        'direct_payment_bank',
        'direct_payment_date',
        'direct_payment_amount',
        'direct_payment_reference',
        'direct_payment_slip',
        'payment_completed_at',
        'payment_confirmed_by',
        'payment_remarks',
        'card_holder_name',
        'card_no',
        'card_expiry',
        'delivery_fee',
        'sub_total_amount',
        'delivery_option_id',
        'delivery_option_name',
        'courier_id',
        'courier_name',
        'tracking_number',
        'courier_tracking_url',
        'courier_notes',
        'stock_reserved',
        'cancellation_reason',
    ];


    protected $casts = [
        'payment_completed_at' => 'datetime',
        'direct_payment_date' => 'date',
        'direct_payment_amount' => 'decimal:2',
        'stock_reserved' => 'boolean',
    ];

    public function paymentConfirmedBy()
    {
        return $this->belongsTo(User::class, 'payment_confirmed_by');
    }

    public function courier()
    {
        return $this->belongsTo(Courier::class);
    }

    public function hasTracking(): bool
    {
        return filled($this->courier_name) || filled($this->tracking_number) || filled($this->courier_tracking_url) || filled($this->courier_notes);
    }

    public function isDirectPayment(): bool
    {
        return $this->payment_option === 'direct_payment';
    }

    public function customerInfo()
    {
        return $this->belongsTo(CustomerInfo::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function logs()
    {
        return $this->hasMany(OrderLog::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Paid online, cash on delivery, or direct bank transfer. A card payment that was never finished is not placed.
     */
    public function isPlaced(): bool
    {
        return $this->payment_status === 'paid'
            || in_array($this->payment_option, ['cash_on_delivery', 'direct_payment'], true);
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->forceFill(self::newPublicReferences());
        });
    }

    public static function newPublicReferences(): array
    {
        return [
            'order_uuid' => (string) Str::uuid(),
            'invoice_uuid' => (string) Str::uuid(),
            'receipt_uuid' => (string) Str::uuid(),
            'reference_code' => strtoupper(implode('-', str_split(bin2hex(random_bytes(6)), 4))),
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'order_uuid';
    }

    public function orderNumber(): string
    {
        return 'ORD-'.$this->reference_code;
    }

    public function invoiceNumber(): string
    {
        return 'INV-'.$this->reference_code;
    }

    public function receiptNumber(): string
    {
        return 'RCP-'.$this->reference_code;
    }

    public function scopeMatchingReference($query, string $value)
    {
        $value = strtoupper(trim($value));
        if (Str::isUuid($value)) {
            $uuid = strtolower($value);
            return $query->where(function ($q) use ($uuid) {
                $q->where('order_uuid', $uuid)->orWhere('invoice_uuid', $uuid)
                    ->orWhere(fn ($receipt) => $receipt->where('receipt_uuid', $uuid)->where('payment_status', 'paid'));
            });
        }

        if (! preg_match('/^(ORD|INV|RCP)-([A-F0-9]{4}-[A-F0-9]{4}-[A-F0-9]{4})$/', $value, $parts)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('reference_code', $parts[2])
            ->when($parts[1] === 'RCP', fn ($q) => $q->where('payment_status', 'paid'));
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function isCancelled(): bool
    {
        return $this->statusKey() === 'cancelled';
    }

    /**
     * Makes stock match the order: a placed order that is not cancelled holds its items, any other does not.
     * Call after changing the status or payment. The flag stops stock being taken or returned twice.
     */
    public function syncStock(): void
    {
        $shouldHold = $this->isPlaced() && ! $this->isCancelled();

        if ($shouldHold === (bool) $this->stock_reserved) {
            return;
        }

        foreach ($this->orderItems as $item) {
            $shouldHold
                ? Product::reduceStock($item->product_id, $item->product_variant_id, (int) $item->quantity)
                : Product::returnStock($item->product_id, $item->product_variant_id, (int) $item->quantity);
        }

        $this->forceFill(['stock_reserved' => $shouldHold])->save();
    }

    public function customerName(): string
    {
        return trim(($this->customerInfo->first_name ?? '').' '.($this->customerInfo->last_name ?? '')) ?: ($this->user->name ?? 'Unknown customer');
    }

    public function customerEmail(): ?string
    {
        return $this->user?->email ?? $this->customerInfo?->user?->email;
    }

    /**
     * Orders that really went through: paid online, cash on delivery, or direct bank transfer.
     * An abandoned card payment is not one.
     */
    public function scopePlaced($query)
    {
        return $query->where(function ($query) {
            $query->where('payment_status', 'paid')
                ->orWhereIn('payment_option', ['cash_on_delivery', 'direct_payment']);
        });
    }

    /**
     * What counts towards sales figures: placed, and not cancelled.
     */
    public function scopeSale($query)
    {
        return $query->placed()->whereNotIn('order_status', self::STATUS_VALUES['cancelled']);
    }

    public function statusKey(): string
    {
        foreach (self::STATUS_VALUES as $key => $values) {
            if (in_array(strtolower((string) $this->order_status), $values, true)) {
                return $key;
            }
        }

        return 'pending';
    }

    /**
     * The currency this order was placed in. Its amounts are stored in it, at the rate in exchange_rate.
     */
    public function currencyModel(): Currency
    {
        $code = strtoupper((string) ($this->currency ?: Currency::base()->code));

        return Currency::cached()->firstWhere('code', $code)
            ?? new Currency(['code' => $code, 'name' => $code, 'symbol' => $code, 'base_per_unit' => (float) ($this->exchange_rate ?: 1), 'rounding' => 'exact']);
    }

    /** "$12.97" for one of this order's own amounts. */
    public function money(float|int|string|null $amount): string
    {
        return $this->currencyModel()->format($amount);
    }

    /** One of this order's amounts in the base currency, at the order's own rate, for reports. */
    public function inBase(float|int|string|null $amount): float
    {
        return round((float) $amount * (float) ($this->exchange_rate ?: 1), 2);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->statusKey()];
    }

    public function paymentLabel(): string
    {
        return ucfirst(str_replace('_', ' ', (string) $this->payment_option));
    }

    /**
     * The order's progress, with a date only where one is really known.
     *
     * @return array<int, array{label: string, done: bool, date: ?\Illuminate\Support\Carbon}>
     */
    public function steps(): array
    {
        $dateOf = function (string $key) {
            return $this->logs
                ->filter(fn ($log) => in_array(strtolower((string) $log->status), self::STATUS_VALUES[$key], true))
                ->max('created_at');
        };

        $placed = ['label' => 'Order placed', 'done' => true, 'date' => $this->created_at];

        if ($this->statusKey() === 'cancelled') {
            return [$placed, ['label' => 'Cancelled', 'done' => true, 'date' => $dateOf('cancelled')]];
        }

        $delivered = $this->statusKey() === 'delivered';

        return [
            $placed,
            ['label' => 'Shipped', 'done' => $delivered || $this->statusKey() === 'shipped', 'date' => $dateOf('shipped')],
            ['label' => 'Delivered', 'done' => $delivered, 'date' => $dateOf('delivered')],
        ];
    }

    
}
