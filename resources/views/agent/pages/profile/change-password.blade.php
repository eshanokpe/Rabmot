@extends('agent.layouts.app')

@section('content')
	<div class="wrapper">
		<div class="page-wrapper">
			<div class="page-content-wrapper">
				<div class="page-content">
					<div class="page-breadcrumb d-none d-md-flex align-items-center mb-3">
						<div class="breadcrumb-title pe-3">Profile</div>
						<div class="ps-3">
							<nav aria-label="breadcrumb">
								<ol class="breadcrumb mb-0 p-0">
									<li class="breadcrumb-item"><a href="{{ route('agent.dashboard') }}"><i class='bx bx-home-alt'></i></a></li>
									<li class="breadcrumb-item active" aria-current="page">Change Password</li>
								</ol>
							</nav>
						</div>
					</div>

					<div class="row">
						<div class="col-12 col-lg-6">
							<div class="card radius-15">
								<div class="card-body">
									<h5 class="mb-1">Change Password</h5>
									<p class="text-muted mb-4">Use at least 8 characters. You will use the new password the next time you log in.</p>

									@if (session('success'))
										<div class="alert alert-success">{{ session('success') }}</div>
									@endif
									@if ($errors->any())
										<div class="alert alert-danger">
											<ul class="mb-0">
												@foreach ($errors->all() as $error)
													<li>{{ $error }}</li>
												@endforeach
											</ul>
										</div>
									@endif

									<form method="POST" action="{{ route('agent.changePassword.update') }}" autocomplete="off">
										@csrf
										@method('PUT')
										<div class="mb-3">
											<label class="form-label" for="current_password">Current Password</label>
											<input type="password" class="form-control @error('current_password') is-invalid @enderror" id="current_password" name="current_password" autocomplete="current-password" required>
										</div>
										<div class="mb-3">
											<label class="form-label" for="password">New Password</label>
											<input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" minlength="8" autocomplete="new-password" required>
										</div>
										<div class="mb-3">
											<label class="form-label" for="password_confirmation">Confirm New Password</label>
											<input type="password" class="form-control" id="password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password" required>
										</div>
										<button type="submit" class="btn btn-primary">Change Password</button>
									</form>

									<p class="text-muted small mt-3 mb-0">
										Forgotten your current password? Log out and use <b>Forgot password</b> on the login page.
									</p>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
@endsection
