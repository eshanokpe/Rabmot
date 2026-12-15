@component('mail::message')

<p style="font-weight: bold;">Dear {{ $fullname }},</p>
<br/>
<p>This is to let you know that your Rabmot agent account (username: <b>{{ $username }}</b>) has been suspended.</p>
<p>While your account is suspended you will not be able to log in to the agent portal.</p>
<p>If you believe this was a mistake or would like to discuss your account, please contact us at support@rabmotlicensing.com.</p>

Best regards,
Management<br>
Rabmot Licensing Agency

@endcomponent
