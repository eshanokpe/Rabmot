<?php

namespace Tests\Feature\Payments;

use App\Models\Order;
use App\Models\PaymentModel;
use App\Models\ProcessHistory;
use App\Models\User;
use App\Models\WalletPayment;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Paystack checkout, callback and webhook for customers, guests and agents, against a faked
 * Paystack API. Covers that payments are verified server-side, recorded once, and charged only
 * the amount the server worked out.
 */
class PaystackPaymentTest extends TestCase
{
    use DatabaseTransactions;

    private const SECRET = 'sk_test_rabmot_feature_tests';

    private const AUTH_URL = 'https://checkout.paystack.com/test-access-code';

    /** What the faked verify endpoint reports, keyed by reference. */
    private array $verify = [];

    /** When true, the faked Paystack cannot be reached. */
    private bool $outage = false;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'paystack.secret_key' => self::SECRET,
            'paystack.base_url' => 'https://api.paystack.co',
        ]);
        Mail::fake();
        Notification::fake();

        Http::fake(function (HttpRequest $request) {
            if ($this->outage) {
                throw new ConnectionException('timed out');
            }
            if (str_contains($request->url(), '/transaction/initialize')) {
                return Http::response(['status' => true, 'message' => 'Authorization URL created', 'data' => [
                    'authorization_url' => self::AUTH_URL,
                    'access_code' => 'test-access-code',
                    'reference' => $request['reference'],
                ]]);
            }
            if (preg_match('#/transaction/verify/([^/?]+)#', $request->url(), $m)) {
                $reference = rawurldecode($m[1]);

                return Http::response(['status' => true, 'message' => 'Verification successful', 'data' => $this->verify[$reference]
                    ?? ['status' => 'abandoned', 'reference' => $reference, 'amount' => 0, 'currency' => 'NGN']]);
            }

            return Http::response(['status' => false, 'message' => 'Unexpected request'], 404);
        });
    }

    private function paidAtPaystack(PaymentModel $payment, array $overrides = []): void
    {
        $this->verify[$payment->paymentReference] = array_merge([
            'id' => 987654321,
            'status' => 'success',
            'reference' => $payment->paymentReference,
            'amount' => (int) round($payment->amount * 100),
            'currency' => 'NGN',
            'channel' => 'card',
            'gateway_response' => 'Successful',
            'paid_at' => now()->toIso8601String(),
        ], $overrides);
    }

    private function order(array $attributes): Order
    {
        return Order::create(array_merge([
            'order_number' => 'T'.random_int(100000, 999999),
            'process_id' => 'PRC-'.Str::upper(Str::random(8)),
            'product_name' => 'New Driver License',
            'product_amount' => 10000,
            'product_qty' => 1,
            'total' => 10000,
            'status' => 'pending',
        ], $attributes));
    }

    // ---- customers (dashboard checkout) ----

    public function test_customer_checkout_starts_a_paystack_payment_for_the_server_side_total()
    {
        $user = User::factory()->create();
        $order = $this->order(['user_id' => $user->id, 'user_email' => $user->email, 'userType' => 'user', 'total' => 25000.5]);

        $response = $this->actingAs($user)
            ->withSession(['checkout_amount' => ['order' => $order->order_number, 'total' => 25000.5, 'wallet' => 0]])
            ->post(route('home.payment.initiate'), [
                'orderNo' => $order->order_number, 'total' => '25,000.50', 'email' => $user->email, 'fullname' => $user->fullname,
                'process_id' => $order->process_id, 'process_type' => 'New Driver License', 'delivery_option' => 'Scan and Send to Mail',
            ]);

        $response->assertRedirect(self::AUTH_URL);
        $payment = PaymentModel::where('orderNo', $order->order_number)->sole();
        $this->assertSame(['paystack', 'user', $user->id, 25000.5, '0'],
            [$payment->gateway, $payment->payer_type, (int) $payment->payer_id, (float) $payment->amount, $payment->status]);

        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), '/transaction/initialize')
            && $r['amount'] === 2500050
            && $r['currency'] === 'NGN'
            && $r['reference'] === $payment->paymentReference
            && $r['callback_url'] === route('payment.callback')
            && $r->hasHeader('Authorization', 'Bearer '.self::SECRET));
    }

    public function test_customer_can_pay_the_wallet_reduced_total_but_not_a_made_up_one()
    {
        $user = User::factory()->create();
        $order = $this->order(['user_id' => $user->id, 'user_email' => $user->email, 'userType' => 'user', 'total' => 20000]);
        $session = ['checkout_amount' => ['order' => $order->order_number, 'total' => 20000, 'wallet' => 1500]];
        $form = ['orderNo' => $order->order_number, 'email' => $user->email, 'fullname' => $user->fullname, 'process_id' => $order->process_id, 'process_type' => 'x'];

        $this->actingAs($user)->withSession($session)->post(route('home.payment.initiate'), $form + ['total' => 18500])
            ->assertRedirect(self::AUTH_URL);
        $this->assertEquals(18500, PaymentModel::where('orderNo', $order->order_number)->value('amount'));

        $this->actingAs($user)->withSession($session)->post(route('home.payment.initiate'), $form + ['total' => 100])
            ->assertSessionHas('error');
        $this->assertSame(1, PaymentModel::where('orderNo', $order->order_number)->count());
    }

    public function test_customer_callback_records_a_verified_payment_once()
    {
        $user = User::factory()->create();
        $order = $this->order(['user_id' => $user->id, 'user_email' => $user->email, 'userType' => 'user']);
        $payment = $this->pendingPayment($order, ['payer_type' => 'user', 'payer_id' => $user->id, 'email' => $user->email]);
        $this->paidAtPaystack($payment);

        $this->actingAs($user)->get(route('payment.callback', ['reference' => $payment->paymentReference]))
            ->assertRedirect(route('home.transactionHistory'))->assertSessionHas('success');

        $payment->refresh();
        $this->assertSame(['Successful', '987654321', 'card'], [$payment->status, $payment->trans_id, $payment->channel]);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame(1, ProcessHistory::where('process_number', $order->order_number)->count());

        // Refreshing the page (or the webhook arriving too) records nothing twice.
        $this->actingAs($user)->get(route('payment.callback', ['reference' => $payment->paymentReference]))
            ->assertRedirect(route('home.transactionHistory'));
        $this->assertSame(1, ProcessHistory::where('process_number', $order->order_number)->count());
    }

    public function test_a_forged_callback_does_not_mark_anything_paid()
    {
        $user = User::factory()->create();
        $order = $this->order(['user_id' => $user->id, 'user_email' => $user->email, 'userType' => 'user']);
        $payment = $this->pendingPayment($order, ['payer_type' => 'user', 'payer_id' => $user->id]);
        // Paystack has no successful payment for this reference, whatever the URL claims.

        $this->actingAs($user)->get(route('payment.callback', ['reference' => $payment->paymentReference, 'status' => 'success', 'message' => 'Successful']))
            ->assertRedirect(route('home.cart'))->assertSessionHas('error');

        $this->assertSame('0', $payment->fresh()->status);
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(0, ProcessHistory::where('process_number', $order->order_number)->count());
    }

    public function test_failed_and_short_payments_are_not_recorded()
    {
        $user = User::factory()->create();
        $failedOrder = $this->order(['user_id' => $user->id, 'user_email' => $user->email, 'userType' => 'user']);
        $failed = $this->pendingPayment($failedOrder, ['payer_type' => 'user', 'payer_id' => $user->id]);
        $this->paidAtPaystack($failed, ['status' => 'failed', 'gateway_response' => 'Declined']);

        $this->actingAs($user)->get(route('payment.callback', ['reference' => $failed->paymentReference]))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'Declined'));
        $this->assertSame(['Failed', 'Declined'], [$failed->fresh()->status, $failed->fresh()->gateway_response]);

        $shortOrder = $this->order(['user_id' => $user->id, 'user_email' => $user->email, 'userType' => 'user']);
        $short = $this->pendingPayment($shortOrder, ['payer_type' => 'user', 'payer_id' => $user->id]);
        $this->paidAtPaystack($short, ['amount' => 100]); // paid ₦1 for a ₦10,000 order

        $this->actingAs($user)->get(route('payment.callback', ['reference' => $short->paymentReference]))->assertSessionHas('error');
        $this->assertSame('0', $short->fresh()->status);
        $this->assertSame(0, ProcessHistory::whereIn('process_number', [$failedOrder->order_number, $shortOrder->order_number])->count());
    }

    // ---- guests (homepage application forms) ----

    public function test_guest_application_is_charged_its_order_total_and_gets_an_account()
    {
        $email = 'paystack-guest-'.Str::lower(Str::random(6)).'@example.test';
        $order = $this->order(['user_email' => $email, 'userType' => 'guest', 'total' => 15750]);
        $params = ['orderNo' => $order->order_number, 'email' => $email, 'fullname' => 'Guest Payer',
            'process_id' => $order->process_id, 'process_type' => 'New Driver License'];

        $this->get(route('payment.initiate', $params + ['total' => 1]))->assertSessionHas('error');
        $this->get(route('payment.initiate', $params + ['total' => 15750]))->assertRedirect(self::AUTH_URL);

        $payment = PaymentModel::where('orderNo', $order->order_number)->sole();
        $this->assertSame(['guest', null], [$payment->payer_type, $payment->payer_id]);
        $this->paidAtPaystack($payment);

        $this->get(route('payment.callback', ['reference' => $payment->paymentReference]))
            ->assertRedirect(route('application.success', ['ref' => $order->order_number]));
        $this->assertTrue(User::where('email', $email)->exists());
        $this->assertSame('guest', ProcessHistory::where('process_number', $order->order_number)->value('userType'));
    }

    // ---- webhook ----

    public function test_webhook_needs_a_valid_signature_and_records_the_payment_once()
    {
        $email = 'paystack-hook-'.Str::lower(Str::random(6)).'@example.test';
        $order = $this->order(['user_email' => $email, 'userType' => 'guest']);
        $payment = $this->pendingPayment($order, ['payer_type' => 'guest', 'email' => $email]);
        $this->paidAtPaystack($payment);
        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => $payment->paymentReference, 'status' => 'success']]);

        $this->call('POST', route('payment.paystack.webhook'), [], [], [], $this->webhookHeaders('forged'), $body)->assertStatus(401);
        $this->assertSame('0', $payment->fresh()->status);

        $signature = hash_hmac('sha512', $body, self::SECRET);
        $this->call('POST', route('payment.paystack.webhook'), [], [], [], $this->webhookHeaders($signature), $body)->assertOk();
        $this->call('POST', route('payment.paystack.webhook'), [], [], [], $this->webhookHeaders($signature), $body)->assertOk();

        $this->assertSame('Successful', $payment->fresh()->status);
        $this->assertSame(1, ProcessHistory::where('process_number', $order->order_number)->count());
    }

    // ---- agents ----

    public function test_agent_payment_records_each_item_with_its_rebate()
    {
        $agent = $this->actingAsAgent();
        $number = 'A'.random_int(100000, 999999);
        $first = $this->order(['order_number' => $number, 'user_id' => $agent->id, 'user_email' => $agent->email, 'userType' => 'agent', 'total' => 10000]);
        $second = $this->order(['order_number' => $number, 'user_id' => $agent->id, 'user_email' => $agent->email, 'userType' => 'agent', 'total' => 5000]);

        $this->withSession(['checkout_amount' => ['order' => $number, 'total' => 15000, 'wallet' => 0]])
            ->post(route('agent.payment.initiate'), ['orderNo' => $number, 'total' => 15000, 'process_id' => $second->process_id, 'delivery_option' => 'Scan and Send to Mail'])
            ->assertRedirect(self::AUTH_URL);

        $payment = PaymentModel::where('orderNo', $number)->sole();
        $this->assertSame(['agent', $agent->id, $agent->email], [$payment->payer_type, (int) $payment->payer_id, $payment->email]);
        $this->paidAtPaystack($payment);

        $this->get(route('agent.payment.callback', ['reference' => $payment->paymentReference]))
            ->assertRedirect(route('agent.transactionHistory'))->assertSessionHas('success');

        $this->assertEqualsCanonicalizing([$first->process_id, $second->process_id],
            ProcessHistory::where('process_number', $number)->where('userType', 'agent')->pluck('process_id')->all());
        $this->assertEqualsCanonicalizing([700.0, 350.0],
            WalletPayment::where('process_number', $number)->where('user_id', $agent->id)->pluck('amount')->map(fn ($a) => (float) $a)->all());
        $this->assertSame(['paid', 'paid'], [$first->fresh()->status, $second->fresh()->status]);

        // Again: nothing is credited twice.
        $this->get(route('agent.payment.callback', ['reference' => $payment->paymentReference]));
        $this->assertSame(2, WalletPayment::where('process_number', $number)->where('user_id', $agent->id)->count());
    }

    public function test_agent_cannot_pay_a_different_amount_or_someone_elses_order()
    {
        $agent = $this->actingAsAgent();
        $mine = $this->order(['user_id' => $agent->id, 'user_email' => $agent->email, 'userType' => 'agent', 'total' => 9000]);
        $session = ['checkout_amount' => ['order' => $mine->order_number, 'total' => 9000, 'wallet' => 0]];

        $this->withSession($session)->post(route('agent.payment.initiate'), ['orderNo' => $mine->order_number, 'total' => 900])
            ->assertRedirect(route('agent.checkout'));

        $theirs = $this->order(['user_id' => $agent->id + 100000, 'userType' => 'agent', 'total' => 9000]);
        $this->withSession(['checkout_amount' => ['order' => $theirs->order_number, 'total' => 9000]])
            ->post(route('agent.payment.initiate'), ['orderNo' => $theirs->order_number, 'total' => 9000])
            ->assertRedirect(route('agent.cart'));

        $this->assertSame(0, PaymentModel::whereIn('orderNo', [$mine->order_number, $theirs->order_number])->count());
        Http::assertNothingSent();
    }

    // ---- gateway outage ----

    public function test_paystack_outage_gives_a_clear_message_and_the_webhook_asks_for_a_retry()
    {
        $this->outage = true;

        $user = User::factory()->create();
        $order = $this->order(['user_id' => $user->id, 'user_email' => $user->email, 'userType' => 'user']);
        $this->actingAs($user)
            ->withSession(['checkout_amount' => ['order' => $order->order_number, 'total' => 10000, 'wallet' => 0]])
            ->post(route('home.payment.initiate'), ['orderNo' => $order->order_number, 'total' => 10000, 'email' => $user->email, 'process_id' => $order->process_id])
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'could not start your payment'));

        $payment = $this->pendingPayment($order, ['payer_type' => 'user', 'payer_id' => $user->id]);
        $this->actingAs($user)->get(route('payment.callback', ['reference' => $payment->paymentReference]))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'confirmed automatically'));

        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => $payment->paymentReference]]);
        $this->call('POST', route('payment.paystack.webhook'), [], [], [], $this->webhookHeaders(hash_hmac('sha512', $body, self::SECRET)), $body)
            ->assertStatus(503);
        $this->assertSame('0', $payment->fresh()->status);
    }

    private function pendingPayment(Order $order, array $attributes = []): PaymentModel
    {
        return PaymentModel::create(array_merge([
            'process_id' => $order->process_id,
            'process_type' => 'New Driver License',
            'paymentReference' => 'RBM-TEST-'.Str::upper(Str::random(10)),
            'gateway' => 'paystack',
            'full_name' => 'Test Payer',
            'email' => $order->user_email ?: 'payer@example.test',
            'orderNo' => $order->order_number,
            'amount' => $order->total,
            'currency' => 'NGN',
            'status' => '0',
        ], $attributes));
    }

    private function webhookHeaders(string $signature): array
    {
        return ['CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYSTACK_SIGNATURE' => $signature, 'HTTP_ACCEPT' => 'application/json'];
    }
}
