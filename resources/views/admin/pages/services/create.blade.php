@extends('admin.layouts.app')
@section('content')
    <div class="page-wrapper">
        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col">
                        <div class="page-pretitle">
                            Overview
                        </div>
                        <h2 class="page-title">
                            Create Service
                        </h2>
                    </div>
                    <div class="text-end col-6">
                        <a href="{{ route('admin.services.index') }}" class="btn btn-outline-secondary">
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
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Create Service</h3>
                            </div>
                            @if ($errors->any())
                                <div class="alert alert-danger">
                                    <ul>
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div class="col-12 mt-2 ps-2">
                                <form class="form-fieldset" method="POST" action="{{ route('admin.services.store') }}">
                                    @csrf
                                    <div class="row">
                                        <div class="mb-3 col-6">
                                            <label class="form-label required">Service</label>
                                            <select name="name" id="service-name" class="form-select" required>
                                                <option value="" disabled {{ old('name') ? '' : 'selected' }}>-- Select a service --</option>
                                                @foreach ($catalogue as $serviceName)
                                                    <option value="{{ $serviceName }}" {{ old('name') === $serviceName ? 'selected' : '' }}>
                                                        {{ $serviceName }}{{ isset($currentPrices[$serviceName]) ? ' (has a price)' : '' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <small id="current-price-hint" class="form-hint text-warning d-none"></small>
                                        </div>
                                        <div class="mb-3 col-6">
                                            <label class="form-label required">Price (NGN)</label>
                                            <input type="number" step="0.01" min="0" name="price" class="form-control" value="{{ old('price') }}" required/>
                                        </div>

                                        <div class="mb-3 col-12">
                                            <label class="form-label">Description</label>
                                            <textarea name="description" class="form-control" rows="3">{{ old('description') }}</textarea>
                                        </div>

                                        <div class="mb-3 col-4">
                                            <label class="form-label required">Status</label>
                                            <select name="status" class="form-select" required>
                                                <option value="active" {{ old('status') == 'active' ? 'selected' : '' }}>Active</option>
                                                <option value="inactive" {{ old('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                            </select>
                                        </div>
                                        <div class="mb-3 col-4">
                                            <label class="form-label">Commission Rate Override (%)</label>
                                            <input type="number" step="0.01" min="0" max="100" name="commission_rate_override" class="form-control" value="{{ old('commission_rate_override') }}"/>
                                            <small class="form-hint">Leave blank to use the agent's normal resolved commission rate.</small>
                                        </div>
                                        <div class="mb-3 col-4">
                                            <label class="form-label">Effective Date</label>
                                            <input type="date" name="effective_date" class="form-control" value="{{ old('effective_date') }}"/>
                                        </div>

                                        <div class="mb-3 col-12">
                                            <label class="form-check">
                                                <input type="checkbox" class="form-check-input" name="commission_eligible" value="1" {{ old('commission_eligible', true) ? 'checked' : '' }}>
                                                <span class="form-check-label">This service is eligible for agent referral commission</span>
                                            </label>
                                        </div>

                                        <div class="mb-3 col-12">
                                            <button type="submit" class="btn btn-primary ms-auto">Save Service Price</button>
                                        </div>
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
<script>
    // Warn straight away when the chosen service already has a price.
    (function () {
        const currentPrices = @json($currentPrices);
        const select = document.getElementById('service-name');
        const hint = document.getElementById('current-price-hint');
        const format = (n) => '₦' + Number(n).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        function update() {
            const price = currentPrices[select.value];
            if (price !== undefined) {
                hint.textContent = 'This service already has a price of ' + format(price) + '. Saving will update it after you confirm.';
                hint.classList.remove('d-none');
            } else {
                hint.classList.add('d-none');
            }
        }
        select.addEventListener('change', update);
        update();
    })();
</script>
@endsection
