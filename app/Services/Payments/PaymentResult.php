<?php

namespace App\Services\Payments;

use App\Models\PaymentModel;

/** What happened when a payment was checked with the gateway. */
final class PaymentResult
{
    /** Confirmed and recorded now. */
    public const PAID = 'paid';

    /** Confirmed earlier (by the callback or the webhook); nothing more to do. */
    public const ALREADY_PAID = 'already_paid';

    /** The gateway says the payment did not go through. */
    public const FAILED = 'failed';

    /** Not finished at the gateway yet (abandoned, pending, ...). */
    public const PENDING = 'pending';

    /** Paid, but not for the amount or currency we asked for; needs a person to look at it. */
    public const MISMATCH = 'mismatch';

    /** We could not ask the gateway (network, outage); the webhook will settle it later. */
    public const UNVERIFIED = 'unverified';

    /** No payment of ours has this reference. */
    public const UNKNOWN = 'unknown';

    public function __construct(
        public readonly string $status,
        public readonly ?PaymentModel $payment = null,
        public readonly ?string $gatewayMessage = null,
    ) {}

    public function isPaid(): bool
    {
        return in_array($this->status, [self::PAID, self::ALREADY_PAID], true);
    }

    /** A message for the person who paid. */
    public function customerMessage(): string
    {
        return match ($this->status) {
            self::PAID, self::ALREADY_PAID => 'Payment received. Thank you! Your application is now being processed.',
            self::FAILED => 'Your payment was not successful'.($this->gatewayMessage ? ': '.rtrim($this->gatewayMessage, '.').'.' : '.').' You have not been charged. Please try again.',
            self::PENDING => 'Your payment was not completed. You can try again whenever you are ready.',
            self::MISMATCH => 'We received your payment but could not match it to your order. Our team has been alerted and will contact you shortly.',
            self::UNVERIFIED => 'We could not confirm your payment yet. If you were charged, it will be confirmed automatically within a few minutes and you will receive an email.',
            default => 'We could not find this payment. If you were charged, please contact support with your payment reference.',
        };
    }
}
