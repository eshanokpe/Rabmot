{{-- Which order a status email is about. $order is a ProcessHistory (may be null for old callers). --}}
@if (!empty($order))
@php
    $details = array_filter([
        'Order number' => $order->process_number,
        'Service' => $order->process_type,
        'Reference' => $order->process_id,
        'Plate number' => $order->process_VR_numberplate,
        'Name on application' => $order->process_DPN_fullname,
        'Amount' => $order->totalamount ? '₦' . number_format((float) $order->totalamount, 2) : null,
    ]);
@endphp
<table style="width: 100%; border-collapse: collapse; margin: 8px 0 16px;">
@foreach ($details as $label => $value)
<tr>
<td style="padding: 4px 8px 4px 0; color: #718096; white-space: nowrap; vertical-align: top;">{{ $label }}</td>
<td style="padding: 4px 0; font-weight: bold;">{{ $value }}</td>
</tr>
@endforeach
</table>
@endif
