<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Mail\InvoiceMail;
use App\Models\Order;
use App\Models\PaymentModel;
use App\Services\Payments\PaymentConfirmation;
use App\Services\Payments\PaymentGatewayException;
use App\Services\Payments\PaystackClient;
use Carbon\Carbon;
use Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Agent cart payments through Paystack. The order is recorded (queue entries, rebate, referral
 * commission) by OrderFulfilment once Paystack confirms the payment, from the callback here or
 * from the webhook if the agent never comes back to the site.
 */
class PaymentController extends Controller
{
    public function initiatePayment(Request $request, PaystackClient $paystack)
    {
        $agent = Auth::guard('agent')->user();
        $orderNo = (string) $request->input('orderNo');

        $items = Order::where('order_number', $orderNo)
            ->where('userType', 'agent')
            ->where('user_id', $agent->id)
            ->get();
        if ($orderNo === '' || $items->isEmpty()) {
            return redirect()->route('agent.cart')->with('error', 'We could not find this order. Please review your cart and check out again.');
        }

        // The amount comes from the checkout page's own figure (cart total, or promo total), never the form.
        $checkout = session('checkout_amount');
        $submitted = (float) str_replace(',', '', (string) $request->input('total'));
        if (!is_array($checkout) || (string) ($checkout['order'] ?? '') !== $orderNo || abs((float) $checkout['total'] - $submitted) >= 0.01) {
            Log::warning('Agent payment refused: amount does not match the checkout', ['agent_id' => $agent->id, 'order' => $orderNo, 'posted_total' => $request->input('total')]);
            return redirect()->route('agent.checkout')->with('error', 'Your order total has changed. Please review your order and try again.');
        }
        $amount = round((float) $checkout['total'], 2);
        if ($amount <= 0) {
            return redirect()->route('agent.cart')->with('error', 'There is nothing to pay for this order.');
        }

        $reference = PaystackClient::newReference();
        try {
            $payment = $paystack->initialize($agent->email, $amount, $reference, route('agent.payment.callback'), [
                'order_no' => $orderNo,
                'payer_type' => PaymentModel::PAYER_AGENT,
                'agent_id' => $agent->id,
                'cancel_action' => route('agent.cart'),
            ]);
        } catch (PaymentGatewayException $e) {
            return redirect()->route('agent.cart')->with('error', 'We could not start your payment right now. Please try again in a few minutes.');
        }

        PaymentModel::create([
            'process_id' => $request->input('process_id'),
            'process_type' => $request->input('process_type'),
            'paymentReference' => $reference,
            'gateway' => 'paystack',
            'payer_type' => PaymentModel::PAYER_AGENT,
            'payer_id' => $agent->id,
            'full_name' => $agent->fullname,
            'email' => $agent->email,
            'orderNo' => $orderNo,
            'address' => $request->input('address'),
            'location' => $request->input('location'),
            'scan_email' => $request->input('scan_email'),
            'lagos_address' => $request->input('lagos_address'),
            'delivery_option' => $request->input('delivery_option'),
            'amount' => $amount,
            'currency' => config('paystack.currency', 'NGN'),
            'status' => PaymentModel::STATUS_PENDING,
        ]);

        $this->sendInvoice($agent, $orderNo, $items, $amount, $request->input('process_id'));

        return redirect()->away($payment['authorization_url']);
    }

    /** Paystack sends the agent back here with ?reference=...; the payment is checked with Paystack itself. */
    public function handleGatewayCallback(Request $request, PaymentConfirmation $confirmation)
    {
        $result = $confirmation->confirm($request->query('reference') ?? $request->query('trxref'));
        $agent = Auth::guard('agent')->user();

        // Only the agent who paid may see this payment's outcome.
        if ($result->payment && ((int) $result->payment->payer_id !== (int) $agent->id || $result->payment->payer_type !== PaymentModel::PAYER_AGENT)) {
            return redirect()->route('agent.cart')->with('error', 'This payment does not belong to your account.');
        }

        if ($result->isPaid()) {
            Cart::destroy();
            session()->forget('checkout_amount');
            return redirect()->route('agent.transactionHistory')->with('success', $result->customerMessage());
        }

        return redirect()->route('agent.cart')->with('error', $result->customerMessage());
    }

    private function sendInvoice($agent, string $orderNo, $items, float $amount, ?string $processId): void
    {
        try {
            $invoiceNumber = Carbon::now()->format('dm')
                . str_pad(PaymentModel::whereDate('created_at', Carbon::today())->count(), 3, '0', STR_PAD_LEFT);

            Mail::to($agent->email)->send(new InvoiceMail(
                $orderNo,
                $agent->fullname,
                $agent->email,
                $agent->phone,
                $items,
                Cart::content(),
                $amount,
                $invoiceNumber,
                Carbon::now()->format('M d, Y'),
                \App\Support\ProcessTypeRecords::findByProcessId($processId),
            ));
        } catch (\Throwable $e) {
            Log::warning('Agent invoice email failed', ['agent_id' => $agent->id, 'order' => $orderNo, 'error' => $e->getMessage()]);
        }
    }
}
