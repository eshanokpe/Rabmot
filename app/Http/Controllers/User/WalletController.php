<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Payments\CustomerWallet;

class WalletController extends Controller
{
    /** The customer's own credits and what they spent on orders. Credit can't be withdrawn. */
    public function index(CustomerWallet $wallet)
    {
        $user = auth()->user();

        // Every account starts with a ₦0 row, which is not worth listing.
        $items = $wallet->rows($user)->latest()->latest('id')->get()->filter(fn ($row) => (float) $row->amount != 0);
        $totalEarning = $items->where('amount', '>', 0)->sum('amount');
        $totalSpent = abs($items->where('amount', '<', 0)->sum('amount'));
        $walletBalance = $wallet->balance($user);

        return view('user.pages.wallet', compact('items', 'totalEarning', 'totalSpent', 'walletBalance'));
    }
}
