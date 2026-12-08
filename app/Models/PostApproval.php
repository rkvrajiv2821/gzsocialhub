<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostApproval extends Model
{
    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    protected $fillable = ['post_id', 'user_id', 'content_version', 'decision', 'comments', 'decided_at'];

    protected function casts(): array
    {
        return ['content_version' => 'integer', 'decided_at' => 'datetime'];
    }
}
