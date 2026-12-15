@component('mail::message')

<p style="font-weight: bold;"> Dear {{ $fullname }},</p>
<br/>
<p>Congratulations and welcome to the Rabmot Licensing Agency Sub Agent Team! 
We are thrilled to have you on board as part of our team.</p>
<p>Your account has been successfully created. Here are your account details:</p>
<p>
    Username : {{ $username }}<br/>
    Email : {{ $email }}
</p>
<p>To get started, choose your own password using the button below. This link works once and expires in {{ $linkHours }} hours.</p>

@component('mail::button', ['url' => $setPasswordUrl])
Set Your Password
@endcomponent

<p>After setting your password, <b><a href="{{ $loginUrl }}">log in</a></b> with your email address and the password you chose. You can change it at any time from <b>Change Password</b> in your agent dashboard.</p>
<p>If the link has expired, use <a href="{{ $forgotUrl }}">Forgot password</a> on the login page to get a new one.</p>
<p>As a Sub Agent, you play a vital role in our organization's success, and we are confident that you will excel in your new position. You now have the opportunity to earn commissions by referring clients to Rabmot Licensing Agency's services.</p>
<p>If you have any questions or need assistance, please feel free to reach out to us at support@rabmotlicensing.com.</p>
<p>Once again, welcome to the team! We look forward to working with you and wish you every success in your role as a Sub Agent.</p>

Best regards,
Management<br>
Rabmot Licensing Agency 


@endcomponent 