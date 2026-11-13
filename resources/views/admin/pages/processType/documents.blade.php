@extends('admin.layouts.app')

@section('title', 'Documents')

@section('content')
    <div class="page-wrapper">
        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col">
                        <div class="page-pretitle">Process Type Management</div>
                        <h2 class="page-title">Process Type</h2>
                        <div class="text-muted mt-1">View and manage submitted documents across all services.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="page-body">
            <div class="container-xl">
                <div class="card">
                    <div class="card-header pb-0">
                        <ul class="nav nav-tabs card-header-tabs flex-wrap mb-0" aria-label="Filter documents by service">
                            @foreach (['all' => 'All Services'] + collect($services)->pluck('label', 'key')->all() as $key => $label)
                                <li class="nav-item">
                                    <a href="{{ route('admin.processtype.index', array_filter(['service' => $key === 'all' ? null : $key, 'status' => $selectedStatus === 'all' ? null : $selectedStatus])) }}"
                                        class="nav-link {{ $selectedService === $key ? 'active' : '' }}"
                                        @if ($selectedService === $key) aria-current="page" @endif>
                                        {{ $label }}
                                        <span class="badge bg-secondary-lt ms-1">{{ $serviceCounts[$key] ?? 0 }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="card-body border-bottom py-3">
                        <form method="GET" action="{{ route('admin.processtype.index') }}" class="d-flex flex-wrap align-items-center gap-2" id="status-filter-form">
                            @if ($selectedService !== 'all')
                                <input type="hidden" name="service" value="{{ $selectedService }}">
                            @endif
                            <label for="status-filter" class="form-label mb-0 text-muted">Status</label>
                            <select id="status-filter" name="status" class="form-select w-auto" aria-label="Filter by status"
                                onchange="if (this.value === 'all') this.removeAttribute('name'); this.form.submit();">
                                @foreach ($statusOptions as $key => $label)
                                    <option value="{{ $key }}" @selected($selectedStatus === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <noscript><button type="submit" class="btn btn-outline-primary">Filter</button></noscript>
                            <span class="text-muted small ms-auto">{{ $documents->total() }} {{ \Illuminate\Support\Str::plural('request', $documents->total()) }}</span>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table card-table table-vcenter table-hover text-nowrap">
                            <thead>
                                <tr>
                                    <th class="w-1">S/N</th>
                                    <th>Service</th>
                                    <th>Process ID</th>
                                    <th>Status</th>
                                    <th>Applicant</th>
                                    <th>Email Address</th>
                                    <th>Payment Status</th>
                                    <th class="text-end">Amount</th>
                                    <th>Date Added</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody id="documents-table-body">
                                @forelse ($documents as $document)
                                    <tr>
                                        <td><span class="text-muted">{{ $documents->firstItem() + $loop->index }}</span></td>
                                        <td>{{ $document->service_label }}</td>
                                        <td>{{ $document->process_id ?: '—' }}</td>
                                        <td><span class="badge {{ $document->status['badge'] }} {{ $document->status['key'] === 'none' ? '' : 'text-white' }}">{{ $document->status['label'] }}</span></td>
                                        <td>{{ $document->applicant ?: '—' }}</td>
                                        <td>{{ $document->email ?: '—' }}</td>
                                        <td>
                                            @if ($document->payment_status)
                                                <span class="badge bg-success-lt">{{ ucfirst($document->payment_status) }}</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            {{ $document->amount !== null ? '₦'.number_format((float) $document->amount, 2) : '—' }}
                                        </td>
                                        <td>{{ $document->created_at?->format('M j, Y g:i A') ?? '—' }}</td>
                                        <td class="text-end">
                                            <a href="{{ $document->view_url }}" class="btn btn-sm btn-outline-primary">View</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="py-4 text-center text-muted">
                                            {{ $selectedService === 'all' && $selectedStatus === 'all' ? 'No documents have been submitted yet.' : 'No documents match these filters.' }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($documents->hasPages())
                        <div class="card-footer">
                            <div>{{ $documents->links('pagination::bootstrap-5') }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

@endsection
