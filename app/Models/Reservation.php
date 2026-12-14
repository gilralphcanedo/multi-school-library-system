<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $user_id
 * @property int $book_id
 * @property string $status
 * @property CarbonInterface|null $requested_at
 * @property int|null $reviewed_by
 * @property CarbonInterface|null $reviewed_at
 * @property int|null $allocated_copy_id
 * @property CarbonInterface|null $pickup_expires_at
 */
class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'user_id',
        'book_id',
        'status',
        'requested_at',
        'reviewed_by',
        'reviewed_at',
        'allocated_copy_id',
        'pickup_expires_at',
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_READY_FOR_PICKUP = 'ready_for_pickup';
    public const STATUS_FULFILLED = 'fulfilled';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRED = 'expired';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_READY_FOR_PICKUP,
        self::STATUS_FULFILLED,
        self::STATUS_REJECTED,
        self::STATUS_CANCELLED,
        self::STATUS_EXPIRED,
    ];

    public const ACTIVE_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_READY_FOR_PICKUP,
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'pickup_expires_at' => 'datetime',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function allocatedCopy(): BelongsTo
    {
        return $this->belongsTo(
            BookCopy::class,
            'allocated_copy_id'
        );
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopeReadyForPickup($query)
    {
        return $query->where(
            'status',
            self::STATUS_READY_FOR_PICKUP
        );
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isReadyForPickup(): bool
    {
        return $this->status === self::STATUS_READY_FOR_PICKUP;
    }

    public function isCancellable(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    public function isRejectable(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_APPROVED], true);
    }

    public function isFulfilled(): bool
    {
        return $this->status === self::STATUS_FULFILLED;
    }
}
