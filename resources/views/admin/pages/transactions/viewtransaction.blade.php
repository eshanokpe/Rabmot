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
                            View Transaction Details
                        </h2>
                    </div>
                    <div class="col-auto ms-auto d-print-none" data-back-top>
                        <a href="{{route('admin.transactions')}}" class="btn btn-outline-secondary">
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
                                <h3 class="card-title">Transaction Details</h3>                           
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
                                <form class="form-fieldset">
                                    <div class="row">
                                        <div class="mb-3 col-3">
                                            <label class="form-label required">Full name</label>
                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->full_name}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label required">Email</label>
                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->email}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label required">Process ID</label>
                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->process_id}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label required">Process Type</label>
                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->process_type}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label required">Payment Reference</label>
                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->paymentReference}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label required">Transaction ID</label>
                                            <input type="text" class="form-control" autocomplete="off" value="{{ $items->trans_id}}" disabled/>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label required">Process ID</label>
                                            <input type="text" class="form-control"  autocomplete="off" value="{{ $items->process_id}}" disabled/>
                                        </div>                   
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Payment Date</label>
                                            @php

                                                $date = \Carbon\Carbon::parse($items->created_at);
 
                                            @endphp
                                            <input type="text" class="form-control" autocomplete="off"  value="{{ $date->format('F j, Y') }}" disabled/>
                                        </div>                     

                                        <div class="mb-3 col-3">
                                            <label class="form-label">Amount</label>
                                            <input type="text" class="form-control" autocomplete="off"  value="₦{{ number_format($items->amount, 2, '.',',') }}" disabled/>
                                        </div>

                                        @if ($items->wallet_amount > 0)
                                            <div class="mb-3 col-3">
                                                <label class="form-label">Wallet credit used</label>
                                                <input type="text" class="form-control" autocomplete="off"  value="₦{{ number_format($items->wallet_amount - $items->wallet_shortfall, 2, '.',',') }}" disabled/>
                                                @if ($items->wallet_shortfall > 0)
                                                    <small class="text-danger">₦{{ number_format($items->wallet_shortfall, 2, '.',',') }} short: this credit had already been spent on another order.</small>
                                                @endif
                                            </div>
                                        @endif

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