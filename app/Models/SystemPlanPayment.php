<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemPlanPayment extends Model
{
    public const STATUSES = [
        'paid' => 'Paid',
        'pending' => 'Pending',
        'partial' => 'Partial',
        'failed' => 'Failed',
        'refunded' => 'Refunded',
    ];

    public const METHODS = [
        'Bank Transfer',
        'Card',
        'Cash',
        'Online Gateway',
        'Other',
    ];

    protected $fillable = [
        'system_plan_id',
        'amount',
        'currency_code',
        'period_start',
        'period_end',
        'paid_at',
        'status',
        'payment_method',
        'reference',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'period_start' => 'date',
        'period_end' => 'date',
        'paid_at' => 'date',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SystemPlan::class, 'system_plan_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
