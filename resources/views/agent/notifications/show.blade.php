@extends('agent.layouts.app') 

@section('content')
<style>
    .order-status {
        padding: 5px;
        border: 1px solid #ccc;
        margin: 5px;
        border-radius: 4px;
        align-items: center;
    }
     
    .pending {
        background-color: yellow  !important;
        color: black  !important;
    }

    .processing {
        background-color: orange  !important;
        color: white  !important;
    }

    .ready {
        background-color: blue !important; 
        color: white  !important;
    }

    .delivery {
        background-color: green  !important;
        color: white  !important;
    }

    .delivered {
        background-color: teal  !important;
        color: white  !important;
    }

</style>

<!-- wrapper -->
<div class="wrapper">
    
    <!--page-wrapper-->
    <div class="page-wrapper">

        <!--page-content-wrapper-->
        <div class="page-content-wrapper">
            <div class="page-content">
                <!--breadcrumb-->
                <div class="page-breadcrumb d-none d-md-flex align-items-center mb-3">
                    <div class="breadcrumb-title pe-3">Notification</div>
                    <div class="ps-3">
                        <nav aria-label="breadcrumb">
                           
                        </nav>
                    </div>
                    
                </div>
                <!--end breadcrumb-->
                <div class="user-profile-page">
                <div class="card">
                    <div class="card-body">
                        <div class="card-title d-flex align-items-center flex-wrap gap-2">
                            <h5 class="mb-0">Notification Details</h5>
                            <a href="{{ route('agent.notifications.index') }}" class="btn btn-outline-secondary btn-sm ms-auto">
                                <i class="bx bx-arrow-back"></i> Back to Notifications
                            </a>
                        </div>
                        
                        <div class="card-body">
                            <p><strong>Title:</strong> {{ $notification->title ?? 'Notification' }}</p>
                            <p><strong>Message:</strong> {{ strip_tags($notification->message ?? 'No details available') }}</p>
                            <p><strong>Date:</strong> {{ $notification->created_at->format('F j, Y, g:i a') }}</p>
                            <p><strong>Status:</strong> 
                                @if($notification->read_at)
                                    <span class="badge bg-success">Read</span>
                                @else
                                    <span class="badge bg-warning">Unread</span>
                                @endif
                            </p>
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