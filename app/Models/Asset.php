<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Asset extends Model
{
    protected $fillable = [
        'user_id',
        'session_token',
        'is_temporary',
        'expires_at',
        'name',
        'type',
        'file_path',
        'original_name',
        'mime_type',
        'size_bytes',
        'canvas_width',
        'canvas_height',
        'original_width',
        'original_height',
        'content_x',
        'content_y',
        'content_width',
        'content_height',
    ];

    protected $casts = [
        'is_temporary' => 'boolean',
        'expires_at' => 'datetime',
    ];

    public function scopePermanent(Builder $query): Builder
    {
        return $query->where('is_temporary', false);
    }

    public function scopeTemporary(Builder $query): Builder
    {
        return $query->where('is_temporary', true);
    }

    public function scopeNotExpired(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->whereNull('expires_at')
                ->orWhere('expires_at', '>', now());
        });
    }

    public function scopeOwnedByUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeOwnedBySession(Builder $query, string $sessionToken): Builder
    {
        return $query->where('session_token', $sessionToken);
    }
}