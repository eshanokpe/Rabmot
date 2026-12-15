@component('mail::message')

Dear <span style="font-weight: bold;">{{ $fullname }}</span>,

Your order with Rabmot Licensing Agency is currently in the processing mode. 

@include('emails.partials.order-details')

Our team is verifying and confirming your order to ensure the best service. 

We will keep you updated on the progress.

Thank you for choosing Rabmot Licensing Agency.


Sincerely,
Management<br>
Rabmot Licensing Agency 



@endcomponent