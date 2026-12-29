<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notifications extends Model
{
    use HasFactory;

    /** The payer's own notice of a payment. */
    public const TYPE_PAYMENT = 'payment';
    /** The admin team's notice of the same payment (userType 'admin', no user_id). */
    public const TYPE_PAYMENT_RECEIVED = 'payment_received';

    protected $fillable = [
        'user_id',
        'user_email',
        'fullname',
        'userType',
        'type',
        'title',
        'message',
        'read_at',
        // Vehicle expiry-specific columns
        'vehicle_id',
        'document_field',
        'days_threshold',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    // ─── Relationships ───────────────────────────────────────────

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle()
    {
        return $this->belongsTo(AddVehicleRenewal::class, 'vehicle_id');
    }

    // ─── Scopes ──────────────────────────────────────────────────

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    public function scopeRead($query)
    {
        return $query->whereNotNull('read_at');
    }

    /** Customers and agents are numbered separately, so an id alone could match either. */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId)->where('userType', 'user');
    }

    public function scopeForAgent($query, int $agentId)
    {
        return $query->where('user_id', $agentId)->where('userType', 'agent');
    }

    /** Admins see everything except payers' own payment notices; they get their own copy of those. */
    public function scopeForAdmin($query)
    {
        return $query->where(fn ($q) => $q->whereNull('type')->orWhere('type', '!=', self::TYPE_PAYMENT));
    }

    // ─── Helpers ─────────────────────────────────────────────────

    public function markAsRead(): void
    {
        if (is_null($this->read_at)) {
            $this->update(['read_at' => now()]);
        }
    }

    public function getIsReadAttribute(): bool
    {
        return ! is_null($this->read_at);
    }
}
