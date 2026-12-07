<div class="sd-shortcuts">
    <a class="btn btn-default sd-secondary" href="{{ route('service-desk.index') }}"><i class="fa fa-ticket"></i> Request Saya</a>
    <a class="btn btn-default sd-secondary" href="{{ route('service-desk.requests.create') }}"><i class="fa fa-plus"></i> Buat Request</a>
    @if (auth()->user()->canAccessServiceDeskInbox())
        <a class="btn btn-default sd-secondary" href="{{ route('service-desk.inbox') }}"><i class="fa fa-inbox"></i> Antrean Petugas</a>
    @endif
</div>
<style>.sd-shortcuts{display:flex;flex-wrap:wrap;gap:8px;margin:-4px 0 16px}.sd-shortcuts .btn{background:#fff;border-color:#e0e7f0;color:#31527f}.sd-shortcuts .btn:hover{background:#f0f5ff}</style>
