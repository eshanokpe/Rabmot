@component('mail::message')

Dear <span style="font-weight: bold;">{{ $fullname }}</span>,

Your order has been successfully delivered to your provided address. 

@include('emails.partials.order-details')

We trust you've received it in perfect condition. 

If you have any questions or need further assistance, 

please don't hesitate to reach out to us. 

Thank you for choosing Rabmot Licensing Agency.


Warm regards,
Management<br>
Rabmot Licensing Agency 
@endcomponent 


