<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        '/logout',
        // Paystack's server cannot send a CSRF token; the webhook checks Paystack's signature instead.
        'payment/paystack/webhook',
    ];
}
