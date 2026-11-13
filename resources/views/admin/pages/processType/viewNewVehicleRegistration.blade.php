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
                            View New Vehicle Registration Process Details
                        </h2>

                    </div>

                    <div class="col-auto ms-auto d-print-none" data-back-top>
                        <a href="{{route('admin.processNewVehicleRegistration')}}" class="btn btn-outline-secondary">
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

                                <h3 class="card-title"> View New Vehicle Registration Process</h3>
                                
                            </div>
                            @if(session('error'))
                                <div class="alert alert-danger" id="error-alert">
                                    {{ session('error') }}
                                </div>
                            @endif
                            <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    var successAlert = document.getElementById('error-alert');
                                    if (successAlert) {
                                        setTimeout(function() {
                                            successAlert.style.display = 'none';
                                        }, 5000); 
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
                                            <label class="form-label required">Vehicle Type</label>
                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->categoryInfo?->name ?? $items->category ?? ''}}" disabled/>
                                        </div>
                                       
                                        <div class="row">
                                            <div class="mb-3 col-4">
                                                <label class="form-label">Vehicle Registration Type</label>
                                                <div class="input-group">
                                                    <input type="text" class="form-control" autocomplete="off" value="{{ $items->vehicleregistrationType?->name ?? $items->registrationType ?? ''}}" disabled/>
                                                </div>
                                            </div> 
                                            <div class="mb-3 col-4">
                                                <label class="form-label">Plate Number Type</label>
                                                @if($items->plateNumberType == 'RPN')
                                                    <div class="input-group">
                                                        <input type="text" class="form-control" autocomplete="off" value="Random Plate Number" disabled/>
                                                    </div>
                                                @elseif($items->plateNumberType == 'PCN')
                                                    <div class="input-group">
                                                        <input type="text" class="form-control" autocomplete="off" value="Personalized/Customize Number" disabled/>
                                                    </div>
                                                @endif
                                            </div>
                                            @if($items->plateNumberType == 'PCN')
                                                <div class="mb-3 col-4">
                                                    <label class="form-label"><b>Vehicle Preferred Number</b></label>
                                                    <div class="input-group">
                                                        <input type="text" class="form-control" autocomplete="off" value="{{ $items->preferredNumber}}" disabled/>
                                                    </div>
                                                </div>
                                            @endif
                                            <div class="mb-3 col-4">
                                                <label class="form-label">Hackney Permit</label>
                                                <div class="input-group">
                                                    <input type="text" class="form-control" autocomplete="off" value="{{ $items->hackneyPermit}}" disabled/>
                                                </div>
                                            </div>
                                            <div class="mb-3 col-4">
                                                <label class="form-label">Police CMRIS</label>
                                                <div class="input-group">
                                                    <input type="text" class="form-control" autocomplete="off" value="{{ $items->policeCMRIS}}" disabled/>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Created date</label>
                                            @php
                                                $date = \Carbon\Carbon::parse($items->created_at);
                                            @endphp
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->created_at ? $date->format('F j, Y') : '—' }}" disabled/>
                                        </div>

                                        <div class="mb-3 col-3">
                                            <label class="form-label">Total Amount</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $items->totalamount}}" disabled/>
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