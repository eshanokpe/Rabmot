@component('mail::message')

Dear <span style="font-weight: bold;">{{ $fullname }}</span>,

Good news! Your order is now ready for delivery. 

@include('emails.partials.order-details')

Our team has completed the process, and you can expect your documents 

to be delivered to your doorstep soon. Keep an eye out for our delivery team!


Warm regards,
Management<br>
Rabmot Licensing Agency 


@endcomponent