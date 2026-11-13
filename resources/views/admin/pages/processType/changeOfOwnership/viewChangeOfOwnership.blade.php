@extends('admin.layouts.app') 

@section('content')

    <div class="page-wrapper">
        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col">
                        <!-- Page pre-title -->
                        <div class="page-pretitle">
                            Overview
                        </div>
                        <h2 class="page-title">
                            View Change of Ownership Process Details
                        </h2>

                    </div>

                    <div class="col-auto ms-auto d-print-none" data-back-top>
                        <a href="{{route('admin.processChangeOfOwnership')}}" class="btn btn-outline-secondary">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 12l14 0"/><path d="M5 12l6 6"/><path d="M5 12l6 -6"/></svg>
                            Back
                        </a>
                    </div>
                </div>

            </div>

        </div>

        <div class="page-body">

            <div class="container-xl">

                @include('admin.pages.processType.partials.edit')

                <div class="row row-deck row-cards" data-process-readonly>

                    <div class="col-12">

                        <div class="card">

                            <div class="card-header">

                                <h3 class="card-title">Change of Ownership Process</h3>
                                
                            </div>
                            @if(session('error'))
                                <div class="alert alert-danger" id="error-alert">
                                    {{ session('error') }}
                                </div>
                            @endif
                            <script>
                                // Wait for the document to be ready
                                document.addEventListener("DOMContentLoaded", function() {
                                    // Select the success alert element by its ID
                                    var successAlert = document.getElementById('error-alert');
                            
                                    // Check if the alert element exists
                                    if (successAlert) {
                                        // Set a timeout to hide the alert after 5 seconds (5000 milliseconds)
                                        setTimeout(function() {
                                            successAlert.style.display = 'none';
                                        }, 5000); // 5000 milliseconds = 5 seconds
                                    }
                                });
                            </script>

                            <div class="col-12 mt-2 ps-2">

                                <fieldset class="form-fieldset">

                                    <div class="row">

                                        <div class="mb-3 col-3">
                                            <label class="form-label required">User Email</label>
                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->user_email}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label required">Process ID</label>
                                            <input type="text" class="form-control"  autocomplete="off" value="{{ $items->process_id}}" disabled/>
                                        </div>

                                        <div class="mb-3 col-3">
                                            <label class="form-label required">Process Type</label>
                                            <input type="text" class="form-control"  autocomplete="off" value="{{ $items->process_type}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label required">Vehicle Category</label>
                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->vehicle_category}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label required">Full Name</label>
                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->addVehicleOwnership?->ownerfullname}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Vehicle License Expiry</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->vehiclelicenseexpiry_date}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label required">Address</label>
                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->addVehicleOwnership?->address}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label required">Phone Number</label>
                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->addVehicleOwnership?->phonenumber}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label required">Gender</label>
                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->addVehicleOwnership?->gender}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label required">Occupation</label>
                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->addVehicleOwnership?->occupation}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Insurance Expiry</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->insuranceexpiry ? \Carbon\Carbon::parse($items->insuranceexpiry)->format('F j, Y') : '—' }}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Road Worthiness Expiry</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->roadworthinessexpiry ? \Carbon\Carbon::parse($items->roadworthinessexpiry)->format('F j, Y') : '—' }}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Hackney Permit Expiry</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->hackneypermitexpiry ? \Carbon\Carbon::parse($items->hackneypermitexpiry)->format('F j, Y') : '—' }}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">State Carriage Permit Expiry</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->statecarriagepermitexpiry ? \Carbon\Carbon::parse($items->statecarriagepermitexpiry)->format('F j, Y') : '—' }}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Hackney Duty Permit Expiry</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->hackneydutypermitexpiry ? \Carbon\Carbon::parse($items->hackneydutypermitexpiry)->format('F j, Y') : '—' }}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Local Government Permit Expiry</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->localgovernmentpermitexpiry ? \Carbon\Carbon::parse($items->localgovernmentpermitexpiry)->format('F j, Y') : '—' }}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Created date</label>
                                            @php
                                                $date = \Carbon\Carbon::parse($items->created_at);
                                            @endphp
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->created_at ? $date->format('F j, Y') : '—' }}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Payment Status</label>
                                            <select disabled class="form-select" id="select-option" name="status">
                                                <option value="0" @if ($items->payment_status == 0) selected @endif>Pending</option>
                                                <option value="1" @if ($items->payment_status == 1) selected @endif>Processing</option>
                                                <option value="2" @if ($items->payment_status == 2) selected @endif>Ready for Delivery</option>
                                                <option value="3" @if ($items->payment_status == 3) selected @endif>Delivered</option>
                                            </select>  
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Total Amount</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->totalamount}}" disabled/>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Vehicle License Papers</label>
                                            <div class="input-group">
                                                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#documentPreviewModal" data-preview-url="{{ route('admin.processtype.document', ['service' => 'change_of_ownership', 'id' => encrypt($items->id), 'field' => 'vehiclelicensepapers']) }}" data-preview-title="Vehicle License Papers">Preview</button><a href="{{ route('admin.processtype.document', ['service' => 'change_of_ownership', 'id' => encrypt($items->id), 'field' => 'vehiclelicensepapers']) }}" class="btn btn-primary">Download</a>
                                            </div>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Proof of Ownership</label>
                                            <div class="input-group">
                                                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#documentPreviewModal" data-preview-url="{{ route('admin.processtype.document', ['service' => 'change_of_ownership', 'id' => encrypt($items->id), 'field' => 'proofofownership']) }}" data-preview-title="Proof of Ownership">Preview</button><a href="{{ route('admin.processtype.document', ['service' => 'change_of_ownership', 'id' => encrypt($items->id), 'field' => 'proofofownership']) }}" class="btn btn-primary">Download</a>
                                            </div>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Agreement</label>
                                            <div class="input-group">
                                                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#documentPreviewModal" data-preview-url="{{ route('admin.processtype.document', ['service' => 'change_of_ownership', 'id' => encrypt($items->id), 'field' => 'agreement']) }}" data-preview-title="Agreement">Preview</button><a href="{{ route('admin.processtype.document', ['service' => 'change_of_ownership', 'id' => encrypt($items->id), 'field' => 'agreement']) }}" class="btn btn-primary">Download</a>
                                            </div>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Means of ID</label>
                                            <div class="input-group">
                                                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#documentPreviewModal" data-preview-url="{{ route('admin.processtype.document', ['service' => 'change_of_ownership', 'id' => encrypt($items->id), 'field' => 'meansofid']) }}" data-preview-title="Means of ID">Preview</button><a href="{{ route('admin.processtype.document', ['service' => 'change_of_ownership', 'id' => encrypt($items->id), 'field' => 'meansofid']) }}" class="btn btn-primary">Download</a>
                                            </div>
                                        </div>
                                    </div>

                                </fieldset>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>


    </div>

</div>

@endsection