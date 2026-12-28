<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class McpToken extends Model
{
    public const PREFIX = 'fn_mcp_';

    protected $fillable = [
        'name',
        'token_prefix',
        'token_hash',
        'scopes',
        'rate_limit_per_minute',
        'expires_at',
        'last_used_at',
        'last_used_ip',
        'revoked_at',
        'created_by',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected $casts = [
        'scopes' => 'array',
        'rate_limit_per_minute' => 'integer',
        'expires_at' => 'datetime',
        'last_used_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    /**
     * Generates a cryptographically secure bearer token and stores only its SHA-256 hash.
     *
     * @param  array<int, string>  $scopes
     * @return array{token: self, plaintext: string}
     */
    public static function issue(
        string $name,
        array $scopes,
        ?int $createdBy = null,
        ?string $expiresAt = null,
        int $rateLimit = 60
    ): array {
        $plaintext = self::PREFIX . bin2hex(random_bytes(24));
        $hash = hash('sha256', $plaintext);
        $prefix = substr($plaintext, 0, 14) . '…';

        $token = self::create([
            'name' => trim($name),
            'token_prefix' => $prefix,
            'token_hash' => $hash,
            'scopes' => array_values(array_unique($scopes)),
            'rate_limit_per_minute' => max(5, min(600, $rateLimit)),
            'expires_at' => $expiresAt ?: null,
            'created_by' => $createdBy,
        ]);

        return [
            'token' => $token,
            'plaintext' => $plaintext,
        ];
    }

    /**
     * Constant-time hash lookup for Bearer token authentication.
     */
    public static function findValidByPlaintext(?string $plaintext): ?self
    {
        if (! is_string($plaintext) || ! Str::startsWith($plaintext, self::PREFIX)) {
            return null;
        }

        $hash = hash('sha256', $plaintext);
        $record = self::where('token_hash', $hash)->first();

        if (! $record || ! hash_equals($record->token_hash, $hash)) {
            return null;
        }

        return $record->isActive() ? $record : null;
    }

    public function isActive(): bool
    {
        if ($this->revoked_at !== null) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    public function hasScope(string $scope): bool
    {
        return in_array($scope, (array) $this->scopes, true);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(McpAuditLog::class, 'mcp_token_id')->latest('id');
    }
}
