<?php

namespace App\Models;

use App\Enums\PostStatus;
use App\Enums\TargetStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Post extends Model
{
    protected $fillable = [
        'brand_id', 'user_id', 'title', 'common_caption', 'hashtags',
        'destination_url', 'status', 'content_version', 'submitted_at',
    ];

    protected $attributes = ['status' => 'draft', 'content_version' => 1];

    protected function casts(): array
    {
        return [
            'status' => PostStatus::class,
            'content_version' => 'integer',
            'submitted_at' => 'datetime',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function media(): HasOne
    {
        return $this->hasOne(MediaAsset::class)->latestOfMany();
    }

    public function mediaAssets(): HasMany
    {
        return $this->hasMany(MediaAsset::class);
    }

    public function targets(): HasMany
    {
        return $this->hasMany(PostTarget::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(PostApproval::class)->latest('id');
    }

    /** True only when the latest decision for the current content version is "approved". */
    public function hasCurrentApproval(): bool
    {
        return $this->approvals()
            ->where('content_version', $this->content_version)
            ->first()?->decision === PostApproval::APPROVED;
    }

    /** Content is frozen once anything has, or may have, reached a platform. */
    public function isEditable(): bool
    {
        return ! $this->targets()->whereIn('status', [
            TargetStatus::Publishing,
            TargetStatus::Published,
            TargetStatus::NeedsReconciliation,
        ])->exists();
    }
}
