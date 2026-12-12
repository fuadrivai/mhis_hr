@extends('service-desk.public-layout')

@section('title', 'Track Request | MHIS HUB Service Desk')

@section('content')
<header class="sd-public-hero"><h1>Track your request</h1><p>Use the tracking link or enter the token provided when the request was created.</p></header>
<div class="sd-public-body">
    @if ($errors->any())<div class="sd-public-alert">The token was not found or has an invalid format. Please check your tracking link.</div>@endif
    <form method="POST" action="{{ route('service-desk.parent.track.lookup') }}">
        @csrf
        <div class="sd-public-field"><label for="tracking_token">Tracking token *</label><input id="tracking_token" name="tracking_token" value="{{ old('tracking_token') }}" required minlength="40" maxlength="80" autocomplete="off"></div>
        <button type="submit" class="sd-public-btn">View status</button>
    </form>
    <p style="font-size:12px;color:#65758b;margin-top:18px">Your tracking token is private. Do not share it in groups or with others.</p>
</div>
@endsection
