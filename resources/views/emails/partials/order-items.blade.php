{{-- Items in a newly placed order. $items is a collection of ProcessHistory rows (may be empty). --}}
@if (!empty($items) && count($items))
@php
    $orderNumber = collect($items)->pluck('process_number')->filter()->first();
    $total = collect($items)->sum(fn ($i) => (float) $i->totalamount);
@endphp
@if ($orderNumber)
<p style="margin: 0 0 6px;">Order number: <b>{{ $orderNumber }}</b></p>
@endif
<table style="width: 100%; border-collapse: collapse; margin: 0 0 16px;">
<tr>
<th style="text-align: left; padding: 6px 8px 6px 0; border-bottom: 1px solid #e2e8f0; color: #718096;">Service</th>
<th style="text-align: left; padding: 6px 8px; border-bottom: 1px solid #e2e8f0; color: #718096;">Reference</th>
<th style="text-align: right; padding: 6px 0; border-bottom: 1px solid #e2e8f0; color: #718096;">Amount</th>
</tr>
@foreach ($items as $item)
<tr>
<td style="padding: 6px 8px 6px 0; border-bottom: 1px solid #edf2f7;">
{{ $item->process_type ?: 'Order item' }}
@if ($item->process_VR_numberplate)<br><small style="color: #718096;">Plate: {{ $item->process_VR_numberplate }}</small>@endif
@if ($item->process_DPN_fullname)<br><small style="color: #718096;">Name: {{ $item->process_DPN_fullname }}</small>@endif
</td>
<td style="padding: 6px 8px; border-bottom: 1px solid #edf2f7;">{{ $item->process_id }}</td>
<td style="padding: 6px 0; border-bottom: 1px solid #edf2f7; text-align: right;">{{ $item->totalamount !== null ? '₦' . number_format((float) $item->totalamount, 2) : '' }}</td>
</tr>
@endforeach
@if (count($items) > 1)
<tr>
<td colspan="2" style="padding: 6px 8px 6px 0; font-weight: bold;">Total</td>
<td style="padding: 6px 0; text-align: right; font-weight: bold;">₦{{ number_format($total, 2) }}</td>
</tr>
@endif
</table>
@endif
