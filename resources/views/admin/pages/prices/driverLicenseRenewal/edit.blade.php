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
                            Master Admin
                        </h2>
                    </div>
                    <div class="col-auto ms-auto d-print-none" data-back-top>
                        <a href="{{ route('admin.driverLicenseRenewal.index') }}" class="btn btn-outline-secondary">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 12l14 0"/><path d="M5 12l6 6"/><path d="M5 12l6 -6"/></svg>
                            Back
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
                                <h3 class="card-title">Edit Driver License Renewal Price</h3>
                            </div>
                             @if(session('success'))
                                <div class="alert alert-success" id="success-alert">
                                    {{ session('success') }}
                                </div>
                            @endif
                            @if(session('error'))
                                <div class="alert alert-danger" id="success-alert">
                                    {{ session('error') }}
                                </div>
                            @endif
                            <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    var successAlert = document.getElementById('success-alert');
                                    if (successAlert) {
                                        setTimeout(function() {
                                            successAlert.style.display = 'none';
                                        }, 5000); 
                                    }
                                });
                            </script>
                            <div class="col-12 mt-2 ps-2">
                                <form action="{{ route("admin.driverLicenseRenewal.update", $data->id) }}" method="POST">
                                     @csrf 
                                     @method('PUT')
                                    <div class="row">
                                        <div class="col-2">
                                            
                                        </div>
                                        <div class="col-7">
                                            <input type="hidden" name="id" class="form-control" value="{{ $data->id}}"  autocomplete="off"/>
                                             <div class=" mb-3">
                                                <label class="form-label">State</label>
                                                <select class="form-select" name="stateId">
                                                    <option selected disabled>-select state-</option>
                                                    @foreach ($states as $state)
                                                        <option value="{{ $state->id }}" {{ $data->state_id == $state->id ? 'selected' : '' }}>{{ $state->name }}</option>
                                                    @endforeach
                                                </select>

                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label required">Year Type </label>
                                                <input type="text" name="yearType" class="form-control" value="{{ $data->years_type}}" autocomplete="off"/> 
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label required">Cost</label>
                                                <input type="number" name="amount" class="form-control"  value="{{ $data->amount}}" autocomplete="off"/>
                                            </div>
                                            
                                            <div class="mb-3">
                                            <label class="form-label">   </label>
                                                <button type="submit" class="btn btn-primary ms-auto">Update Price</button>    
                                            </div>
                                        </div>
                                        <div class="col-2">
                                            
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

@endsection