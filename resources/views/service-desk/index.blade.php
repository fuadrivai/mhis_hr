@extends('layouts.main-layout')

@section('content-class')
    @include('service-desk._styles')
@endsection

@section('content-child')
<div class="col-md-12 sd-page">
    @include('service-desk._navigation')
    <div class="sd-hero">
        <div><h1>My Requests</h1><p>Track all your support requests in one place.</p></div>
        <a href="{{ route('service-desk.requests.create') }}" class="btn btn-default"><i class="fa fa-plus"></i> New request</a>
    </div>
    <div class="sd-card">
        <div class="sd-card-head"><h2><i class="fa fa-list-alt"></i> Request history</h2><span class="sd-muted">{{ $requests->total() }} request</span></div>
        @if (session('success'))<div class="alert alert-success" style="margin:15px 20px 0">{{ session('success') }}</div>@endif
        <div class="sd-desktop-table table-responsive">
            <table class="table sd-table">
                <thead><tr><th>Number</th><th>Request</th><th>Category</th><th>Status</th><th>Created</th><th></th></tr></thead>
                <tbody>
                @forelse ($requests as $item)
                    <tr>
                        <td><span class="sd-ticket">{{ $item->ticket_number }}</span></td>
                        <td><span class="sd-subject">{{ $item->subject }}</span><br><span class="sd-muted">Priority {{ $item->priority }}</span></td>
                        <td>{{ $item->category?->name ?? '—' }} / {{ $item->subcategory?->name ?? '—' }}</td>
                        <td><span class="sd-pill {{ $item->status }}">{{ str_replace('_', ' ', ucfirst($item->status)) }}</span></td>
                        <td>{{ $item->created_at->format('d M Y') }}</td>
                        <td><a class="btn btn-xs btn-default" href="{{ route('service-desk.requests.show', $item) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center" style="padding:42px!important"><i class="fa fa-inbox fa-2x" style="color:#9aa9bd"></i><h4>No requests yet</h4><p class="sd-muted">If you need help, submit your first request.</p><a class="btn sd-action" href="{{ route('service-desk.requests.create') }}">New request</a></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="sd-mobile-list">
            @forelse ($requests as $item)
                <div class="sd-mobile-item">
                    <div class="clearfix"><span class="sd-ticket">{{ $item->ticket_number }}</span><span class="sd-pill {{ $item->status }} pull-right">{{ str_replace('_', ' ', ucfirst($item->status)) }}</span></div>
                    <div class="sd-subject" style="margin:8px 0 3px">{{ $item->subject }}</div>
                    <div class="sd-muted">{{ $item->category?->name }} / {{ $item->subcategory?->name }} · {{ $item->created_at->format('d M Y') }}</div>
                    <a href="{{ route('service-desk.requests.show', $item) }}" class="btn btn-default btn-sm" style="margin-top:10px">View details</a>
                </div>
            @empty
                <div class="sd-mobile-item text-center"><h4>No requests yet</h4><a class="btn sd-action" href="{{ route('service-desk.requests.create') }}">New request</a></div>
            @endforelse
        </div>
        <div class="text-center">{{ $requests->links() }}</div>
    </div>
</div>
@endsection
