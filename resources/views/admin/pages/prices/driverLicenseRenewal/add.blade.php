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
                    
                   
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Add Driver License Renewal Price</h3>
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
                           
                            <form action="{{ route("admin.driverLicenseRenewal.store") }}" method="POST" >
                                @csrf 
                                <div class="row">
                                        <div class="col-4">
                                            
                                        </div>
                                        <div class="col-8">
                                            <div class="mb-3 col-4">
                                                        <label class="form-label required">State</label>
                                                <select required name="stateId" class="form-select">
                                                <option disabled selected>-select-</option>
                                                    @foreach ($states as $state)
                                                        <option value="{{ $state->id }}">{{ $state->name }}</option>  
                                                    @endforeach
                                                </select>
                                            </div>
                                            
                                            <div class="mb-3 col-4">
                                                <label class="form-label required">Year Type </label>
                                                <input type="number" name="yearType" class="form-control"  autocomplete="off"/>
                                            </div>
                                            <div class="mb-3 col-4">
                                                <label class="form-label required">Amount</label>
                                                <input type="number" name="amount" class="form-control"  autocomplete="off"/>
                                            </div>
                                            
                                            <div class="mb-3 col-4">
                                            <label class="form-label">   .</label>
                                                <button type="submit" class="btn btn-primary ms-auto">Add  Price</button>    
                                            </div>
                                        </div>
                                        <div class="col-4"></div>
                                    
                                </div>
                            </form>
                            
                            
                        </div>

                    </div>

                

            </div>

        </div>

     
    </div>
</div>

@endsection