<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One payment attempt at the gateway (now Paystack). status is "0" while waiting, "Successful"
 * once the gateway has confirmed it, or "Failed". amount is the money charged; wallet_amount is
 * customer wallet credit used on top of it (the order's value is the two together).
 */
class PaymentModel extends Model
{
    use HasFactory;

    public const STATUS_PENDING = '0';
    public const STATUS_SUCCESSFUL = 'Successful';
    public const STATUS_FAILED = 'Failed';

    public const GATEWAY_PAYSTACK = 'paystack';
    /** Paid entirely from the customer's wallet; Paystack was not involved. */
    public const GATEWAY_WALLET = 'wallet';

    public const PAYER_USER = 'user';
    public const PAYER_GUEST = 'guest';
    public const PAYER_AGENT = 'agent';

    protected $fillable = [
        'process_id',
        'process_type',
        'paymentReference',
        'gateway',
        'payer_type',
        'payer_id',
        'owner_id',
        'userType',
        'full_name',
        'email',
        'location',
        'lagos_address',
        'address',
        'delivery_option',
        'scan_email',
        'orderNo',
        'amount',
        'wallet_amount',
        'wallet_shortfall',
        'currency',
        'trans_id',
        'channel',
        'gateway_response',
        'status',
        'paid_at',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
    ];

    public function isSuccessful(): bool
    {
        return $this->status === self::STATUS_SUCCESSFUL;
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }
}
