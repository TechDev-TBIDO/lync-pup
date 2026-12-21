<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** C-02: one row per security relevant event. Append-only by design. */
class SecurityEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['event', 'user_id', 'role', 'ip', 'user_agent', 'method', 'path', 'detail', 'created_at'];

    protected $casts = [
        'detail' => 'array',
        'created_at' => 'datetime',
    ];
}
