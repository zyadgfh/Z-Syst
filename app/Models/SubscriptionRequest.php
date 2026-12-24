<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A signup that is waiting for its payment to be verified.
 *
 * Deliberately NOT tenant-scoped and deliberately without a business_id: the
 * row exists precisely because no business exists yet. Approval is what turns
 * it into a business + an app_users row (see
 * App\Http\Controllers\Admin\SubscriptionRequestController::approve()).
 */
class SubscriptionRequest extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $table = 'subscription_requests';

    protected $fillable = [
        'auth_user_id',
        'email',
        'pharmacy_name',
        'phone',
        'branches',
        'status',
        'proof_path',
        'notes',
        'decided_at',
        'decided_by',
    ];

    protected $casts = [
        'branches' => 'integer',
        'decided_at' => 'datetime',
    ];

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public static function latestFor(string $authUserId): ?self
    {
        return static::query()
            ->where('auth_user_id', $authUserId)
            ->latest('id')
            ->first();
    }
}
