<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class McpAuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'mcp_token_id',
        'token_name',
        'method',
        'tool_name',
        'scope',
        'status',
        'http_status',
        'ip_address',
        'duration_ms',
        'error_message',
        'created_at',
    ];

    protected $casts = [
        'http_status' => 'integer',
        'duration_ms' => 'integer',
        'created_at' => 'datetime',
    ];

    public function token(): BelongsTo
    {
        return $this->belongsTo(McpToken::class, 'mcp_token_id');
    }
}
