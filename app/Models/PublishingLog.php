<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PublishingLog extends Model
{
    protected $fillable = [
        'post_target_id', 'attempt_number', 'status', 'response_code',
        'request_summary', 'response_summary',
    ];
}
