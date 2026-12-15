<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class Agent extends Authenticatable
{
    use Notifiable;

    use HasFactory;
    use SoftDeletes;
    protected $fillable = [
        'username',
        'email',
        'email_token',
        'fullname',
        'phone_no' ,
        'password',
        'location',
        'gender',
        'profile_image',
        'status',
        'userType',
        'approval_status',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'means_of_identification_type',
        'means_of_identification',
        'passport_photograph',
        'referral_code',
        'referred_by',
        'commission_override_rate',
        'commission_tier_id',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    public function approvedBy()
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }

    public function commissionTier()
    {
        return $this->belongsTo(AgentCommissionTier::class, 'commission_tier_id');
    }

    public static function generateReferralCode(): string
    {
        do {
            $code = 'RABMOTAG' . strtoupper(Str::random(6));
        } while (self::where('referral_code', $code)->exists());

        return $code;
    }

    /**
     * One status for an agent, combining the application decision (approval_status) with
     * account access (status): Pending Approval, Rejected, Active or Suspended.
     * Keys are what the agent list's ?status= filter accepts.
     */
    public const STATUS_LABELS = [
        'pending' => 'Pending Approval',
        'rejected' => 'Rejected',
        'active' => 'Active',
        'suspended' => 'Suspended',
    ];

    public const STATUS_BADGES = [
        'pending' => 'text-bg-warning',
        'rejected' => 'text-bg-danger',
        'active' => 'text-bg-success',
        'suspended' => 'text-bg-secondary',
    ];

    /** pending | rejected | active | suspended */
    public function getStatusKeyAttribute(): string
    {
        if ($this->approval_status === 'rejected') {
            return 'rejected';
        }
        if ($this->approval_status !== 'approved') {
            return 'pending';
        }

        return $this->status === 'active' ? 'active' : 'suspended';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status_key];
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return self::STATUS_BADGES[$this->status_key];
    }

    /** Filter by the combined status key (also accepts the old raw value "disable"). */
    public function scopeWithStatusKey($query, ?string $key)
    {
        return match ($key) {
            'pending' => $query->where(fn ($q) => $q->whereNull('approval_status')->orWhereNotIn('approval_status', ['approved', 'rejected'])),
            'rejected' => $query->where('approval_status', 'rejected'),
            'active' => $query->where('approval_status', 'approved')->where('status', 'active'),
            'suspended', 'disable' => $query->where('approval_status', 'approved')->where('status', '!=', 'active'),
            default => $query,
        };
    }
}
 