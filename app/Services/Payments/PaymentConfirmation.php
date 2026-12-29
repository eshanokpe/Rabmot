<?php

namespace App\Services\Payments;

use App\Models\PaymentModel;
use Illuminate\Support\Facades\Log;

/**
 * Settles a payment by asking Paystack what happened to it, never by trusting the browser.
 * Used by both the return-to-site callback and the webhook; whichever comes first records the
 * order and the other finds it already done.
 */
class PaymentConfirmation
{
    public function __construct(
        private PaystackClient $paystack,
        private OrderFulfilment $fulfilment,
    ) {}

    public function confirm(?string $reference): PaymentResult
    {
        $payment = $reference ? PaymentModel::where('paymentReference', $reference)->first() : null;
        if (! $payment) {
            return new PaymentResult(PaymentResult::UNKNOWN);
        }
        if ($payment->isSuccessful()) {
            return new PaymentResult(PaymentResult::ALREADY_PAID, $payment);
        }

        try {
            $transaction = $this->paystack->verify($payment->paymentReference);
        } catch (PaymentGatewayException $e) {
            return new PaymentResult(PaymentResult::UNVERIFIED, $payment);
        }

        return $this->settle($payment, $transaction);
    }

    private function settle(PaymentModel $payment, array $transaction): PaymentResult
    {
        $status = strtolower((string) ($transaction['status'] ?? ''));
        $message = $transaction['gateway_response'] ?? null;

        if ($status === 'failed' || $status === 'reversed') {
            $payment->forceFill([
                'status' => PaymentModel::STATUS_FAILED,
                'gateway_response' => $message ? mb_substr($message, 0, 255) : $status,
            ])->save();

            return new PaymentResult(PaymentResult::FAILED, $payment, $message);
        }

        if ($status !== 'success') {
            return new PaymentResult(PaymentResult::PENDING, $payment, $message);
        }

        $expectedKobo = PaystackClient::toKobo($payment->amount);
        $paidKobo = (int) ($transaction['amount'] ?? -1);
        $currency = strtoupper((string) ($transaction['currency'] ?? ''));
        $sameReference = ($transaction['reference'] ?? null) === $payment->paymentReference;

        if (! $sameReference || $paidKobo !== $expectedKobo || $currency !== config('paystack.currency', 'NGN')) {
            Log::critical('Paystack payment does not match the order', [
                'payment_id' => $payment->id,
                'reference' => $payment->paymentReference,
                'order' => $payment->orderNo,
                'expected_kobo' => $expectedKobo,
                'paid_kobo' => $paidKobo,
                'currency' => $currency,
            ]);
            $payment->forceFill(['gateway_response' => 'Amount or currency mismatch: needs review'])->save();

            return new PaymentResult(PaymentResult::MISMATCH, $payment);
        }

        $recorded = $this->fulfilment->fulfil($payment, $transaction);

        return new PaymentResult($recorded ? PaymentResult::PAID : PaymentResult::ALREADY_PAID, $payment->fresh());
    }
}
