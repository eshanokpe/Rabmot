{{-- Percentage change badge for the dashboard stat cards. $delta is a float, or null when the previous period had none. --}}
@if (is_null($delta))
    <small class="delta-positive">New, none in the previous period</small>
@elseif ($delta > 0)
    <small class="delta-positive">+{{ $delta }}% {{ $label }}</small>
@elseif ($delta < 0)
    <small class="delta-negative">{{ $delta }}% {{ $label }}</small>
@else
    <small class="text-muted">No change {{ $label }}</small>
@endif
