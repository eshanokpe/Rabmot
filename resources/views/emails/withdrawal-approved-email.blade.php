@component('mail::message')

<p style="font-weight: bold;">Dear {{ $fullname }},</p>
<br/>
<p>Your withdrawal request for <b>₦{{ number_format($amount, 2) }}</b> has been approved.</p>
<p>Payment is now being processed. You will receive another email with the transaction reference once the money has been sent.</p>
<p>If you have any questions, please contact us at support@rabmotlicensing.com.</p>

Best regards,
Management<br>
Rabmot Licensing Agency

@endcomponent
