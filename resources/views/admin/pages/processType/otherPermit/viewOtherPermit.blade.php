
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
                            View Other Permit Process Details
                        </h2>

                    </div>

                    <div class="col-auto ms-auto d-print-none" data-back-top>
                        <a href="{{route('admin.processOtherPermit')}}" class="btn btn-outline-secondary">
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

                                <h3 class="card-title">Other Permit Process</h3>
                                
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

                                            <label class="form-label">Permit Type</label>

                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->permitInfo?->name ?? $items->permittype}}" disabled/>

                                        </div>

                                        <div class="mb-3 col-3">

                                            <label class="form-label">First Name</label>

                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->firstname}}" disabled/>

                                        </div>

                                        <div class="mb-3 col-3">

                                            <label class="form-label">Middle Name</label>

                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->middlename}}" disabled/>

                                        </div>

                                        <div class="mb-3 col-3">

                                            <label class="form-label">Last Name</label>

                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->lastname}}" disabled/>

                                        </div>

                                        <div class="mb-3 col-3">

                                            <label class="form-label">Mother's Maiden Name</label>

                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->mothermaidenname}}" disabled />

                                        </div>

                                        <div class="mb-3 col-3">

                                            <label class="form-label">Email</label>

                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->email}}" disabled/>

                                        </div>

                                        <div class="mb-3 col-3">

                                            <label class="form-label">Gender</label>

                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->gender}}" disabled/>

                                        </div>

                                        <div class="mb-3 col-3">

                                            <label class="form-label">Marital Status</label>

                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->maritalstatus}}" disabled/>

                                        </div>


                                        <div class="mb-3 col-3">

                                            <label class="form-label">Local Government</label>

                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->localgovernment}}" disabled/>

                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">State</label>
                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->state}}" disabled/>

                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Local Govt. Place of Birth</label>
                                            @php
                                                $date = \Carbon\Carbon::parse($items->localgovtplaceofbirth);
                                            @endphp
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->localgovtplaceofbirth ? $date->format('F j, Y') : '—' }}" disabled/>
                                        </div>

                                        <div class="mb-3 col-3">

                                            <label class="form-label">Date of birth</label>
                                            @php
                                                $date = \Carbon\Carbon::parse($items->dateofbirth);
                                            @endphp

                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->dateofbirth ? $date->format('F j, Y') : '—' }}" disabled/>

                                        </div>

                                        <div class="mb-3 col-3">

                                            <label class="form-label">Phone Number</label>

                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->phonenumber}}" disabled/>

                                        </div>

                                        <div class="mb-3 col-3">
                                            <label class="form-label">Blood Group</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->bloodgroup}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Height</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->height}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Next of Kin Name</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->nextofkinname}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Next of Kin Phone Number</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->nextofkinphonenumber}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Address</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->address}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Name of Vehicle Documents</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->nameofvehicledocuments}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Vehicle Make</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->vehicle_make}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Vehicle Model</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->vehicle_model}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Registration Number</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->reg_number}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Purpose</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->purpose}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Validity (Years)</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->lengthofyears}} Year" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Name on Driver's License</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->nameondriver}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Driver's License Number</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->driverlicensenumber}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Class of License</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->classoflicense}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Reason</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->reasonfor}}" disabled/>
                                        </div>


                                    </div>
                                    <div class="row">
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Passport</label>
                                            <div class="input-group">
                                                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#documentPreviewModal" data-preview-url="{{ route('admin.processtype.document', ['service' => 'other_permits', 'id' => encrypt($items->id), 'field' => 'passport']) }}" data-preview-title="Passport">Preview</button><a href="{{ route('admin.processtype.document', ['service' => 'other_permits', 'id' => encrypt($items->id), 'field' => 'passport']) }}" class="btn btn-primary">Download</a>
                                            </div>

                                        </div>

                                        <div class="mb-3 col-3">
                                            <label class="form-label">Means of ID Document</label>
                                            <div class="input-group">
                                                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#documentPreviewModal" data-preview-url="{{ route('admin.processtype.document', ['service' => 'other_permits', 'id' => encrypt($items->id), 'field' => 'meansofID']) }}" data-preview-title="Means of ID Document">Preview</button><a href="{{ route('admin.processtype.document', ['service' => 'other_permits', 'id' => encrypt($items->id), 'field' => 'meansofID']) }}" class="btn btn-primary">Download</a>
                                            </div>
                                        </div>

                                        <div class="mb-3 col-3">
                                            <label class="form-label">Picture of the Vehicle License</label>
                                            <div class="input-group">
                                                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#documentPreviewModal" data-preview-url="{{ route('admin.processtype.document', ['service' => 'other_permits', 'id' => encrypt($items->id), 'field' => 'pictureoftheVehicleLicense']) }}" data-preview-title="Picture of the Vehicle License">Preview</button><a href="{{ route('admin.processtype.document', ['service' => 'other_permits', 'id' => encrypt($items->id), 'field' => 'pictureoftheVehicleLicense']) }}" class="btn btn-primary">Download</a>
                                            </div>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Affidavit</label>
                                            <div class="input-group">
                                                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#documentPreviewModal" data-preview-url="{{ route('admin.processtype.document', ['service' => 'other_permits', 'id' => encrypt($items->id), 'field' => 'affidavit']) }}" data-preview-title="Affidavit">Preview</button><a href="{{ route('admin.processtype.document', ['service' => 'other_permits', 'id' => encrypt($items->id), 'field' => 'affidavit']) }}" class="btn btn-primary">Download</a>
                                            </div>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Police Report</label>
                                            <div class="input-group">
                                                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#documentPreviewModal" data-preview-url="{{ route('admin.processtype.document', ['service' => 'other_permits', 'id' => encrypt($items->id), 'field' => 'policereport']) }}" data-preview-title="Police Report">Preview</button><a href="{{ route('admin.processtype.document', ['service' => 'other_permits', 'id' => encrypt($items->id), 'field' => 'policereport']) }}" class="btn btn-primary">Download</a>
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

