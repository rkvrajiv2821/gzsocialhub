<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

class MediaAsset extends Model
{
    protected $fillable = [
        'brand_id', 'post_id', 'user_id', 'path', 'jpeg_path', 'original_name',
        'mime_type', 'size', 'width', 'height',
    ];

    /** Short-lived signed link that a social platform can fetch without logging in. */
    public function publicUrl(): string
    {
        return URL::temporarySignedRoute(
            'media.public',
            now()->addMinutes(config('social.media.public_link_minutes')),
            ['media' => $this->id],
        );
    }
}
