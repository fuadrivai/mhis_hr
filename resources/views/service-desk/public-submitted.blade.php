@extends('service-desk.public-layout')

@section('title', 'Request Terkirim | MHIS HUB Service Desk')

@section('content')
<header class="sd-public-hero"><h1>Permintaan Anda sudah terkirim</h1><p>Tim sekolah akan meninjau dan meneruskannya kepada petugas yang tepat.</p></header>
<div class="sd-public-body">
    <div class="sd-public-alert success">Simpan tautan pelacakan di bawah ini. Tautan ini adalah kunci untuk melihat perkembangan request; jangan bagikan kepada orang lain.</div>
    <div class="sd-public-ticket">{{ $serviceRequest->ticket_number }}</div>
    <p><strong>{{ $serviceRequest->subject }}</strong><br><span style="color:#65758b">{{ $serviceRequest->category?->name }} · {{ $serviceRequest->created_at->format('d M Y, H:i') }}</span></p>
    <p><span class="sd-public-status">{{ str_replace('_', ' ', $serviceRequest->status) }}</span></p>
    <a class="sd-public-btn" style="width:100%" href="{{ route('service-desk.parent.track', ['token' => $token]) }}">Buka pelacakan request</a>
    <p style="font-size:12px;color:#65758b;margin:14px 0 0">Anda juga dapat menyimpan halaman ini sebagai bookmark. Kami tidak dapat memulihkan tautan jika hilang.</p>
</div>
@endsection
