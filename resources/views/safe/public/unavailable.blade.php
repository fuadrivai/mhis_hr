@extends('safe.public._layout')

@section('page_title', 'MHIS S.A.F.E. | QR Link Unavailable')

@section('content')
<section class="card" style="padding: 36px 28px; text-align:center;">
    <div style="width:62px; height:62px; margin:0 auto 14px; border-radius:999px; background:var(--amber-soft); color:var(--amber); display:flex; align-items:center; justify-content:center; font-size:28px; font-weight:800;">!</div>
    <h1 style="margin:0 0 8px; color:var(--maroon); font-size:24px;">
        QR Link Unavailable or Expired
    </h1>
    <p style="margin:0 auto 22px; max-width:500px; color:var(--muted);">
        The QR code you scanned may have been rotated or deactivated. You can still submit a report using our general reporting form below.
    </p>
    <a href="{{ route('safe.public.report') }}" class="pill-link" style="background:var(--sage); color:#fff; border-color:var(--sage); padding:11px 22px;">
        Open S.A.F.E. Reporting Form &rarr;
    </a>
</section>
@endsection
