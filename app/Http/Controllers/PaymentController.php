<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use App\Models\PaymentModel;
use App\Models\NewDriverLicense;
use App\Models\VehicleRegistration;
use App\Models\ChangeOfOwnership;
use App\Models\InternationalDriverLicense;
use App\Models\DealerPlateNumber;
use App\Models\VehiclePaperRenewal;
use App\Services\Payments\PaymentConfirmation;
use App\Services\Payments\PaymentGatewayException;
use App\Services\Payments\PaystackClient;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Cart;
use Mail;
use App\Mail\InvoiceMail;
use Carbon\Carbon;

/**
 * Customer and guest payments through Paystack: the dashboard cart checkout (POST) and the
 * homepage application forms (GET, redirected here by the Livewire forms).
 */
class PaymentController extends Controller
{
    public function initiatePayment(Request $request, PaystackClient $paystack)
    {
        // Get data from request OR session (works for both GET and POST)
        $orderNo         = $request->input('orderNo')       ?? session('orderNo');
        $total           = $request->input('total')         ?? session('total');
        $fullname        = $request->input('fullname')      ?? session('fullname');
        $email           = $request->input('email')         ?? session('email');
        $process_id      = $request->input('process_id')    ?? session('process_id');
        $process_type    = $request->input('process_type')  ?? session('process_type');
        $address         = $request->input('address')       ?? session('address');
        $delivery_option = $request->input('delivery_option') ?? session('delivery_option');
        $scan_email      = $request->input('scan_email')    ?? session('scan_email');
        $location        = $request->input('location')      ?? session('location');
        $lagos_address   = $request->input('lagos_address') ?? session('lagos_address');

        // Validate required fields
        if (!$orderNo || !$email || !$process_id || !$total) {
            // Back to the checkout page, which can show this message (the home page can't).
            return redirect()->back()->with('error', 'Some payment details are missing. Please review your order and try again.');
        }

        // The amount comes from the server's own figures, never from the form.
        $amount = $this->chargeableAmount((string) $orderNo, $process_id, $total);
        if ($amount === null) {
            Log::warning('Payment refused: amount does not match the order', ['order' => $orderNo, 'posted_total' => $total]);
            return redirect()->back()->with('error', 'Your order total has changed. Please review your order and try again.');
        }
        if ($amount <= 0) {
            return redirect()->back()->with('error', 'There is nothing to pay for this order.');
        }

        $reference = PaystackClient::newReference();
        $payerType = Auth::check() ? PaymentModel::PAYER_USER : PaymentModel::PAYER_GUEST;
        $returnUrl = url()->previous();

        try {
            $checkout = $paystack->initialize($email, $amount, $reference, route('payment.callback'), [
                'order_no' => $orderNo,
                'process_id' => $process_id,
                'process_type' => $process_type,
                'payer_type' => $payerType,
                // Paystack's "Cancel payment" link brings the customer back to where they paid from.
                'cancel_action' => $returnUrl,
            ]);
        } catch (PaymentGatewayException $e) {
            return redirect()->back()->with('error', 'We could not start your payment right now. Please try again in a few minutes.');
        }

        PaymentModel::create([
            'process_id'        => $process_id,
            'process_type'      => $process_type,
            'paymentReference'  => $reference,
            'gateway'           => 'paystack',
            'payer_type'        => $payerType,
            'payer_id'          => Auth::id(),
            'full_name'         => $fullname,
            'email'             => $email,
            'orderNo'           => $orderNo,
            'address'           => $address ?? '',
            'location'          => $location ?? '',
            'scan_email'        => $scan_email ?? '',
            'lagos_address'     => $lagos_address ?? '',
            'delivery_option'   => $delivery_option ?? '',
            'amount'            => $amount,
            'currency'          => config('paystack.currency', 'NGN'),
            'status'            => PaymentModel::STATUS_PENDING,
        ]);
        session(['payment_return_url' => $returnUrl]);

        // Get phone safely (only if logged in)
        $phone = Auth::check() ? Auth::user()->phone : '';

        // Send invoice email
        try {
            $invoiceDate = Carbon::now()->format('dm');
            $invoiceCount = PaymentModel::whereDate('created_at', Carbon::today())->count();
            $invoiceNumber = $invoiceDate . str_pad($invoiceCount, 3, '0', STR_PAD_LEFT);

            // Find the application by its process ID. Matching on the service name
            // failed because checkout and the homepage forms name services differently.
            $application = \App\Support\ProcessTypeRecords::findByProcessId($process_id);

            // Dashboard checkouts invoice every item in the cart; the homepage forms
            // pay for a single application.
            $invoiceItems = Cart::count() > 0
                ? Cart::content()
                : collect([(object)[
                    'name'     => $process_type,
                    'price'    => $amount,
                    'subtotal' => $amount,
                    'model'    => $application,
                ]]);

            Mail::to($email)->send(new InvoiceMail(
                $orderNo,
                $fullname,
                $email,
                $phone,
                [],
                $invoiceItems,
                $amount,
                $invoiceNumber,
                Carbon::now()->format('M d, Y'),
                $application
            ));
        } catch (\Throwable $e) {
            Log::warning('Invoice email failed: ' . $e->getMessage());
        }

        return redirect()->away($checkout['authorization_url']);
    }

    /** Paystack sends the customer back here with ?reference=...; the payment is checked with Paystack itself. */
    public function handleGatewayCallback(Request $request, PaymentConfirmation $confirmation)
    {
        $result = $confirmation->confirm($request->query('reference') ?? $request->query('trxref'));
        $message = $result->customerMessage();

        if ($result->isPaid()) {
            session()->forget(['checkout_amount', 'payment_return_url']);
            if (Auth::check()) {
                Cart::destroy();
                return redirect()->route('home.transactionHistory')->with('success', $message);
            }
            return redirect()->route('application.success', ['ref' => $result->payment->orderNo])->with('success', $message);
        }

        if (Auth::check()) {
            return redirect()->route('home.cart')->with('error', $message);
        }
        return redirect(session('payment_return_url') ?: route('home'))->with('error', $message);
    }

    /**
     * What to charge for this order, from the server's own figures: the total the checkout page
     * showed (or that total less the customer's wallet balance, if they ticked "use wallet"), or
     * for a homepage application the order it created. Null if the submitted total matches none.
     */
    private function chargeableAmount(string $orderNo, ?string $processId, $submittedTotal): ?float
    {
        $submitted = (float) str_replace(',', '', (string) $submittedTotal);
        $checkout = session('checkout_amount');

        if (is_array($checkout) && (string) ($checkout['order'] ?? '') === $orderNo) {
            $allowed = [(float) $checkout['total'], max(0, (float) $checkout['total'] - (float) ($checkout['wallet'] ?? 0))];
        } else {
            $orderTotal = Order::where('order_number', $orderNo)->where('process_id', $processId)->value('total');
            if ($orderTotal === null) {
                return null;
            }
            $allowed = [(float) $orderTotal];
        }

        foreach ($allowed as $amount) {
            if (abs($amount - $submitted) < 0.01) {
                return round($amount, 2);
            }
        }

        return null;
    }

    /**
     * Display payment success page
     */
    public function success(Request $request)
    {
        $orderNo = $request->query('ref');
        
        // Find the order
        $order = Order::where('order_number', $orderNo)->first();
        
        if (!$order) {
            return redirect()->route('home')->with('error', 'Order not found.');
        }
        
        // ✅ Get application details based on service type
        $application = null;
        if ($order->process_id) {
            $payment = PaymentModel::where('process_id', $order->process_id)->first();
            $processType = $payment->process_type ?? '';

            $application = match(true) {
                $processType === 'New Driver License'                       => NewDriverLicense::where('process_id', $order->process_id)->first(),
                $processType === 'New Vehicle Registration (Lagos)'         => VehicleRegistration::where('process_id', $order->process_id)->first(),
                $processType === 'Change of Ownership & Re-Registration'    => ChangeOfOwnership::where('process_id', $order->process_id)->first(),
                $processType === "International Driver's License"           => InternationalDriverLicense::where('process_id', $order->process_id)->first(),
                $processType === "Dealer's Plate Number"                    => DealerPlateNumber::where('process_id', $order->process_id)->first(),
                $processType === 'Vehicle Papers Renewal'                   => VehiclePaperRenewal::where('process_id', $order->process_id)->first(),
                default => null
            };
        }

        return view('frontend.pages.products.application-success', [
            'order'       => $order,
            'application' => $application,
            'reference'   => $order->order_number,
        ]);
    }
}
