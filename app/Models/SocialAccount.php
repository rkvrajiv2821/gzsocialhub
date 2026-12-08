<?php

namespace App\Models;

use App\Enums\Platform;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SocialAccount extends Model
{
    public const CONNECTED = 'connected';

    public const DISCONNECTED = 'disconnected';

    public const ERROR = 'error';

    protected $fillable = [
        'brand_id', 'platform', 'account_name', 'platform_account_id', 'access_token',
        'refresh_token', 'token_expires_at', 'granted_scopes', 'connection_status',
        'meta', 'last_checked_at',
    ];

    protected $hidden = ['access_token', 'refresh_token'];

    protected function casts(): array
    {
        return [
            'platform' => Platform::class,
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'last_checked_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function targets(): HasMany
    {
        return $this->hasMany(PostTarget::class);
    }

    public function isUsable(): bool
    {
        return $this->connection_status === self::CONNECTED
            && $this->access_token !== null
            && ($this->token_expires_at === null || $this->token_expires_at->isFuture());
    }
}
