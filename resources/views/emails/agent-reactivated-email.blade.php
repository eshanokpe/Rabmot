@component('mail::message')

<p style="font-weight: bold;">Dear {{ $fullname }},</p>
<br/>
<p>Good news: your Rabmot agent account (username: <b>{{ $username }}</b>) has been reactivated.</p>
<p>You can log in to the agent portal again and continue using your account.</p>

@component('mail::button', ['url' => $loginUrl])
Log In to Your Account
@endcomponent

<p>If you have any questions, please reach out to us at support@rabmotlicensing.com.</p>

Best regards,
Management<br>
Rabmot Licensing Agency

@endcomponent
