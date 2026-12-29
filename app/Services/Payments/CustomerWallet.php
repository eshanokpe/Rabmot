<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\PaymentModel;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;

/**
 * A customer's wallet credit (referral rewards), which can only be spent on orders. The balance is
 * the sum of the customer's wallets rows: credits are positive, and each paid order that used
 * credit adds one negative row. Agents' rows in the same table are bank withdrawals, not credit.
 */
class CustomerWallet
{
    public function rows(User $user): Builder
    {
        return Wallet::where('user_id', $user->id)
            ->where('userType', 'user')
            ->where('user_email', $user->email);
    }

    public function balance(User $user): float
    {
        return max(0, round((float) $this->rows($user)->sum('amount'), 2));
    }

    /**
     * How much credit an order of this total uses: as much as it needs, up to the whole order.
     * If only a few naira would be left to pay, a little credit is kept back so that the rest
     * reaches the smallest amount Paystack accepts.
     */
    public function creditFor(User $user, float $orderTotal): float
    {
        $credit = min($this->balance($user), $orderTotal);
        $left = round($orderTotal - $credit, 2);
        $minimum = (float) config('paystack.minimum_charge');

        if ($left > 0 && $left < $minimum) {
            $credit = max(0, $orderTotal - $minimum);
        }

        return round($credit, 2);
    }

    /**
     * Whether an order paid entirely from the wallet can go ahead: still unpaid, and the credit is
     * still there. Call inside a transaction; it holds the customer's wallet until that ends.
     */
    public function canPayInFull(PaymentModel $payment): bool
    {
        $user = $this->lockOwner($payment);

        return $user
            && $this->lockedBalance($user) >= (float) $payment->wallet_amount
            && ! Order::where('order_number', $payment->orderNo)->where('process_id', $payment->process_id)
                ->where('status', 'paid')->lockForUpdate()->exists();
    }

    /**
     * Takes the credit a confirmed payment used, once per order. The balance never goes below zero:
     * if the credit was spent on another order in the meantime, takes what is left and records the
     * rest on the payment for staff. Call inside the transaction that marks the payment paid.
     */
    public function debit(PaymentModel $payment): void
    {
        $wanted = (float) $payment->wallet_amount;
        if ($wanted <= 0) {
            return;
        }

        $user = $this->lockOwner($payment);

        // A second payment for an order whose credit has already been taken.
        if ($user && $this->rows($user)->where('order_number', $payment->orderNo)->lockForUpdate()->exists()) {
            return;
        }

        $taken = $user ? min($wanted, $this->lockedBalance($user)) : 0.0;
        if ($taken > 0) {
            Wallet::create([
                'user_id' => $user->id,
                'user_email' => $user->email,
                'userType' => 'user',
                'amount' => -$taken,
                'status' => 'spent',
                'payment_id' => $payment->id,
                'order_number' => $payment->orderNo,
            ]);
        }

        $shortfall = round($wanted - $taken, 2);
        if ($shortfall > 0) {
            $payment->forceFill(['wallet_shortfall' => $shortfall])->save();
            Log::critical('Paid order used wallet credit that was already spent', [
                'payment_id' => $payment->id, 'order' => $payment->orderNo, 'shortfall' => $shortfall,
            ]);
        }
    }

    /** Orders for the same customer take turns here, so two can't spend the same credit. */
    private function lockOwner(PaymentModel $payment): ?User
    {
        return $payment->payer_type === PaymentModel::PAYER_USER
            ? User::whereKey($payment->payer_id)->lockForUpdate()->first()
            : null;
    }

    /** A locking read, so it sees debits committed after this transaction began. */
    private function lockedBalance(User $user): float
    {
        return max(0, round((float) $this->rows($user)->lockForUpdate()->get()->sum('amount'), 2));
    }
}
