@extends('user.layouts.app') 
@section('content') 
	<!-- wrapper -->
	<div class="wrapper">
		<!--page-wrapper--> 
		<div class="page-wrapper">
			<!--page-content-wrapper-->
			<div class="page-content-wrapper">
				<div class="page-content"> 
					<!--breadcrumb-->
					<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3"> 
						<div class="breadcrumb-title pe-3">Wallet</div>
						<div class="ps-3">
							<nav aria-label="breadcrumb">
								<ol class="breadcrumb mb-0 p-0">
									<li class="breadcrumb-item"><a href="{{ route('agent.index') }}"><i class="bx bx-car"></i></a>
									</li>
									<li class="breadcrumb-item active" aria-current="page">My Wallet <i class="bx bx-wallet" style="color:green;"></i></li>
								</ol>
							</nav>
						</div> 
						
					</div>
					<!--end breadcrumb-->
                    <div class="user-profile-page">
                        <div class="card">
						<div class="card-body">
							<div class="card-title">
								<h4 class="mb-0">My Wallet</h4>
							</div>
							<hr/>
							<div class="row">
								@if (session('success'))
									<div class="col-sm-12">
										<div class="alert alert-success alert-dismissible fade show" role="alert">
											{{ session('success') }}
											<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
										</div>

									</div>
								@endif
								@if (session('error'))
									<div class="col-sm-12">
										<div class="alert alert-danger alert-dismissible fade show" role="alert">
											{{ session('error') }}
											<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
										</div>

									</div>
								@endif
                                <div class="col-xl-4 col-md-6 p-2">
                                    <div class="card card-stats">
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col">
                                                    <h6 class="mb-1 text-muted">Wallet balance</h6>
                                                    <span class="mb-0 h5 font-weight-bold">₦ {{number_format($walletBalance, 2,'.',',')}}</span>
                                                </div>
                                                <div class="col-auto">
                                                    <div class="">
                                                        <i class="bx bx-wallet" style="font-size: 24px;"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-6 p-2">
                                    <div class="card card-stats">
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col">
                                                    <h6 class="mb-1 text-muted">Total Earnings</h6>
                                                    <span class="mb-0 h5 font-weight-bold">₦ {{number_format($totalEarning, 2,'.',',')}}</span>
                                                </div>
                                                <div class="col-auto">
                                                    <div class="">
                                                        <i class="bx bxs-coin-stack" style="font-size: 24px;"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-6 p-2">
                                    <div class="card card-stats">
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col">
                                                    <h6 class="mb-1 text-muted">Total Spent</h6>
                                                    <span class="mb-0 h5 font-weight-bold">₦ {{number_format($totalSpent, 2,'.',',')}}</span>
                                                </div>
                                                <div class="col-auto">
                                                    <div class="">
                                                        <i class="bx bx-wallet" style="font-size: 24px;"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-12 p-2">
                                    <div class="card card-stats">
                                        <div class="card-body">
                                            <div class="card-title">
                								<h5 class="mb-0">Wallet History</h5>
                								<p class="text-muted">Wallet credit can be used to pay for your orders at checkout.</p>
                								<div class="table-responsive">
                    								<table id="example" class="table table-striped table-bordered" style="width:100%">
                    									<thead>
                    										<tr>
                                                                <th>S/N</th>
                    											<th>Amount(NGN)</th>
                    											<th>Details</th>
                    											<th>Date</th>
                    											
                    										</tr>
                    									</thead>
                    									<tbody>
															@php
																$serial = 1;
															@endphp
															@foreach ($items as $item)
																<tr>
																	<td>{{$serial ++}}</td>
																	<td class="{{ $item->amount < 0 ? 'text-danger' : 'text-success' }}">{{ $item->amount < 0 ? '-' : '+' }}₦{{ number_format(abs((float) $item->amount), 2, '.', ',') }}</td>
																	<td>{{ $item->amount < 0 ? 'Used on order '.$item->order_number : 'Wallet credit' }}</td>
																	<td>
																		@php							
																			$date = \Carbon\Carbon::parse($item->created_at);							
																		@endphp							
																		{{ $date->format('F j, Y H:i:s A') }}							
																	</td>
																</tr>
															@endforeach
                    									   
                    									</tbody>
                    								</table>
                    								@if ($items->isEmpty())
                    									<p class="text-muted">No wallet activity yet.</p>
                    								@endif
                    				            </div>
                							</div>
                						</div>
				                    </div>
				                </div>
				            </div>
				        </div>
				    </div>
				    </div>
					
				</div>
			</div>
			<!--end page-content-wrapper-->
			
		
		</div>
		<!--end page-wrapper-->
	</div>
@endsection