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

    public const PICKUP_STATUS_LABELS = [
        'pending' => 'Processing',
        'shipped' => 'Ready for Pickup',
        'delivered' => 'Picked Up',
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
        'order_number',
        'order_type',
        'pickup_store_id',
        'pickup_store_name',
        'pickup_store_address',
        'pickup_store_map_url',
        'gift_sender_first_name',
        'gift_sender_last_name',
        'gift_sender_phone',
        'gift_sender_email',
        'gift_anonymous',
        'gift_message',
    ];


    protected $casts = [
        'payment_completed_at' => 'datetime',
        'direct_payment_date' => 'date',
        'direct_payment_amount' => 'decimal:2',
        'stock_reserved' => 'boolean',
        'gift_anonymous' => 'boolean',
    ];

    public const ORDER_TYPE_LABELS = [
        'gift' => 'Send as a Gift',
        'self' => 'Buy for Myself',
        'pickup' => 'Store Pickup',
    ];

    public function isGift(): bool
    {
        return $this->order_type === 'gift';
    }

    public function isStorePickup(): bool
    {
        return $this->order_type === 'pickup';
    }

    public function orderTypeLabel(): string
    {
        return self::ORDER_TYPE_LABELS[$this->order_type ?? 'self'] ?? 'Buy for Myself';
    }

    public function giftSenderName(): string
    {
        return trim(($this->gift_sender_first_name ?? '') . ' ' . ($this->gift_sender_last_name ?? ''));
    }

    public function paymentConfirmedBy()
    {
        return $this->belongsTo(User::class, 'payment_confirmed_by');
    }

    public function courier()
    {
        return $this->belongsTo(Courier::class);
    }

    public function pickupStore()
    {
        return $this->belongsTo(PickupStore::class);
    }

    public function pickupMapUrl(): ?string
    {
        $raw = trim((string) ($this->pickup_store_map_url ?? ''));
        if ($raw !== '') {
            return $raw;
        }
        $query = trim(($this->pickup_store_name ?? '') . ' ' . ($this->pickup_store_address ?? ''));

        return $query !== '' ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($query) : null;
    }

    public function hasTracking(): bool
    {
        return filled($this->courier_name) || filled($this->tracking_number) || filled($this->courier_tracking_url) || filled($this->courier_notes);
    }

    public function isDirectPayment(): bool
    {
        return $this->payment_option === 'direct_payment';
    }

    public function isCashOnDelivery(): bool
    {
        return $this->payment_option === 'cash_on_delivery';
    }

    /**
     * Prepaid orders (bank transfer, card, etc.) require verified payment before shipping or pickup.
     */
    public function requiresPaymentBeforeFulfillment(): bool
    {
        return ! $this->isCashOnDelivery();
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
        $refs = [
            'order_uuid' => (string) Str::uuid(),
            'invoice_uuid' => (string) Str::uuid(),
            'receipt_uuid' => (string) Str::uuid(),
            'reference_code' => strtoupper(implode('-', str_split(bin2hex(random_bytes(6)), 4))),
        ];

        $sequential = self::reserveNextSequentialNumber();
        if ($sequential !== null) {
            $refs['order_number'] = $sequential;
        }

        return $refs;
    }

    /**
     * Atomically reserves the next configured sequential order number when sequential mode is enabled.
     */
    private static function reserveNextSequentialNumber(): ?string
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('configurations')
            || ! \Illuminate\Support\Facades\Schema::hasColumn('configurations', 'order_number_mode')) {
            return null;
        }

        return \Illuminate\Support\Facades\DB::transaction(function () {
            $config = Configuration::query()->lockForUpdate()->first();
            if (! $config || $config->order_number_mode !== 'sequential') {
                return null;
            }

            $prefix = strtoupper(trim((string) ($config->order_number_prefix ?? 'ORD')));
            $next = max(1, (int) ($config->order_number_next ?? 1));
            $padding = max(1, min(10, (int) ($config->order_number_padding ?? 5)));
            $pattern = trim((string) ($config->order_number_pattern ?? '{PREFIX}-{SEQ}')) ?: '{PREFIX}-{SEQ}';

            // Guarantee uniqueness even if an admin manually lowered the next sequence number.
            $candidate = self::formatSequentialNumber($prefix, $next, $padding, $pattern);
            while (self::where('order_number', $candidate)->exists()) {
                $next++;
                $candidate = self::formatSequentialNumber($prefix, $next, $padding, $pattern);
            }

            $config->forceFill(['order_number_next' => $next + 1])->saveQuietly();

            return $candidate;
        });
    }

    public static function formatSequentialNumber(
        string $prefix,
        int $sequence,
        int $padding,
        ?string $pattern = null,
        ?\Carbon\CarbonInterface $now = null
    ): string {
        $now ??= now();
        $num = str_pad((string) max(1, $sequence), max(1, min(10, $padding)), '0', STR_PAD_LEFT);
        $template = trim((string) $pattern);

        if ($template === '') {
            $template = '{PREFIX}-{SEQ}';
        }
        if (! str_contains(strtoupper($template), '{SEQ}')) {
            $template .= '-{SEQ}';
        }

        $formatted = str_ireplace(
            ['{PREFIX}', '{YYYY}', '{YY}', '{MM}', '{DD}', '{SEQ}'],
            [strtoupper(trim($prefix)), $now->format('Y'), $now->format('y'), $now->format('m'), $now->format('d'), $num],
            $template
        );

        // Collapse duplicate or edge separators when {PREFIX} is left blank.
        $formatted = preg_replace('/([-_\/]){2,}/', '$1', $formatted) ?? $formatted;
        $formatted = trim($formatted, "-_/\t\n\r ");

        return strtoupper($formatted !== '' ? $formatted : $num);
    }

    public function getRouteKeyName(): string
    {
        return 'order_uuid';
    }

    public function orderNumber(): string
    {
        return $this->order_number ?: 'ORD-'.$this->reference_code;
    }

    public function invoiceNumber(): string
    {
        if ($this->order_number) {
            return str_starts_with($this->order_number, 'ORD-')
                ? 'INV-'.substr($this->order_number, 4)
                : 'INV-'.$this->order_number;
        }

        return 'INV-'.$this->reference_code;
    }

    public function receiptNumber(): string
    {
        if ($this->order_number) {
            return str_starts_with($this->order_number, 'ORD-')
                ? 'RCP-'.substr($this->order_number, 4)
                : 'RCP-'.$this->order_number;
        }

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

        if (preg_match('/^(ORD|INV|RCP)-([A-F0-9]{4}-[A-F0-9]{4}-[A-F0-9]{4})$/', $value, $parts)) {
            return $query->where('reference_code', $parts[2])
                ->when($parts[1] === 'RCP', fn ($q) => $q->where('payment_status', 'paid'));
        }

        // Match custom sequential order numbers (exact, or INV-/RCP- document numbers).
        if ($value === '') {
            return $query->whereRaw('1 = 0');
        }

        $isReceipt = str_starts_with($value, 'RCP-');
        $stripped = preg_replace('/^(INV|RCP)-/', '', $value);
        $candidates = array_values(array_unique(array_filter([
            $value,
            $stripped,
            $stripped !== $value ? 'ORD-'.$stripped : null,
        ])));

        return $query->whereIn('order_number', $candidates)
            ->when($isReceipt, fn ($q) => $q->where('payment_status', 'paid'));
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

    /**
     * @return array<string, string>
     */
    public function statusLabels(): array
    {
        return $this->isStorePickup() ? self::PICKUP_STATUS_LABELS : self::STATUS_LABELS;
    }

    public function statusLabel(): string
    {
        return $this->statusLabels()[$this->statusKey()];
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
        $isPickup = $this->isStorePickup();

        return [
            $placed,
            ['label' => $isPickup ? 'Ready for Pickup' : 'Shipped', 'done' => $delivered || $this->statusKey() === 'shipped', 'date' => $dateOf('shipped')],
            ['label' => $isPickup ? 'Picked Up' : 'Delivered', 'done' => $delivered, 'date' => $dateOf('delivered')],
        ];
    }

    
}
