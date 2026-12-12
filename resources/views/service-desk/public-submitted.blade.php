@extends('service-desk.public-layout')

@section('title', 'Request Submitted | MHIS HUB Service Desk')

@section('content')
<header class="sd-public-hero"><h1>Your request has been submitted</h1><p>The school team will review your request and forward it to the appropriate staff.</p></header>
<div class="sd-public-body">
    <div class="sd-public-alert success">Save the tracking link below. This link is required to view your request; do not share it with others.</div>
    <div class="sd-public-ticket">{{ $serviceRequest->ticket_number }}</div>
    <p><strong>{{ $serviceRequest->subject }}</strong><br><span style="color:#65758b">{{ $serviceRequest->category?->name }} · {{ $serviceRequest->created_at->format('d M Y, H:i') }}</span></p>
    <p><span class="sd-public-status">{{ str_replace('_', ' ', $serviceRequest->status) }}</span></p>
    <a class="sd-public-btn" style="width:100%" href="{{ route('service-desk.parent.track', ['token' => $token]) }}">Open request tracking</a>
    <p style="font-size:12px;color:#65758b;margin:14px 0 0">You can also bookmark this page. We cannot recover the link if it is lost.</p>
</div>
@endsection
