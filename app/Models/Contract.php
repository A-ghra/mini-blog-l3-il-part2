<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contract extends Model
{
    use HasFactory;

    protected $fillable = [
        'contract_number', 'reservation_id', 'content', 'terms',
        'owner_signature', 'client_signature', 'signed_at_owner',
        'signed_at_client', 'pdf_path', 'qr_code_path', 'status',
    ];

    protected function casts(): array
    {
        return [
            'signed_at_owner' => 'datetime',
            'signed_at_client' => 'datetime',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function isFullySigned(): bool
    {
        return $this->signed_at_owner && $this->signed_at_client;
    }
}
