<?php

/*
| Paystack (https://paystack.com/docs/api/) takes all customer and agent payments.
| Keys come from the Paystack dashboard: Settings > API Keys & Webhooks. Use the sk_test_/pk_test_
| keys locally and the live keys only on the production server.
| Set the dashboard's Webhook URL to  {APP_URL}/payment/paystack/webhook  so a payment is still
| recorded when the customer closes the page before returning to the site.
*/

return [
    'public_key' => env('PAYSTACK_PUBLIC_KEY'),
    'secret_key' => env('PAYSTACK_SECRET_KEY'),
    'base_url' => rtrim(env('PAYSTACK_BASE_URL', 'https://api.paystack.co'), '/'),

    // Charges are in naira; Paystack takes amounts in kobo.
    'currency' => 'NGN',

    // The smallest charge Paystack accepts, in naira.
    'minimum_charge' => 50,

    // Seconds to wait for the Paystack API before giving up.
    'timeout' => (int) env('PAYSTACK_TIMEOUT', 30),
];
