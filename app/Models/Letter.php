<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Letter extends Model
{
    protected $fillable = [
        'user_id',
        'session_token',
        'is_temporary',
        'expires_at',
        'title',
        'subject',
        'recipient_name',
        'recipient_email',
        'recipient_company',
        'recipient_address',
        'body_html',
        'sign_off',
        'writer_name',
        'writer_position',
        'status',
        'pdf_path',
        'letterhead_asset_id',
        'logo_asset_id',
        'signature_asset_id',
        'salutation',
        'letter_date',
    ];

    protected $casts = [
        'letter_date' => 'date',
        'is_temporary' => 'boolean',
        'expires_at' => 'datetime',
    ];

    public function letterheadAsset()
    {
        return $this->belongsTo(Asset::class, 'letterhead_asset_id');
    }

    public function logoAsset()
    {
        return $this->belongsTo(Asset::class, 'logo_asset_id');
    }

    public function signatureAsset()
    {
        return $this->belongsTo(Asset::class, 'signature_asset_id');
    }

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