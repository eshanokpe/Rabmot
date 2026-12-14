@extends('admin.layouts.app')
@section('content')
    <div class="page-wrapper">
        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col-6">
                        <div class="page-pretitle">
                            Overview
                        </div>
                        <h2 class="page-title">
                            Agent Profile
                        </h2>
                    </div>
                    <div class="text-end col-6">
                        <a href="{{ route('admin.agents') }}" class="btn btn-outline-secondary">
                            Back to List
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="page-body">
            <div class="container-xl">
                <div class="row row-deck row-cards">

                    <div class="col-12">
                        @if(session('error'))
                            <div class="alert alert-danger">
                                {{ session('error') }}
                            </div>
                        @endif
                        @if(session('success'))
                            <div class="alert alert-success" id="success-alert">
                                {{ session('success') }}
                            </div>
                        @endif
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <script>
                            document.addEventListener("DOMContentLoaded", function() {
                                var successAlert = document.getElementById('success-alert');
                                if (successAlert) {
                                    setTimeout(function() {
                                        successAlert.style.display = 'none';
                                    }, 10000);
                                }
                            });
                        </script>
                    </div>

                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    Agent Details
                                    @if ($agent->status == 'active')
                                        <span class="badge text-bg-success">Active</span>
                                    @elseif ($agent->status == 'disable')
                                        <span class="badge text-bg-secondary">Suspended</span>
                                    @elseif ($agent->status == 'pending')
                                        <span class="badge text-bg-warning">Pending Approval</span>
                                    @elseif ($agent->status == 'rejected')
                                        <span class="badge text-bg-danger">Rejected</span>
                                    @elseif ($agent->status == 'delete')
                                        <span class="badge text-bg-danger">Delete</span>
                                    @else
                                        <span class="badge text-bg-warning">Status Not Set</span>
                                    @endif

                                    @if ($agent->approval_status == 'approved')
                                        <span class="badge text-bg-success">Approved</span>
                                    @elseif ($agent->approval_status == 'rejected')
                                        <span class="badge text-bg-danger">Rejected</span>
                                    @else
                                        <span class="badge text-bg-warning">Pending</span>
                                    @endif
                                </h3>
                                <div class="card-actions d-flex gap-2">
                                    @if ($agent->approval_status !== 'approved')
                                        <a href="{{ route('admin.agentApprovals.show', ['id' => encrypt($agent->id)]) }}" class="btn btn-warning">Review Application</a>
                                    @endif
                                    <a href="{{ route('admin.agent.edit', ['id' => encrypt($agent->id)]) }}" class="btn btn-outline-secondary">Edit</a>
                                    @if ($agent->status == 'active')
                                        <form method="POST" action="{{ route('admin.agent.suspend', ['id' => encrypt($agent->id)]) }}" onsubmit="return confirm('Suspend this agent?');">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit" class="btn btn-outline-danger">Suspend</button>
                                        </form>
                                    @elseif ($agent->status == 'disable')
                                        <form method="POST" action="{{ route('admin.agent.activate', ['id' => encrypt($agent->id)]) }}" onsubmit="return confirm('Activate this agent?');">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit" class="btn btn-outline-success">Activate</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.agent.resetCredentials', ['id' => encrypt($agent->id)]) }}" onsubmit="return confirm('Send a password reset email to {{ $agent->email }}?');">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" class="btn btn-outline-primary">Reset Credentials (Email)</button>
                                    </form>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="d-flex flex-column-reverse flex-md-row gap-3 align-items-md-start">
                                <table class="table table-borderless mb-0 flex-grow-1">
                                    <tr><th width="30%">Username</th><td>{{ $agent->username }}</td></tr>
                                    <tr><th>Full Name</th><td>{{ $agent->fullname }}</td></tr>
                                    <tr><th>Email</th><td>{{ $agent->email }}</td></tr>
                                    <tr><th>Phone Number</th><td>{{ $agent->phone_no }}</td></tr>
                                    <tr><th>Location</th><td>{{ $agent->location }}</td></tr>
                                    <tr><th>Gender</th><td>{{ ucfirst($agent->gender) }}</td></tr>
                                    <tr><th>Date Joined</th><td>{{ \Carbon\Carbon::parse($agent->created_at)->format('F j, Y') }}</td></tr>
                                </table>

                                {{-- Passport photograph, top right --}}
                                <div class="flex-shrink-0 text-center ms-md-auto">
                                    @if ($agent->passport_photograph && Auth::guard('admin')->user()?->hasPermission('manage-agents'))
                                        <a href="#" data-bs-toggle="modal" data-bs-target="#documentPreviewModal" data-preview-url="{{ route('admin.agentApprovals.download.passport', ['id' => encrypt($agent->id)]) }}" data-preview-title="Passport Photograph" title="View larger">
                                            <img src="{{ route('admin.agentApprovals.download.passport', ['id' => encrypt($agent->id)]) }}" alt="Passport photograph of {{ $agent->fullname }}" class="rounded border" style="width: 150px; height: 180px; object-fit: cover;">
                                        </a>
                                    @else
                                        <div class="rounded border bg-light d-flex align-items-center justify-content-center text-muted small" style="width: 150px; height: 180px;">
                                            {{ $agent->passport_photograph ? 'Photo hidden' : 'No photo' }}
                                        </div>
                                    @endif
                                    <div class="text-muted small mt-1">Passport Photograph</div>
                                </div>
                                </div>

                                {{-- Identity documents submitted at registration (same files as on Agent Approvals) --}}
                                <h4 class="mt-4 mb-2">Identity Verification</h4>
                                <table class="table table-borderless mb-0">
                                    <tr>
                                        <th width="30%">Means of Identification</th>
                                        <td>
                                            @if ($agent->means_of_identification_type)
                                                {{ ucwords(str_replace('_', ' ', $agent->means_of_identification_type)) }}
                                            @else
                                                <span class="text-muted">Not provided</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>ID Document</th>
                                        <td>
                                            @if ($agent->means_of_identification)
                                                @if (Auth::guard('admin')->user()?->hasPermission('manage-agents'))
                                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#documentPreviewModal" data-preview-url="{{ route('admin.agentApprovals.download.meansOfId', ['id' => encrypt($agent->id)]) }}" data-preview-title="ID Document">Preview</button>
                                                    <a href="{{ route('admin.agentApprovals.download.meansOfId', ['id' => encrypt($agent->id)]) }}" class="btn btn-sm btn-primary">Download</a>
                                                @else
                                                    <span class="text-muted">Uploaded (you don't have permission to view it)</span>
                                                @endif
                                            @else
                                                <span class="text-muted">Not uploaded</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Passport Photograph</th>
                                        <td>
                                            @if ($agent->passport_photograph)
                                                @if (Auth::guard('admin')->user()?->hasPermission('manage-agents'))
                                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#documentPreviewModal" data-preview-url="{{ route('admin.agentApprovals.download.passport', ['id' => encrypt($agent->id)]) }}" data-preview-title="Passport Photograph">Preview</button>
                                                    <a href="{{ route('admin.agentApprovals.download.passport', ['id' => encrypt($agent->id)]) }}" class="btn btn-sm btn-primary">Download</a>
                                                @else
                                                    <span class="text-muted">Uploaded (you don't have permission to view it)</span>
                                                @endif
                                            @else
                                                <span class="text-muted">Not uploaded</span>
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <ul class="nav nav-tabs card-header-tabs" data-bs-toggle="tabs">
                                    <li class="nav-item">
                                        <a href="#tab-orders" class="nav-link active" data-bs-toggle="tab">Orders</a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="#tab-withdrawals" class="nav-link" data-bs-toggle="tab">Withdrawals</a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="#tab-referral" class="nav-link" data-bs-toggle="tab">Referral Hierarchy</a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="#tab-commission" class="nav-link" data-bs-toggle="tab">Commission</a>
                                    </li>
                                </ul>
                            </div>
                            <div class="card-body">
                                <div class="tab-content">

                                    <div class="tab-pane active show" id="tab-orders">
                                        <h4>Orders</h4>
                                        <div class="table-responsive mb-4">
                                            <table class="table card-table table-vcenter text-nowrap">
                                                <thead>
                                                    <tr>
                                                        <th class="w-1">S/N</th>
                                                        <th>Order Number</th>
                                                        <th>Product</th>
                                                        <th>Qty</th>
                                                        <th>Amount</th>
                                                        <th>Total</th>
                                                        <th>Date</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse ($orders as $order)
                                                        <tr>
                                                            <td><span class="text-muted">{{ $orders->firstItem() + $loop->index }}</span></td>
                                                            <td>{{ $order->order_number }}</td>
                                                            <td>{{ $order->product_name }}</td>
                                                            <td>{{ $order->product_qty }}</td>
                                                            <td>₦{{ number_format($order->product_amount, 2) }}</td>
                                                            <td>₦{{ number_format($order->total, 2) }}</td>
                                                            <td>{{ \Carbon\Carbon::parse($order->created_at)->format('F j, Y') }}</td>
                                                        </tr>
                                                    @empty
                                                        <tr><td colspan="7" class="text-muted">No orders found</td></tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                        {{ $orders->links() }}

                                        <h4 class="mt-4">Process History</h4>
                                        <div class="table-responsive">
                                            <table class="table card-table table-vcenter text-nowrap">
                                                <thead>
                                                    <tr>
                                                        <th class="w-1">S/N</th>
                                                        <th>Process Number</th>
                                                        <th>Process Type</th>
                                                        <th>Status</th>
                                                        <th>Date</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse ($processHistory as $process)
                                                        <tr>
                                                            <td><span class="text-muted">{{ $loop->iteration }}</span></td>
                                                            <td>{{ $process->process_number }}</td>
                                                            <td>{{ $process->process_type }}</td>
                                                            <td>{{ $process->status }}</td>
                                                            <td>{{ \Carbon\Carbon::parse($process->created_at)->format('F j, Y') }}</td>
                                                        </tr>
                                                    @empty
                                                        <tr><td colspan="5" class="text-muted">No process history found</td></tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <div class="tab-pane" id="tab-withdrawals">
                                        <div class="row row-cards mb-4">
                                            <div class="col-md-4">
                                                <div class="card card-sm">
                                                    <div class="card-body">
                                                        <div class="subheader">Total Earned</div>
                                                        <div class="h3 mb-0">₦{{ number_format($totalEarning, 2) }}</div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="card card-sm">
                                                    <div class="card-body">
                                                        <div class="subheader">Total Withdrawn</div>
                                                        <div class="h3 mb-0">₦{{ number_format($totalWithdrawn, 2) }}</div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="card card-sm">
                                                    <div class="card-body">
                                                        <div class="subheader">Available Balance</div>
                                                        <div class="h3 mb-0">₦{{ number_format($walletBalance, 2) }}</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="table-responsive">
                                            <table class="table card-table table-vcenter text-nowrap">
                                                <thead>
                                                    <tr>
                                                        <th class="w-1">S/N</th>
                                                        <th>Date</th>
                                                        <th>Amount</th>
                                                        <th>Bank</th>
                                                        <th>Account Number</th>
                                                        <th>Account Name</th>
                                                        <th>Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse ($withdrawals as $withdrawal)
                                                        <tr>
                                                            <td><span class="text-muted">{{ $withdrawals->firstItem() + $loop->index }}</span></td>
                                                            <td>{{ \Carbon\Carbon::parse($withdrawal->created_at)->format('F j, Y') }}</td>
                                                            <td>₦{{ number_format($withdrawal->amount, 2) }}</td>
                                                            <td>{{ $withdrawal->bank }}</td>
                                                            <td>{{ $withdrawal->account_number }}</td>
                                                            <td>{{ $withdrawal->account_name }}</td>
                                                            <td>
                                                                @if ($withdrawal->status == 'pending')
                                                                    <span class="badge text-bg-warning">Pending</span>
                                                                @elseif ($withdrawal->status == 'approved')
                                                                    <span class="badge text-bg-info">Approved</span>
                                                                @elseif ($withdrawal->status == 'rejected')
                                                                    <span class="badge text-bg-danger">Rejected</span>
                                                                @elseif ($withdrawal->status == 'paid')
                                                                    <span class="badge text-bg-success">Paid</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @empty
                                                        <tr><td colspan="7" class="text-muted">No withdrawal requests found</td></tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                        {{ $withdrawals->links() }}
                                    </div>

                                    <div class="tab-pane" id="tab-referral">
                                        <div class="row row-cards mb-4">
                                            <div class="col-md-4">
                                                <div class="card card-sm">
                                                    <div class="card-body">
                                                        <div class="subheader">Referred By</div>
                                                        <div class="h3 mb-0">
                                                            @if ($referredBy)
                                                                <a href="{{ route('admin.agent.show', ['id' => encrypt($referredBy->id)]) }}">{{ $referredBy->fullname }}</a>
                                                            @else
                                                                <span class="text-muted">No referrer</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="card card-sm">
                                                    <div class="card-body">
                                                        <div class="subheader">Agents Referred</div>
                                                        <div class="h3 mb-0">{{ $referredAgents->count() }}</div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="card card-sm">
                                                    <div class="card-body">
                                                        <div class="subheader">Total Referral Commission Earned</div>
                                                        <div class="h3 mb-0">₦{{ number_format($totalReferralCommission, 2) }}</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <h4>Agents Referred by {{ $agent->fullname }}</h4>
                                        <div class="table-responsive">
                                            <table class="table card-table table-vcenter text-nowrap">
                                                <thead>
                                                    <tr>
                                                        <th class="w-1">S/N</th>
                                                        <th>Username</th>
                                                        <th>Full Name</th>
                                                        <th>Email</th>
                                                        <th>Status</th>
                                                        <th>Joined</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse ($referredAgents as $referred)
                                                        <tr>
                                                            <td><span class="text-muted">{{ $loop->iteration }}</span></td>
                                                            <td>{{ $referred->username }}</td>
                                                            <td><a href="{{ route('admin.agent.show', ['id' => encrypt($referred->id)]) }}">{{ $referred->fullname }}</a></td>
                                                            <td>{{ $referred->email }}</td>
                                                            <td>{{ ucfirst($referred->status) }}</td>
                                                            <td>{{ \Carbon\Carbon::parse($referred->created_at)->format('F j, Y') }}</td>
                                                        </tr>
                                                    @empty
                                                        <tr><td colspan="6" class="text-muted">This agent has not referred anyone yet.</td></tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <div class="tab-pane" id="tab-commission">
                                        <div class="row row-cards mb-4">
                                            <div class="col-md-6">
                                                <div class="card card-sm">
                                                    <div class="card-body">
                                                        <div class="subheader">Effective Commission Rate</div>
                                                        <div class="h3 mb-0">{{ $commissionResolution['rate'] }}%</div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="card card-sm">
                                                    <div class="card-body">
                                                        <div class="subheader">Rate Source</div>
                                                        <div class="h3 mb-0">
                                                            @if ($commissionResolution['source'] === 'override')
                                                                Agent-Specific Override
                                                            @elseif ($commissionResolution['source'] === 'tier')
                                                                Tier "{{ $commissionResolution['tier']->name }}"
                                                                            @elseif ($commissionResolution['source'] === 'assigned_tier')
                                                                                Assigned tier: "{{ $commissionResolution['tier']->name }}"
                                                                            @else
                                                                                Base Rate
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        @if ($agent->commission_override_rate !== null)
                                            <div class="alert alert-info">
                                                This agent has an active override of <strong>{{ $agent->commission_override_rate }}%</strong>, which takes precedence over any tier or the base rate.
                                            </div>
                                            <form method="POST" action="{{ route('admin.agent.clearOverride', ['id' => encrypt($agent->id)]) }}" class="mb-4" onsubmit="return confirm('Clear this agent\'s commission override?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger">Clear Override</button>
                                            </form>
                                        @endif

                                        <h5>Commission Tier</h5>
                                        <p class="text-muted">
                                            An assigned tier takes precedence over referral-count tiers. A commission override, when set, still takes precedence over all tiers.
                                        </p>
                                        <form method="POST" action="{{ route('admin.agent.setCommissionTier', ['id' => encrypt($agent->id)]) }}" class="row align-items-end mb-4">
                                            @csrf
                                            @method('PUT')
                                            <div class="mb-3 col-md-6">
                                                <label for="commission_tier_id" class="form-label">Assigned Tier</label>
                                                <select name="commission_tier_id" id="commission_tier_id" class="form-select">
                                                    <option value="">Use referral-count tier or base rate</option>
                                                    @foreach ($tiers as $tier)
                                                        <option value="{{ $tier->id }}" @selected($agent->commission_tier_id == $tier->id)>
                                                            {{ $tier->name }} — {{ $tier->rate }}% ({{ $tier->min_referrals }}-{{ $tier->max_referrals ?? 'unlimited' }} referrals)
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @if ($tiers->isEmpty())
                                                    <small class="form-hint">No shared tiers are configured. Add tiers in Commission Management.</small>
                                                @endif
                                            </div>
                                            <div class="mb-3 col-md-6">
                                                <button type="submit" class="btn btn-primary">Save Tier Assignment</button>
                                                <a href="{{ route('admin.commission.index') }}" class="btn btn-outline-secondary">Manage Shared Tiers</a>
                                            </div>
                                        </form>

                                        <h5>{{ $agent->commission_override_rate !== null ? 'Update Override' : 'Set Override' }}</h5>
                                        <form method="POST" action="{{ route('admin.agent.setOverride', ['id' => encrypt($agent->id)]) }}" class="row">
                                            @csrf
                                            @method('PUT')
                                            <div class="mb-3 col-4">
                                                <label class="form-label required">Override Rate (%)</label>
                                                <input type="number" step="0.01" min="0" max="100" name="override_rate" class="form-control" value="{{ $agent->commission_override_rate }}" required>
                                            </div>
                                            <div class="col-12">
                                                <button type="submit" class="btn btn-primary">Save Override</button>
                                            </div>
                                        </form>
                                    </div>

                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
