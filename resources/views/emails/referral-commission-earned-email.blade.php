@php
    $orderText = $orderNumber ? " (order number {$orderNumber})" : '';
    $rateText = $rate ? ' (' . rtrim(rtrim(number_format($rate, 2), '0'), '.') . '% of the order)' : '';
@endphp
@component('mail::message')

<p style="font-weight: bold;">Dear {{ $fullname }},</p>
<br/>
<p>Good news! <b>{{ $referredAgentName }}</b>, an agent you referred, has just paid for an order{{ $orderText }}.</p>
<p>You have earned a referral commission of <b>₦{{ number_format($amount, 2) }}</b>{{ $rateText }}. It has been added to your agent wallet balance.</p>

@component('mail::button', ['url' => $loginUrl])
View Your Account
@endcomponent

<p>Thank you for growing the Rabmot agent network. If you have any questions, please contact us at support@rabmotlicensing.com.</p>

Best regards,
Management<br>
Rabmot Licensing Agency

@endcomponent
