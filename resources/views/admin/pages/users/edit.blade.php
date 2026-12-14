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
                    <div class="col-auto ms-auto">
                        <a href="{{ route('admin.users') }}" class="btn btn-outline-secondary">Back to Users</a>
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
                                <h3 class="card-title">Edit User Account 
                                    @if ($items->status == 'disable')
                                        <span class="badge text-bg-secondary">Disabled</span>
                                    @else
                                        <span class="badge text-bg-success">Active</span>
                                    @endif

                                </h3>
                            </div>
                            <div class="col-12 mt-2 ps-2">
                                @php
                                    $phone   = old('phone', $items->phone ?: $fromApplications['phone']);
                                    $address = old('address', $items->address ?: $fromApplications['address']);
                                    $gender  = old('gender', $items->gender ?: $fromApplications['gender']);
                                    $prefilled = (!$items->phone && $fromApplications['phone'])
                                        || (!$items->address && $fromApplications['address'])
                                        || (!$items->gender && $fromApplications['gender']);
                                @endphp
                                @if (session('success'))
                                    <div class="alert alert-success me-2">{{ session('success') }}</div>
                                @endif
                                @if ($errors->any())
                                    <div class="alert alert-danger me-2">
                                        @foreach ($errors->all() as $error)
                                            <div>{{ $error }}</div>
                                        @endforeach
                                    </div>
                                @endif
                                @if ($prefilled)
                                    <div class="alert alert-info me-2">
                                        Some details below were taken from this customer's latest application. Click <strong>Update Account</strong> to save them to the profile.
                                    </div>
                                @endif
                                <form method="POST" action="{{ route('admin.users.updateStatus', $items->id) }}" class="form-fieldset" id="statusForm">
                                    @csrf
                                    @method('PUT')
                                    <div class="row">
                                        <div class="mb-3 col-6">
                                            <label class="form-label required">Full Name</label>
                                            <input type="text" value="{{ old('fullname', $items->fullname) }}" name="fullname" class="form-control" autocomplete="off" required/>
                                        </div>
                                        <div class="mb-3 col-6">
                                            <label class="form-label required">Email Address</label>
                                            <input type="email" value="{{ old('email', $items->email) }}" name="email" class="form-control" autocomplete="off" required/>
                                        </div>

                                        <div class="mb-3 col-6">
                                            <label class="form-label">Phone Number</label>
                                            <input type="tel" value="{{ $phone }}" name="phone" class="form-control" autocomplete="off" maxlength="18"/>
                                        </div>

                                        <div class="mb-3 col-6">
                                            <label class="form-label">Address</label>
                                            <input type="text" value="{{ $address }}" class="form-control" name="address" autocomplete="off"/>
                                        </div>
                                        <div class="mb-3 col-6">
                                            <label class="form-label">Gender</label>
                                            <select class="form-select" name="gender">
                                                <option value="" {{ !$gender ? 'selected' : '' }}>Not set</option>
                                                <option value="male" {{ $gender == 'male' ? 'selected' : '' }}>Male</option>
                                                <option value="female" {{ $gender == 'female' ? 'selected' : '' }}>Female</option>
                                                <option value="other" {{ $gender == 'other' ? 'selected' : '' }}>Other</option>
                                            </select>
                                        </div>

                                        <div class="mb-3 col-6">
                                            <label class="form-label">Account Status</label>
                                            <select name="status" class="form-select" id="status-select">
                                                <option value="active" {{ $items->status != 'disable' ? 'selected' : '' }}>Active</option>
                                                <option value="disable" {{ $items->status == 'disable' ? 'selected' : '' }}>Disabled</option>
                                                <option value="delete">Delete</option>
                                            </select>
                                            <small class="form-hint">
                                                <strong>Active</strong>: the customer can log in and use their dashboard.
                                                <strong>Disabled</strong>: the customer can't log in; their orders and records are kept.
                                                <strong>Delete</strong>: permanently removes the account.
                                            </small>
                                        </div>
                                        @if (Auth::guard('admin')->user()?->hasPermission('manage-users'))
                                        <div class="mb-3 col-12">
                                            <div class="d-flex gap-2">
                                                <button type="submit" class="btn btn-primary">Update Account</button>
                                                <a href="{{ route('admin.users') }}" class="btn btn-outline-secondary">Cancel</a>
                                            </div>
                                        </div>
                                        @endif
                                    </div>
                                </form>

                                <script>
                                    document.getElementById('status-select').addEventListener('change', function() {
                                        if (this.value === 'delete') {
                                            if (!confirm('Are you sure you want to delete this user?')) {
                                                // If the user clicks "Cancel", reset the dropdown to its previous value.
                                                this.value = '{{ $items->status == 'disable' ? 'disable' : 'active' }}';
                                            }
                                        }
                                    });
                                
                                    document.getElementById('statusForm').addEventListener('submit', function(event) {
                                        const status = document.getElementById('status-select').value;
                                        if (status === 'delete' && !confirm('Are you sure you want to delete this user?')) {
                                            event.preventDefault(); // Prevent form submission if the user clicks "Cancel".
                                        }
                                    });
                                </script>
                                
                            </div>
                            
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection