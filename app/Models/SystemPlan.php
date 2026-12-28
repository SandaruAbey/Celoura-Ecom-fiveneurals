<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SystemPlan extends Model
{
    public const BILLING_CYCLES = [
        'monthly' => 'Monthly',
        'quarterly' => 'Quarterly',
        'yearly' => 'Yearly',
        'custom' => 'Custom period',
    ];

    public const PAYMENT_STATUSES = [
        'paid' => 'Paid',
        'pending' => 'Pending',
        'overdue' => 'Overdue',
        'suspended' => 'Suspended',
    ];

    protected $fillable = [
        'plan_name',
        'plan_price',
        'billing_cycle',
        'cycle_start_date',
        'cycle_end_date',
        'max_users_monthly',
        'max_users_total',
        'max_products_monthly',
        'max_products_total',
        'feature_flags',
        'mcp_allowed_scopes',
        'mcp_client_scopes',
        'payment_status',
        'last_paid_at',
        'last_paid_amount',
        'next_due_date',
        'payment_reference',
        'payment_notes',
        'is_suspended',
        'suspension_message',
        'updated_by',
    ];

    protected $casts = [
        'plan_price' => 'decimal:2',
        'last_paid_amount' => 'decimal:2',
        'cycle_start_date' => 'date',
        'cycle_end_date' => 'date',
        'next_due_date' => 'date',
        'last_paid_at' => 'datetime',
        'max_users_monthly' => 'integer',
        'max_users_total' => 'integer',
        'max_products_monthly' => 'integer',
        'max_products_total' => 'integer',
        'feature_flags' => 'array',
        'mcp_allowed_scopes' => 'array',
        'mcp_client_scopes' => 'array',
        'is_suspended' => 'boolean',
    ];

    public function payments(): HasMany
    {
        return $this->hasMany(SystemPlanPayment::class)->latest('paid_at')->latest('id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
