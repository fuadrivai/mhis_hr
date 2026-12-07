@extends('service-desk.public-layout')

@section('title', 'Lacak Request | MHIS HUB Service Desk')

@section('content')
<header class="sd-public-hero"><h1>Lacak permintaan Anda</h1><p>Gunakan tautan pelacakan atau masukkan token yang diberikan saat request dibuat.</p></header>
<div class="sd-public-body">
    @if ($errors->any())<div class="sd-public-alert">Token tidak ditemukan atau formatnya tidak sesuai. Periksa kembali tautan pelacakan Anda.</div>@endif
    <form method="POST" action="{{ route('service-desk.parent.track.lookup') }}">
        @csrf
        <div class="sd-public-field"><label for="tracking_token">Token pelacakan *</label><input id="tracking_token" name="tracking_token" value="{{ old('tracking_token') }}" required minlength="40" maxlength="80" autocomplete="off"></div>
        <button type="submit" class="sd-public-btn">Lihat status</button>
    </form>
    <p style="font-size:12px;color:#65758b;margin-top:18px">Token pelacakan bersifat pribadi. Jangan mengirimkannya di grup atau membagikannya kepada pihak lain.</p>
</div>
@endsection
