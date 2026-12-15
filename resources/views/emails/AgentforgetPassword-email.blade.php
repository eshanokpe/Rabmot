@component('mail::message')

<span style="font-weight: bold;"> Hello!</span>

You are receiving this email because we received a password reset request for your account.

@component('mail::button', ['url' => url('agent/reset-password/'.$token) ])
Reset Password
@endcomponent

This password reset link will expire in {{ $expiresIn }} and can only be used once.

If you did not request a password reset, no further action is required.

Thank you for choosing Rabmot Licensing Agency. We look forward to serving you.

Best regards,
Management<br>
Rabmot Licensing Agency 


@endcomponent 