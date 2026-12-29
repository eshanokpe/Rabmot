@extends('admin.layouts.app')
@section('content')
    <div class="page-wrapper">
        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="page-pretitle">Overview</div>
                <h2 class="page-title">Notifications</h2>
            </div>
        </div>
        <div class="page-body">
            <div class="container-xl">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">{{ number_format($unreadCount) }} unread</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table card-table table-vcenter">
                            <thead>
                                <tr>
                                    <th class="w-1">S/N</th>
                                    <th>Notification</th>
                                    <th>From</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($notificationsIndex as $notification)
                                    <tr>
                                        <td class="text-muted">{{ $notificationsIndex->firstItem() + $loop->index }}</td>
                                        <td>
                                            <div class="{{ $notification->read_at ? '' : 'fw-bold' }}">{{ $notification->title ?? 'Notification' }}</div>
                                            <div class="text-muted">{{ Str::limit(strip_tags($notification->message ?? ''), 150) }}</div>
                                        </td>
                                        <td>{{ $notification->fullname ?: $notification->user_email }}</td>
                                        <td class="text-nowrap">{{ $notification->created_at?->format('F j, Y, g:i a') }}</td>
                                        <td><span class="badge {{ $notification->read_at ? 'bg-secondary' : 'bg-green' }}">{{ $notification->read_at ? 'Read' : 'Unread' }}</span></td>
                                        <td><a href="{{ route('admin.markAsRead', $notification->id) }}" class="btn btn-sm">View</a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-muted">No notifications yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer">{{ $notificationsIndex->links() }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
