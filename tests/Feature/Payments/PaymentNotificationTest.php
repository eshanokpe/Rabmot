<?php

namespace Tests\Feature\Payments;

use App\Models\Agent;
use App\Models\Notifications;
use App\Models\Order;
use App\Models\PaymentModel;
use App\Models\User;
use App\Services\Payments\OrderFulfilment;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/** A recorded payment tells the payer and the admin team, once, on the site. */
class PaymentNotificationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Notification::fake();
    }

    public function test_customer_and_admin_are_each_notified_once()
    {
        $user = User::factory()->create();
        $user->addToWallet(100);
        $payment = $this->payment('user', $user, 19900, 100);
        app(OrderFulfilment::class)->fulfil($payment, []);
        app(OrderFulfilment::class)->fulfil($payment, []); // the webhook, after the callback

        $notice = Notifications::forUser($user->id)->sole();
        $this->assertStringContainsString("₦19,900.00 and ₦100.00 wallet credit for order {$payment->orderNo}", $notice->message);
        $adminNotice = $this->adminNotice($payment);

        $this->actingAs($user)->get(route('home.notifications.index'))->assertOk()->assertSee($payment->orderNo);
        $this->actingAs($user)->get(route('home.notifications.show', encrypt($notice->id)))->assertOk();
        $this->assertNotNull($notice->fresh()->read_at);
        $this->assertNull($adminNotice->fresh()->read_at); // the customer reading theirs doesn't clear the admin's

        $this->actingAsAdmin(['role' => 'super_admin']);
        $shown = collect($this->getJson(route('admin.getNotifications'))->assertOk()->json('notifications'))->pluck('id');
        $this->assertTrue($shown->contains($adminNotice->id));
        $this->get(route('admin.notificationList'))->assertOk()->assertSee($payment->orderNo);
        $this->get(route('admin.markAsRead', $adminNotice->id))->assertOk()->assertSee($payment->orderNo);
    }

    public function test_agent_sees_their_payment_and_a_customer_with_the_same_id_does_not()
    {
        $agent = $this->actingAsAgent();
        $payment = $this->payment('agent', $agent, 15000);
        app(OrderFulfilment::class)->fulfil($payment, []);

        $notice = Notifications::forAgent($agent->id)->where('type', 'payment')->sole();
        $this->get(route('agent.notifications.index'))->assertOk()->assertSee($payment->orderNo);
        $this->get(route('agent.notifications.markAsRead', $notice->id))->assertOk()->assertSee('₦15,000.00');
        $this->assertNotNull($notice->fresh()->read_at);
        $this->assertFalse(Notifications::forUser($agent->id)->whereKey($notice->id)->exists());
        $this->assertStringStartsWith('Agent ', $this->adminNotice($payment)->message);
    }

    public function test_the_page_after_payment_shows_the_message()
    {
        $this->actingAs(User::factory()->create())->withSession(['success' => 'Payment received. Thank you!'])
            ->get(route('home.transactionHistory'))->assertOk()->assertSee('Payment received. Thank you!');
        auth()->logout();

        $this->actingAsAgent();
        $this->withSession(['success' => 'Payment received. Thank you!'])
            ->get(route('agent.transactionHistory'))->assertOk()->assertSee('Payment received. Thank you!');
    }

    private function adminNotice(PaymentModel $payment): Notifications
    {
        return Notifications::forAdmin()->where('userType', 'admin')->where('message', 'like', "%{$payment->orderNo}%")->sole();
    }

    private function payment(string $type, User|Agent $payer, float $amount, float $credit = 0): PaymentModel
    {
        $order = Order::create([
            'user_id' => $payer->id, 'user_email' => $payer->email, 'userType' => $type,
            'order_number' => 'N'.random_int(100000, 999999), 'process_id' => 'PRC-'.Str::upper(Str::random(8)),
            'product_name' => 'New Driver License', 'product_amount' => $amount + $credit, 'product_qty' => 1, 'total' => $amount + $credit, 'status' => 'pending',
        ]);

        return PaymentModel::create([
            'process_id' => $order->process_id, 'process_type' => 'New Driver License', 'paymentReference' => 'RBM-TEST-'.Str::upper(Str::random(10)),
            'gateway' => 'paystack', 'payer_type' => $type, 'payer_id' => $payer->id, 'full_name' => $payer->fullname, 'email' => $payer->email,
            'orderNo' => $order->order_number, 'amount' => $amount, 'wallet_amount' => $credit, 'currency' => 'NGN', 'status' => '0',
        ]);
    }
}
