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
                        View New Driver License Renewal Process Details
                    </h2>
                </div>
                    <div class="col-auto ms-auto d-print-none" data-back-top>
                        <a href="{{ route('admin.processNewDriverLicenseRenewal') }}" class="btn btn-outline-secondary">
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
                            <h3 class="card-title"> New Driver License Renewal Process</h3>
                        </div>
                        @if(session('error'))
                            <div class="alert alert-danger" id="error-alert">
                                {{ session('error') }}
                            </div>
                        @endif
                        <script>
                            // Wait for the document to be ready
                            document.addEventListener("DOMContentLoaded", function () {
                                // Select the success alert element by its ID
                                var successAlert = document.getElementById('error-alert');
                                // Check if the alert element exists
                                if (successAlert) {
                                    // Set a timeout to hide the alert after 5 seconds (5000 milliseconds)
                                    setTimeout(function () {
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

                                        <input type="text" class="form-control" autocomplete="off"
                                            value="{{ $items->user_email }}" disabled />

                                    </div>

                                    <div class="mb-3 col-3">

                                        <label class="form-label required">First name</label>

                                        <input type="text" class="form-control" autocomplete="off"
                                            value="{{ $items->firstname }}" disabled />

                                    </div>

                                    <div class="mb-3 col-3">

                                        <label class="form-label required">Middle name</label>

                                        <input type="text" class="form-control" autocomplete="off"
                                            value="{{ $items->middlename }}" disabled />

                                    </div>

                                    <div class="mb-3 col-3">

                                        <label class="form-label required">Last name</label>

                                        <input type="text" class="form-control" autocomplete="off"
                                            value="{{ $items->lastname }}" disabled />

                                    </div>



                                    <div class="mb-3 col-3">

                                        <label class="form-label required">Process ID</label>

                                        <input type="text" class="form-control" autocomplete="off"
                                            value="{{ $items->process_id }}" disabled />

                                    </div>



                                    <div class="mb-3 col-3">

                                        <label class="form-label required">Process Type</label>

                                        <input type="text" class="form-control" autocomplete="off"
                                            value="{{ $items->process_type }}" disabled />

                                    </div>



                                    <div class="mb-3 col-3">

                                        <label class="form-label">Validity (Years)</label>

                                        <input type="text" class="form-control" autocomplete="off"
                                            value="{{ $items->lengthofyear }}" disabled />

                                    </div>



                                    <div class="mb-3 col-3">

                                        <label class="form-label">Date of birth</label>

                                        @php

                                            $date = \Carbon\Carbon::parse($items->dob);

                                        @endphp

                                        <input type="text" class="form-control" autocomplete="off"
                                            value="{{ $items->dob ? $date->format('F j, Y') : '—' }}"
                                            disabled />

                                    </div>



                                    <div class="mb-3 col-3">

                                        <label class="form-label">Phone Number</label>

                                        <input type="text" class="form-control" autocomplete="off"
                                            value="{{ $items->phone }}" disabled />

                                    </div>



                                    <div class="mb-3 col-3">

                                        <label class="form-label">Address</label>

                                        <input type="text" class="form-control" autocomplete="off"
                                            value="{{ $items->address }}" disabled />

                                    </div>



                                    <div class="mb-3 col-3">

                                        <label class="form-label">Total Amount</label>

                                        <input type="text" class="form-control" autocomplete="off"
                                            value="{{ $items->totalAmount }}" disabled />

                                    </div>

                                </div>

                                <div class="row">

                                    <div class="mb-3 col-3">

                                        <label class="form-label">Document</label>

                                        <div class="input-group">

                                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#documentPreviewModal" data-preview-url="{{ route('admin.processtype.document', ['service' => 'drivers_licence_renewal', 'id' => encrypt($items->id), 'field' => 'document']) }}" data-preview-title="Document">Preview</button><a href="{{ route('admin.processtype.document', ['service' => 'drivers_licence_renewal', 'id' => encrypt($items->id), 'field' => 'document']) }}" class="btn btn-primary">Download</a>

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



@endsection
