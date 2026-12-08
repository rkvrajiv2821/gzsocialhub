<?php

namespace App\Models;

use App\Enums\TargetStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PostTarget extends Model
{
    protected $fillable = [
        'post_id', 'social_account_id', 'media_asset_id', 'platform_caption', 'status',
        'scheduled_at', 'claimed_at', 'published_at', 'platform_post_id',
        'platform_container_id', 'idempotency_key', 'attempts', 'last_error',
    ];

    protected $attributes = ['status' => 'pending', 'attempts' => 0];

    protected function casts(): array
    {
        return [
            'status' => TargetStatus::class,
            'scheduled_at' => 'datetime',
            'claimed_at' => 'datetime',
            'published_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PostTarget $target) {
            $target->idempotency_key ??= (string) Str::uuid();
        });
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class, 'social_account_id');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PublishingLog::class)->latest('id');
    }
}
