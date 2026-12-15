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
                            Edit Agent Account
                       </h2>

                    </div>
                    <div class="col-auto ms-auto d-flex gap-2">
                        <a href="{{ route('admin.agent.show', ['id' => encrypt($items->id)]) }}" class="btn btn-outline-secondary">
                            Back to Profile
                        </a>
                        <a href="{{ route('admin.agents') }}" class="btn btn-outline-secondary">
                            All Agents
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
                                <h3 class="card-title">Edit  Agent Account 
                                    @include('admin.partials.agentStatusBadge', ['agent' => $items])
                                </h3>
                            </div>
                            @if ($errors->any())
                                <div class="alert alert-danger">
                                    <ul class="mb-0">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            @if(session('error'))
                               <div class="alert alert-danger" id="error-alert">
                                   {{ session('error') }}
                                </div>
                           @endif
                           <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    var errorAlert = document.getElementById('error-alert');
                            
                                    if (errorAlert) {
                                        setTimeout(function() {
                                            errorAlert.style.display = 'none';
                                        }, 5000);
                                    }
                                });
                            </script>
                           @if(session('success'))
                                <div class="alert alert-success" id="success-alert">
                                    {{ session('success') }}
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
                                
                                <form class="form-fieldset"  method="POST" action="{{ route('admin.agent.update',['id' => $items->id]) }}" id="statusForm" enctype="multipart/form-data">
                                    @csrf
                                    @method('PUT')
                                    <div class="row">
                                        <div class="mb-2 col-6">
                                            <label class="form-label required">Username</label>
                                            <input type="text" name="username" class="form-control" autocomplete="off" required value="{{$items->username}}"/>
                                        </div>
                                        <div class="mb-2 col-6">
                                            <label class="form-label required">Emall Address</label>
                                            <input type="email" name="email" class="form-control"  autocomplete="off"value="{{$items->email}}"  required/>
                                        </div>

                                        <div class="mb-2 col-6">
                                            <label class="form-label required">Full Name</label>
                                            <input type="text" name="fullname" class="form-control"  autocomplete="off" value="{{$items->fullname}}" required/>
                                        </div>

                                        <div class="mb-2 col-6">
                                            <label class="form-label">Phone Number</label>
                                            <input type="tel" name="phone_no" class="form-control" autocomplete="off" required value="{{$items->phone_no}}"/>
                                        </div>

                                        <div class="mb-2 col-6">
                                            <label class="form-label">Location</label>
                                            <input type="text" class="form-control" name="location" autocomplete="off" required value="{{$items->location}}"/>
                                        </div>

                                        <div class="mb-2 col-6">
                                            <label class="form-label">Gender</label>
                                            <select  class="form-select" id="select-option" name="gender">
                                                <option value="male" @if ($items->gender == 'male') selected @endif>Male</option>
                                                <option value="female" @if ($items->gender == 'female') selected @endif>Female</option>
                                            </select>
                                        </div>
                                        <div class="mb-3 col-3">
                                            <label class="form-label">Status</label>
                                            <select  class="form-select" name="status" id="status-select">
                                                @if ($items->approval_status !== 'approved')
                                                    {{-- Activation happens by approving the application on Agent Approvals. --}}
                                                    <option value="{{ $items->status }}" selected>{{ $items->status === 'rejected' ? 'Rejected' : 'Pending Approval' }}</option>
                                                @else
                                                <option value="active" @if ($items->status == 'active') selected @endif>Approve</option>
                                                <option value="disable" @if ($items->status == 'disable') selected @endif>Suspended</option>
                                                @endif
                                                <option value="delete" @if ($items->status == 'delete') selected @endif>Delete</option>
                                            </select>
                                        </div>
                                        @if ($items->approval_status !== 'approved')
                                            <div class="mb-3 col-9 d-flex align-items-end">
                                                <div class="alert alert-warning mb-0 w-100 d-flex flex-wrap align-items-center gap-2">
                                                    <span class="me-auto">
                                                        {{ $items->approval_status === 'rejected'
                                                            ? 'This application was rejected. To approve it instead, review it on Agent Approvals.'
                                                            : 'This agent is waiting for approval. Approve or reject the application on Agent Approvals.' }}
                                                    </span>
                                                    <a href="{{ route('admin.agentApprovals.show', ['id' => encrypt($items->id)]) }}" class="btn btn-warning btn-sm">Review Application</a>
                                                </div>
                                            </div>
                                        @endif 
                                       

                                        {{-- Identity documents: optional here; upload only to add a missing file or replace one. --}}
                                        <div class="col-12 mt-2 mb-2">
                                            <h4 class="mb-0">Identity Verification</h4>
                                            <small class="text-muted">Leave a file empty to keep the one on record.</small>
                                        </div>
                                        <div class="mb-3 col-6 col-lg-4">
                                            <label class="form-label">Means of Identification</label>
                                            <select name="means_of_identification_type" class="form-select @error('means_of_identification_type') is-invalid @enderror">
                                                <option value="" @selected(!old('means_of_identification_type', $items->means_of_identification_type))>Choose ID Type</option>
                                                @foreach (['national_id' => 'National ID', 'drivers_license' => "Driver's License", 'voters_card' => "Voter's Card", 'international_passport' => 'International Passport'] as $value => $label)
                                                    <option value="{{ $value }}" @selected(old('means_of_identification_type', $items->means_of_identification_type) == $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            @error('means_of_identification_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                        <div class="mb-3 col-6 col-lg-4">
                                            <label class="form-label">{{ $items->means_of_identification ? 'Replace ID Document' : 'Upload ID Document' }}</label>
                                            <input type="file" name="means_of_identification" class="form-control @error('means_of_identification') is-invalid @enderror" accept=".jpg,.jpeg,.png,.pdf">
                                            <small class="form-hint">
                                                JPG, PNG or PDF. Max 9MB.
                                                @if ($items->means_of_identification)
                                                    On record: <a href="#" data-bs-toggle="modal" data-bs-target="#documentPreviewModal" data-preview-url="{{ route('admin.agentApprovals.download.meansOfId', ['id' => encrypt($items->id)]) }}" data-preview-title="ID Document">preview</a>
                                                @else
                                                    <span class="text-warning">None on record.</span>
                                                @endif
                                            </small>
                                            @error('means_of_identification') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                        <div class="mb-3 col-6 col-lg-4">
                                            <label class="form-label">{{ $items->passport_photograph ? 'Replace Passport Photograph' : 'Upload Passport Photograph' }}</label>
                                            <input type="file" name="passport_photograph" class="form-control @error('passport_photograph') is-invalid @enderror" accept=".jpg,.jpeg,.png">
                                            <small class="form-hint">
                                                JPG or PNG. Max 9MB.
                                                @if ($items->passport_photograph)
                                                    On record: <a href="#" data-bs-toggle="modal" data-bs-target="#documentPreviewModal" data-preview-url="{{ route('admin.agentApprovals.download.passport', ['id' => encrypt($items->id)]) }}" data-preview-title="Passport Photograph">preview</a>
                                                @else
                                                    <span class="text-warning">None on record.</span>
                                                @endif
                                            </small>
                                            @error('passport_photograph') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>

                                        <div class="row">
                                            <div class="mb-3 col-6">
                                                <button type="submit" class="btn btn-primary ms-auto">Update Account</button>
                                                <a href="{{ route('admin.agent.show', ['id' => encrypt($items->id)]) }}" class="btn btn-outline-secondary ms-2">Cancel</a> 
                                            </div>
                                        </div>
                                    </div>
                                </form>
                                <script>
                                    document.getElementById('status-select').addEventListener('change', function() {
                                        if (this.value === 'delete') {
                                            if (!confirm('Are you sure you want to delete this user?')) {
                                                this.value = '{{ $items->status }}';
                                            }
                                        }
                                    });
                                
                                    document.getElementById('statusForm').addEventListener('submit', function(event) {
                                        const status = document.getElementById('status-select').value;
                                        if (status === 'delete' && !confirm('Are you sure you want to delete this user?')) {
                                            event.preventDefault(); 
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