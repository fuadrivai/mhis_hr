@extends('layouts.main-layout')

@section('content-class')
    @include('service-desk._styles')
@endsection

@section('content-child')
<div class="col-md-12 sd-page">
    @include('service-desk._navigation')
    <div class="sd-hero"><div><h1>Antrean Petugas</h1><p>Request yang menjadi tanggung jawab Anda atau departemen Anda.</p></div></div>
    <div class="sd-card">
        <div class="sd-card-head"><h2><i class="fa fa-inbox"></i> Request masuk</h2><span class="sd-muted">{{ $requests->total() }} request</span></div>
        <div class="sd-desktop-table table-responsive">
            <table class="table sd-table">
                <thead><tr><th>Nomor</th><th>Request</th><th>Pemohon</th><th>Departemen / PIC</th><th>Prioritas</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($requests as $item)
                    <tr>
                        <td><a class="sd-ticket" href="{{ route('service-desk.requests.show', $item) }}">{{ $item->ticket_number }}</a></td>
                        <td><a class="sd-subject" href="{{ route('service-desk.requests.show', $item) }}">{{ $item->subject }}</a><br><span class="sd-muted">{{ $item->category?->name }}</span></td>
                        <td>{{ $item->requester_name }}<br><span class="sd-muted">{{ ucfirst($item->requester_type) }} · {{ $item->branch?->name }}</span></td>
                        <td>{{ $item->department?->name ?? 'Belum ditentukan' }}<br><span class="sd-muted">{{ $item->assignedUsers->pluck('name')->implode(', ') ?: 'Belum ada PIC' }}</span></td>
                        <td><span class="sd-pill {{ $item->priority }}">{{ ucfirst($item->priority) }}{{ $item->requester_type === 'employee' ? ($item->priority_verified ? ' · diverifikasi' : ' · usulan') : '' }}</span></td>
                        <td><span class="sd-pill {{ $item->status }}">{{ str_replace('_', ' ', ucfirst($item->status)) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center" style="padding:42px!important"><i class="fa fa-check-circle fa-2x" style="color:#56a67f"></i><h4>Antrean kosong</h4><p class="sd-muted">Belum ada request yang perlu ditangani.</p></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="sd-mobile-list">
            @forelse ($requests as $item)
                <div class="sd-mobile-item"><a href="{{ route('service-desk.requests.show', $item) }}" class="sd-ticket">{{ $item->ticket_number }}</a><span class="sd-pill {{ $item->status }} pull-right">{{ str_replace('_', ' ', ucfirst($item->status)) }}</span><div class="sd-subject" style="margin:8px 0">{{ $item->subject }}</div><div class="sd-muted">{{ $item->requester_name }} · {{ $item->department?->name }}</div><a href="{{ route('service-desk.requests.show', $item) }}" class="btn btn-default btn-sm" style="margin-top:10px">Tangani request</a></div>
            @empty
                <div class="sd-mobile-item text-center"><h4>Antrean kosong</h4></div>
            @endforelse
        </div>
        <div class="text-center">{{ $requests->links() }}</div>
    </div>
</div>
@endsection
