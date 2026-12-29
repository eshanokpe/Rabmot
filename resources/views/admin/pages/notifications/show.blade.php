@extends('admin.layouts.app')
@section('content')
    <div class="page-wrapper">
        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col">
                        <div class="page-pretitle">Notification</div>
                        <h2 class="page-title">{{ $notification->title ?? 'Notification' }}</h2>
                    </div>
                    <div class="col-auto ms-auto d-print-none">
                        <a href="{{ route('admin.notificationList') }}" class="btn btn-outline-secondary">Back</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="page-body">
            <div class="container-xl">
                <div class="card">
                    <div class="card-body">
                        <p>{{ strip_tags($notification->message ?? 'No details available') }}</p>
                        <p class="text-muted mb-0">
                            {{ collect([$notification->fullname, $notification->user_email])->filter()->implode(' · ') }}<br>
                            {{ $notification->created_at?->format('F j, Y, g:i a') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
