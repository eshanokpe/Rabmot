<?php

namespace App\Http\Controllers;

use App\Services\Payments\PaymentConfirmation;
use App\Services\Payments\PaymentResult;
use App\Services\Payments\PaystackClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Paystack's server-to-server notice of a payment. Records the order when the customer or agent
 * closed the page before coming back to the site. The body's signature is checked, and the payment
 * is still re-checked with Paystack's verify API before anything is recorded.
 * Set in the Paystack dashboard as  {APP_URL}/payment/paystack/webhook.
 */
class PaystackWebhookController extends Controller
{
    public function __invoke(Request $request, PaystackClient $paystack, PaymentConfirmation $confirmation)
    {
        if (! $paystack->isValidWebhookSignature($request->getContent(), $request->header('x-paystack-signature'))) {
            Log::warning('Paystack webhook rejected: bad signature', ['ip' => $request->ip()]);

            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $event = $request->input('event');
        $reference = $request->input('data.reference');

        if ($event === 'charge.success' && $reference) {
            $result = $confirmation->confirm($reference);
            Log::info('Paystack webhook handled', ['reference' => $reference, 'result' => $result->status]);

            // Ask Paystack to try again later if we could not check the payment just now.
            if ($result->status === PaymentResult::UNVERIFIED) {
                return response()->json(['message' => 'Could not verify yet.'], 503);
            }
        }

        // Every other event, and every settled payment: acknowledge so Paystack stops retrying.
        return response()->json(['message' => 'OK']);
    }
}
