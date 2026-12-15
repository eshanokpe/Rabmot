{{-- One status for an agent (Pending Approval / Rejected / Active / Suspended). Pass $agent. --}}
<span class="badge {{ $agent->status_badge_class }}">{{ $agent->status_label }}</span>
