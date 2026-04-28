<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaitlistEntry extends Model
{
    use HasFactory;

    public const STATUS_WAITING  = 'waiting';
    public const STATUS_OFFERED  = 'offered';
    public const STATUS_EXPIRED  = 'expired';
    public const STATUS_CLAIMED  = 'claimed';
    public const STATUS_DECLINED = 'declined';
    public const STATUS_LEFT     = 'left';

    public const ACTIVE_STATUSES = [
        self::STATUS_WAITING,
        self::STATUS_OFFERED,
    ];

    public const TERMINAL_STATUSES = [
        self::STATUS_EXPIRED,
        self::STATUS_CLAIMED,
        self::STATUS_DECLINED,
        self::STATUS_LEFT,
    ];

    protected $fillable = [
        'slot_id',
        'patient_id',
        'status',
        'position',
        'offered_at',
        'offer_expires_at',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'offered_at'       => 'datetime',
            'offer_expires_at' => 'datetime',
            'responded_at'     => 'datetime',
        ];
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(AppointmentSlot::class, 'slot_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    public function isOfferExpired(): bool
    {
        return $this->status === self::STATUS_OFFERED
            && $this->offer_expires_at !== null
            && $this->offer_expires_at->isPast();
    }
}
