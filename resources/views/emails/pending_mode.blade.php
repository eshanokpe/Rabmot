@component('mail::message')

Dear <span style="font-weight: bold;">{{ $fullname }}</span>,

Thank you! We have received your payment and your order with Rabmot Licensing Agency has been placed. It is now pending confirmation.

@include('emails.partials.order-items')

Our team is verifying and confirming your order to ensure the best service. 

We will keep you updated on the progress. 

Thank you for choosing Rabmot Licensing Agency.

Sincerely,
Management<br>
Rabmot Licensing Agency 


@endcomponent
