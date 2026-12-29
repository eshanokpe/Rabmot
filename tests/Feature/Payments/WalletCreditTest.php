<?php

namespace Tests\Feature\Payments;

use App\Models\NewDriverLicense;
use App\Models\Order;
use App\Models\PaymentModel;
use App\Models\ProcessHistory;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Payments\CustomerWallet;
use App\Services\Payments\OrderFulfilment;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Customer wallet credit at checkout: worked out by the server and debited once per paid order. */
class WalletCreditTest extends TestCase
{
    use DatabaseTransactions;

    private const SECRET = 'sk_test_rabmot_wallet_tests';

    private const AUTH_URL = 'https://checkout.paystack.com/test-access-code';

    /** What Paystack's verify endpoint says about every payment. */
    private string $paystackStatus = 'success';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config(['paystack.secret_key' => self::SECRET, 'paystack.base_url' => 'https://api.paystack.co']);
        Mail::fake();
        Notification::fake();
        Http::fake(function (HttpRequest $request) {
            if (str_contains($request->url(), '/transaction/initialize')) {
                return Http::response(['status' => true, 'data' => ['authorization_url' => self::AUTH_URL, 'reference' => $request['reference']]]);
            }
            $reference = rawurldecode(basename($request->url()));

            return Http::response(['status' => true, 'data' => [
                'id' => 1, 'status' => $this->paystackStatus, 'reference' => $reference, 'currency' => 'NGN',
                'amount' => (int) round(PaymentModel::where('paymentReference', $reference)->value('amount') * 100),
            ]]);
        });

        $this->user = User::factory()->create();
    }

    public function test_part_payment_debits_the_wallet_once_and_only_when_confirmed()
    {
        $this->user->addToWallet(100);
        $order = $this->order(20000);

        $this->pay($order, 19900, true)->assertRedirect(self::AUTH_URL);

        $payment = PaymentModel::where('orderNo', $order->order_number)->sole();
        $this->assertEquals([19900, 100], [$payment->amount, $payment->wallet_amount]);
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), '/initialize') && $r['amount'] === 1990000);
        $this->assertBalance(100); // nothing is taken until Paystack confirms

        // The callback, a refresh of it, and the webhook.
        $this->confirm($payment)->assertSessionHas('success');
        $this->confirm($payment);
        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => $payment->paymentReference]]);
        $this->call('POST', route('payment.paystack.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, self::SECRET),
        ], $body)->assertOk();

        $this->assertBalance(0);
        $debit = Wallet::where('order_number', $order->order_number)->sole();
        $this->assertEquals([-100, $payment->id], [$debit->amount, $debit->payment_id]);
        $this->assertEquals(0, $payment->fresh()->wallet_shortfall);
        $this->assertSame('paid', $order->fresh()->status);
        // The order keeps its full value; the payment holds the money received.
        $this->assertEquals(20000, ProcessHistory::where('process_number', $order->order_number)->sole()->totalamount);
    }

    public function test_failed_payment_leaves_the_wallet_alone()
    {
        $this->user->addToWallet(100);
        $order = $this->order(20000);
        $this->pay($order, 19900, true);
        $this->paystackStatus = 'failed';

        $this->confirm(PaymentModel::where('orderNo', $order->order_number)->sole())->assertSessionHas('error');

        $this->assertBalance(100);
    }

    public function test_reduced_total_is_refused_without_the_wallet_box_or_without_the_credit()
    {
        $this->user->addToWallet(100);
        $order = $this->order(20000);
        $this->pay($order, 19900, false)->assertSessionHas('error');

        // The credit was spent after the checkout page was shown.
        $this->user->addToWallet(-100);
        $this->pay($order, 19900, true)->assertSessionHas('error');

        $this->assertSame(0, PaymentModel::where('orderNo', $order->order_number)->count());
        $this->pay($order, 20000, false)->assertRedirect(self::AUTH_URL);
        $this->assertEquals(0, PaymentModel::where('orderNo', $order->order_number)->sole()->wallet_amount);
    }

    public function test_balance_covering_the_order_pays_it_without_paystack()
    {
        $this->user->addToWallet(12000);
        $order = $this->order(10000);

        $this->pay($order, 0, true)->assertRedirect(route('home.transactionHistory'))->assertSessionHas('success');

        Http::assertNothingSent();
        $payment = PaymentModel::where('orderNo', $order->order_number)->sole();
        $this->assertEquals(['wallet', 0, 10000, 'Successful'], [$payment->gateway, $payment->amount, $payment->wallet_amount, $payment->status]);
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertBalance(2000);

        // Sending the form again neither pays nor debits again.
        $this->pay($order, 0, true)->assertRedirect(route('home.transactionHistory'));
        $this->assertBalance(2000);
        $this->assertSame(1, ProcessHistory::where('process_number', $order->order_number)->count());
    }

    public function test_wallet_only_payment_is_not_recorded_if_the_credit_is_gone_or_the_order_is_paid()
    {
        // As when two requests both got past the controller's checks.
        $this->user->addToWallet(10000);
        $order = $this->order(10000);
        $first = $this->walletPayment($order, 10000);
        $repeat = $this->walletPayment($order, 10000);
        $other = $this->order(10000);
        $noCredit = $this->walletPayment($other, 10000);

        $this->assertTrue(app(OrderFulfilment::class)->fulfil($first, []));
        $this->assertFalse(app(OrderFulfilment::class)->fulfil($noCredit, []));
        $this->user->addToWallet(10000);
        $this->assertFalse(app(OrderFulfilment::class)->fulfil($repeat, []));

        $this->assertBalance(10000);
        $this->assertSame('pending', $other->fresh()->status);
        $this->assertSame(1, ProcessHistory::where('process_number', $order->order_number)->count());
    }

    public function test_credit_used_on_two_checkouts_is_debited_once_and_the_shortfall_recorded()
    {
        $this->user->addToWallet(100);
        $first = $this->order(20000);
        $second = $this->order(15000);
        $this->pay($first, 19900, true)->assertRedirect(self::AUTH_URL);
        $this->pay($second, 14900, true)->assertRedirect(self::AUTH_URL);

        $this->confirm(PaymentModel::where('orderNo', $first->order_number)->sole());
        $this->confirm(PaymentModel::where('orderNo', $second->order_number)->sole())->assertSessionHas('success');

        $this->assertBalance(0);
        $this->assertEquals(0, $this->wallet()->rows($this->user)->sum('amount')); // not negative either
        $this->assertSame('paid', $second->fresh()->status);
        $this->assertEquals(100, PaymentModel::where('orderNo', $second->order_number)->sole()->wallet_shortfall);
    }

    public function test_two_payments_for_one_order_debit_the_wallet_once()
    {
        $this->user->addToWallet(300);
        $order = $this->order(20000);
        $this->pay($order, 19700, true);
        $this->user->addToWallet(50);
        $this->pay($order, 19650, true);

        foreach (PaymentModel::where('orderNo', $order->order_number)->orderBy('id')->get() as $payment) {
            $this->confirm($payment);
        }

        $this->assertBalance(50);
        $this->assertSame(1, Wallet::where('order_number', $order->order_number)->count());
    }

    public function test_credit_leaves_at_least_the_smallest_amount_paystack_accepts()
    {
        $this->user->addToWallet(9980);

        $this->assertSame(9950.0, $this->wallet()->creditFor($this->user, 10000));
        $this->assertSame(9980.0, $this->wallet()->creditFor($this->user, 9980));
        $this->assertSame(500.0, $this->wallet()->creditFor($this->user, 500));
    }

    public function test_wallet_page_shows_only_the_customers_own_rows()
    {
        // An agent with the same id: their withdrawals share the table.
        $withdrawal = Wallet::create(['user_id' => $this->user->id, 'user_email' => 'agent@example.test', 'userType' => 'agent',
            'amount' => 3100, 'bank' => 'Secret Agent Bank', 'account_number' => '0099887766', 'account_name' => 'Agent Name', 'status' => 'pending']);
        $this->user->addToWallet(100);

        $this->actingAs($this->user)->get(route('home.wallet'))->assertOk()
            ->assertSee('+₦100.00')->assertDontSee('Secret Agent Bank')->assertDontSee('0099887766')
            ->assertDontSee('Proceed to withdraw');
        $this->assertEquals(3100, $withdrawal->fresh()->amount);
        $this->assertBalance(100);
    }

    public function test_checkout_page_puts_the_wallet_box_inside_the_payment_form()
    {
        $this->user->addToWallet(100);
        $licence = NewDriverLicense::query()->first();
        if (! $licence) {
            $this->markTestSkipped('Needs a new driver licence application.');
        }
        \Cart::add($licence->id, 'New Driver License', 1, 20000)->associate(NewDriverLicense::class);

        $html = $this->actingAs($this->user)->get(route('home.checkout'))->assertOk()->getContent();

        $form = Str::before(Str::after($html, 'action="'.route('home.payment.initiate').'"'), '</form>');
        $this->assertStringContainsString('name="use_wallet_balance"', $form);
        $this->assertSame(1, substr_count($html, 'name="use_wallet_balance"'));
    }

    private function order(float $total): Order
    {
        return Order::create([
            'user_id' => $this->user->id, 'user_email' => $this->user->email, 'userType' => 'user',
            'order_number' => 'W'.random_int(100000, 999999), 'process_id' => 'PRC-'.Str::upper(Str::random(8)),
            'product_name' => 'New Driver License', 'product_amount' => $total, 'product_qty' => 1, 'total' => $total, 'status' => 'pending',
        ]);
    }

    /** Submits the checkout form as the browser does. */
    private function pay(Order $order, float $shownTotal, bool $useWallet)
    {
        return $this->actingAs($this->user)
            ->withSession(['checkout_amount' => ['order' => $order->order_number, 'total' => (float) $order->total]])
            ->post(route('home.payment.initiate'), [
                'orderNo' => $order->order_number, 'total' => (string) $shownTotal, 'email' => $this->user->email, 'fullname' => $this->user->fullname,
                'process_id' => $order->process_id, 'process_type' => 'New Driver License',
            ] + ($useWallet ? ['use_wallet_balance' => '1'] : []));
    }

    private function confirm(PaymentModel $payment)
    {
        return $this->actingAs($this->user)->get(route('payment.callback', ['reference' => $payment->paymentReference]));
    }

    private function walletPayment(Order $order, float $credit): PaymentModel
    {
        return PaymentModel::create([
            'process_id' => $order->process_id, 'process_type' => 'New Driver License', 'paymentReference' => 'RBM-TEST-'.Str::upper(Str::random(10)),
            'gateway' => 'wallet', 'payer_type' => 'user', 'payer_id' => $this->user->id, 'full_name' => $this->user->fullname,
            'email' => $this->user->email, 'orderNo' => $order->order_number, 'amount' => 0, 'wallet_amount' => $credit, 'currency' => 'NGN', 'status' => '0',
        ]);
    }

    private function wallet(): CustomerWallet
    {
        return app(CustomerWallet::class);
    }

    private function assertBalance(float $expected): void
    {
        $this->assertSame($expected, $this->wallet()->balance($this->user));
    }
}
