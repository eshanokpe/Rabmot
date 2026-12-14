@component('mail::message')

Dear <strong>{{ $fullname }}</strong>,

Thank you for your payment. Your application has been received and is now being processed.

---

**A Rabmot account has been created for you** so you can track your application progress at any time.

**Your Login Credentials:**

| Field | Value |
|---|---|
| **Email** | {{ $email }} |
| **Temporary Password** | {{ $tempPassword }} |

@if(!empty($verifyUrl))
**Step 1: Verify your email address**

Please confirm that this email address belongs to you by clicking the button below.

@component('mail::button', ['url' => $verifyUrl, 'color' => 'success'])
Verify Your Email
@endcomponent

You can log in now, even before verifying, but please verify so we can keep you updated about your application.

@endif
**{{ !empty($verifyUrl) ? 'Step 2: ' : '' }}Log in to your account**

1. Go to the login page: [{{ url('/login') }}]({{ url('/login') }})
2. Enter your email address: **{{ $email }}**
3. Enter the temporary password shown above.
4. Click **Login** to see your dashboard and follow your application.

@component('mail::button', ['url' => url('/login')])
Login to Your Account
@endcomponent

> **Important:** To set your own password, click **Forgot Password** on the login page and follow the link we email you. Please do not share your password with anyone.

---

**Your Application Summary:**

| | |
|---|---|
| **Service** | {{ $processType }} |
| **Reference No.** | {{ $processId }} |
| **Amount Paid** | ₦{{ number_format($amount, 2) }} |
| **Status** | Processing |

You will receive further updates on your application via email.

Thank you for choosing Rabmot Licensing Agency.

Sincerely,
Management
Rabmot Licensing Agency

@endcomponent
