@component('mail::message')

Dear <span style="font-weight: bold;">{{ $fullname }}</span>,

We're pleased to let you know that your order delivery is currently in progress. 

@include('emails.partials.order-details')

Our delivery team is en route to bring your vehicle documents right to your doorstep. 

Expect hassle-free service from Rabmot Licensing Agency.


Warm regards,
Management<br>
Rabmot Licensing Agency 


@endcomponent