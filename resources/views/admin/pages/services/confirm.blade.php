@extends('admin.layouts.app')
@section('content')
    @php
        $oldPrice = (float) $item->price;
        $newPrice = (float) $data['price'];
        $difference = $newPrice - $oldPrice;
        $percent = $oldPrice > 0 ? round($difference / $oldPrice * 100, 1) : null;

        $newEffective = !empty($data['effective_date']) ? \Carbon\Carbon::parse($data['effective_date'])->format('M d, Y') : 'Not set';
        $rows = [
            'Status' => [ucfirst($item->status), ucfirst($data['status'])],
            'Effective Date' => [$item->effective_date ? $item->effective_date->format('M d, Y') : 'Not set', $newEffective],
            'Commission Eligible' => [$item->commission_eligible ? 'Yes' : 'No', $data['commission_eligible'] ? 'Yes' : 'No'],
        ];
    @endphp
    <div class="page-wrapper">
        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="page-pretitle">Service Pricing</div>
                <h2 class="page-title">Confirm Price Update</h2>
            </div>
        </div>
        <div class="page-body">
            <div class="container-xl">
                <div class="card">
                    <div class="card-body">
                        <div class="alert alert-warning">
                            <strong>{{ $item->name }}</strong> already has a price. You are about to <strong>update</strong> it.
                            Please check the new price before confirming.
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="card card-sm">
                                    <div class="card-body">
                                        <div class="text-muted">Current price</div>
                                        <div class="fs-2 fw-bold">₦{{ number_format($oldPrice, 2) }}</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card card-sm border-primary">
                                    <div class="card-body">
                                        <div class="text-muted">New price</div>
                                        <div class="fs-2 fw-bold text-primary">₦{{ number_format($newPrice, 2) }}</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card card-sm">
                                    <div class="card-body">
                                        <div class="text-muted">Change</div>
                                        <div class="fs-2 fw-bold {{ $difference > 0 ? 'text-success' : ($difference < 0 ? 'text-danger' : '') }}">
                                            {{ $difference > 0 ? '+' : ($difference < 0 ? '−' : '') }}₦{{ number_format(abs($difference), 2) }}
                                            @if (!is_null($percent))
                                                <small class="fs-5">({{ $difference > 0 ? '+' : '' }}{{ $percent }}%)</small>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <table class="table table-sm mb-4">
                            <thead>
                                <tr><th>Setting</th><th>Current</th><th>New</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $label => [$current, $new])
                                    <tr class="{{ $current !== $new ? 'table-warning' : '' }}">
                                        <td>{{ $label }}</td><td>{{ $current }}</td><td>{{ $new }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <form method="POST" action="{{ $action }}">
                            @csrf
                            @if ($method !== 'POST') @method($method) @endif
                            <input type="hidden" name="confirmed" value="1">
                            <input type="hidden" name="name" value="{{ $data['name'] }}">
                            <input type="hidden" name="price" value="{{ $data['price'] }}">
                            <input type="hidden" name="description" value="{{ $data['description'] ?? '' }}">
                            <input type="hidden" name="status" value="{{ $data['status'] }}">
                            <input type="hidden" name="commission_rate_override" value="{{ $data['commission_rate_override'] ?? '' }}">
                            <input type="hidden" name="effective_date" value="{{ $data['effective_date'] ?? '' }}">
                            @if ($data['commission_eligible'])
                                <input type="hidden" name="commission_eligible" value="1">
                            @endif

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">Yes, update the price</button>
                                <a href="{{ $backUrl }}" class="btn btn-outline-secondary">Cancel, go back</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
