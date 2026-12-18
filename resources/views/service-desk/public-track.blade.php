@extends('service-desk.public-layout')

@section('title', 'Status Request | MHIS HUB Service Desk')

@section('content')
<header class="sd-public-hero"><h1>Request status</h1><p>Here are the latest updates from the school team.</p></header>
<div class="sd-public-body">
    @if (session('success'))<div class="sd-public-alert success">{{ session('success') }}</div>@endif
    <div class="sd-public-ticket">{{ $serviceRequest->ticket_number }}</div>
    <h2 style="font-size:19px;margin:17px 0 4px">{{ $serviceRequest->subject }}</h2>
    <p style="margin:0;color:#65758b">{{ $serviceRequest->category?->name }} / {{ $serviceRequest->subcategory?->name }} · Submitted {{ $serviceRequest->created_at->format('d M Y, H:i') }}</p>
    <div style="display:flex;flex-wrap:wrap;gap:8px;margin:14px 0 18px"><span class="sd-public-status">{{ str_replace('_', ' ', $serviceRequest->status) }}</span>@if ($serviceRequest->department)<span class="sd-public-status">{{ $serviceRequest->department->name }}</span>@endif</div>
    <div class="sd-public-note"><strong>Information you submitted</strong><p style="white-space:pre-wrap;margin:8px 0 0">{{ $serviceRequest->description }}</p></div>
    <h3 style="font-size:15px;font-weight:800">Messages from the team</h3>
    @forelse ($serviceRequest->comments as $comment)
        <div class="sd-public-message"><strong>{{ $comment->author_name }}</strong><p>{{ $comment->body }}</p><small style="color:#718096">{{ $comment->created_at->format('d M Y, H:i') }}</small></div>
    @empty
        <p style="color:#65758b;font-size:13px">No replies yet. Please check back later.</p>
    @endforelse
    @if (!in_array($serviceRequest->status, ['closed', 'cancelled'], true))
        <form method="POST" action="{{ route('service-desk.parent.comments.store', ['token' => $token]) }}" style="margin-top:22px">
            @csrf
            <div class="sd-public-field"><label for="body">Send additional information / reply</label><textarea id="body" name="body" required maxlength="5000" placeholder="Write a message to the school team..."></textarea></div>
            <button type="submit" class="sd-public-btn">Send message</button>
        </form>
    @else
        <div class="sd-public-note" style="margin-top:20px">This request is closed and no longer accepts replies.</div>
    @endif
    <h3 style="font-size:15px;font-weight:800;margin-top:26px">Request activity</h3>
    <div class="sd-public-history">
        @foreach ($serviceRequest->histories as $history)
            <div class="sd-public-history-item"><strong>{{ ucfirst(str_replace('_', ' ', $history->event)) }}</strong><div style="color:#718096;font-size:12px">{{ $history->created_at->format('d M Y, H:i') }}</div></div>
        @endforeach
    </div>
</div>
@endsection
