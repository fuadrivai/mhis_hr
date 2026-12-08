@extends('layouts.main-layout')

@section('content-class')
    @include('service-desk._styles')
@endsection

@section('content-child')
<div class="col-md-12 sd-page">
    @include('service-desk._navigation')
    <div class="sd-hero">
        <div><h1>{{ $serviceRequest->subject }}</h1><p>{{ $serviceRequest->ticket_number }} · Dibuat {{ $serviceRequest->created_at->format('d M Y, H:i') }}</p></div>
        <span class="sd-pill {{ $serviceRequest->status }}" style="font-size:13px;padding:8px 13px">{{ str_replace('_', ' ', ucfirst($serviceRequest->status)) }}</span>
    </div>
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger"><strong>Ada isian yang perlu diperbaiki.</strong><ul style="margin:6px 0 0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="sd-detail-grid">
        <div>
            <div class="sd-card">
                <div class="sd-card-head"><h2><i class="fa fa-file-text-o"></i> Detail request</h2><span class="sd-pill {{ $serviceRequest->priority }}">{{ ucfirst($serviceRequest->priority) }}{{ $serviceRequest->requester_type === 'employee' ? ($serviceRequest->priority_verified ? ' · diverifikasi' : ' · usulan') : '' }}</span></div>
                <div class="sd-card-body">
                    <div class="sd-meta">
                        <div class="sd-meta-item"><small>Kategori</small><strong>{{ $serviceRequest->category?->name ?? '—' }}</strong></div>
                        <div class="sd-meta-item"><small>Departemen</small><strong>{{ $serviceRequest->department?->name ?? 'Belum ditentukan' }}</strong></div>
                        <div class="sd-meta-item"><small>Pemohon</small><strong>{{ $serviceRequest->requester_name }}</strong></div>
                        <div class="sd-meta-item"><small>Lokasi</small><strong>{{ $serviceRequest->location_label ?: ($serviceRequest->branch?->name ?? 'Tidak dicantumkan') }}</strong></div>
                        @if ($isStaff && $serviceRequest->requester_type === 'parent')
                            <div class="sd-meta-item"><small>Kontak orang tua</small><strong>{{ $serviceRequest->requester_email ?: $serviceRequest->requester_phone }}</strong></div>
                            @if ($serviceRequest->student_name)<div class="sd-meta-item"><small>Siswa</small><strong>{{ $serviceRequest->student_name }}{{ $serviceRequest->student_class ? ' · ' . $serviceRequest->student_class : '' }}</strong></div>@endif
                        @endif
                        @if ($isStaff && $serviceRequest->requester_type === 'employee')
                            <div class="sd-meta-item"><small>Email pemohon</small><strong>{{ $serviceRequest->requester_email }}</strong></div>
                        @endif
                    </div>
                    <div style="margin-top:20px"><strong>Deskripsi</strong><p style="white-space:pre-wrap;margin:8px 0 0">{{ $serviceRequest->description }}</p></div>
                    <div class="sd-help" style="margin-top:16px"><strong>Prioritas yang diusulkan:</strong> {{ ucfirst($serviceRequest->requested_priority) }}. Petugas dapat menyesuaikannya setelah meninjau dampak request.</div>
                    @if ($serviceRequest->attachments->isNotEmpty())
                        <div style="margin-top:20px">
                            <strong>Foto pendukung</strong>
                            <div style="display:flex;flex-wrap:wrap;gap:12px;margin-top:10px">
                                @foreach ($serviceRequest->attachments as $attachment)
                                    <a href="{{ route('service-desk.requests.attachments.show', [$serviceRequest, $attachment]) }}" target="_blank" rel="noopener" style="display:block;width:130px;text-decoration:none">
                                        <img src="{{ route('service-desk.requests.attachments.show', [$serviceRequest, $attachment]) }}" alt="{{ $attachment->original_name }}" loading="lazy" style="width:130px;height:100px;object-fit:cover;border:1px solid #e3eaf2;border-radius:10px">
                                        <span class="sd-muted" style="display:block;overflow-wrap:anywhere;margin-top:4px">{{ $attachment->original_name }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="sd-card">
                <div class="sd-card-head"><h2><i class="fa fa-comments-o"></i> Percakapan</h2></div>
                <div class="sd-card-body">
                    @forelse ($serviceRequest->comments as $comment)
                        <div class="sd-message {{ $comment->is_internal ? 'internal' : '' }}">
                            <div class="clearfix"><strong>{{ $comment->author_name }}</strong>@if ($comment->is_internal)<span class="sd-pill pull-right">Catatan internal</span>@endif</div>
                            <p>{{ $comment->body }}</p><small class="sd-muted">{{ $comment->created_at->format('d M Y, H:i') }}</small>
                        </div>
                    @empty
                        <p class="sd-muted">Belum ada balasan. Tim akan menambahkan informasi di sini.</p>
                    @endforelse
                    @if ($isStaff)
                        <form method="POST" action="{{ route('service-desk.requests.comments.store', $serviceRequest) }}" style="margin-top:18px">
                            @csrf
                            <div class="sd-field"><label for="body">Tulis balasan atau catatan</label><textarea class="form-control" id="body" name="body" required maxlength="5000" placeholder="Ketik pesan Anda..."></textarea></div>
                            <label style="font-weight:600;margin:10px 0"><input type="checkbox" name="is_internal" value="1"> Catatan internal (hanya petugas yang dapat melihat)</label>
                            <div><button class="btn sd-action" type="submit">Kirim pesan</button></div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
        <div>
            @if ($isStaff)
                <div class="sd-card">
                    <div class="sd-card-head"><h2><i class="fa fa-wrench"></i> Tindakan petugas</h2></div>
                    <div class="sd-card-body">
                        <form method="POST" action="{{ route('service-desk.requests.status', $serviceRequest) }}">
                            @csrf
                            <div class="sd-field"><label for="status">Perbarui status</label><select class="form-control" id="status" name="status">
                                @foreach (\App\Models\ServiceRequest::STATUSES as $status => $label)<option value="{{ $status }}" @selected($serviceRequest->status === $status)>{{ $label }}</option>@endforeach
                            </select></div>
                            <div class="sd-field" style="margin-top:10px"><label for="status-note">Catatan (opsional)</label><input class="form-control" id="status-note" name="note" maxlength="2000" placeholder="Keterangan perubahan status"></div>
                            <button class="btn sd-action" style="margin-top:12px" type="submit">Simpan status</button>
                        </form>
                        <hr>
                        <form method="POST" action="{{ route('service-desk.requests.priority', $serviceRequest) }}">
                            @csrf
                            <div class="sd-field"><label for="priority">Verifikasi prioritas</label><select class="form-control" id="priority" name="priority">
                                @foreach (\App\Models\ServiceRequest::PRIORITIES as $priority => $label)<option value="{{ $priority }}" @selected($serviceRequest->priority === $priority)>{{ $label }}</option>@endforeach
                            </select></div>
                            <button class="btn btn-default sd-secondary" style="margin-top:10px" type="submit">Perbarui prioritas</button>
                        </form>
                        <hr>
                        <form method="POST" action="{{ route('service-desk.requests.transfer', $serviceRequest) }}">
                            @csrf
                            <div class="sd-field"><label for="service_department_id">Alihkan ke departemen</label><select class="form-control" id="service_department_id" name="service_department_id" required>
                                @foreach ($departments as $department)<option value="{{ $department->id }}" @selected($serviceRequest->service_department_id === $department->id)>{{ $department->name }}</option>@endforeach
                            </select></div>
                            <div class="sd-field" style="margin-top:10px"><label for="assigned_user_ids">PIC (opsional, bisa lebih dari satu)</label><select class="form-control sd-pic-select" id="assigned_user_ids" name="assigned_user_ids[]" multiple="multiple" data-placeholder="Cari nama PIC">
                                @foreach ($departmentMembers as $member)
                                    @if ($member->user)<option value="{{ $member->user_id }}" data-department-id="{{ $member->service_department_id }}" @selected($serviceRequest->assignedUsers->contains('id', (int) $member->user_id))>{{ $member->user->name }} · {{ $member->department?->name }}</option>@endif
                                @endforeach
                            </select></div>
                            <div class="sd-field" style="margin-top:10px"><label for="transfer-reason">Alasan / catatan pengalihan</label><textarea class="form-control" id="transfer-reason" name="reason" maxlength="2000" placeholder="Jelaskan mengapa request dialihkan"></textarea></div>
                            <button class="btn btn-default sd-secondary" style="margin-top:10px" type="submit"><i class="fa fa-share"></i> Alihkan / tugaskan</button>
                        </form>
                    </div>
                </div>
            @endif
            <div class="sd-card">
                <div class="sd-card-head"><h2><i class="fa fa-history"></i> Riwayat</h2></div>
                <div class="sd-card-body">
                    <div class="sd-history">
                        @forelse ($serviceRequest->histories as $history)
                            <div class="sd-history-item"><strong>{{ ucfirst(str_replace('_', ' ', $history->event)) }}</strong><div class="sd-muted">{{ $history->created_at->format('d M Y, H:i') }}</div>
                                @if ($isStaff && ($history->from_value || $history->to_value))<div class="sd-muted">{{ $history->from_value ?: '—' }} → {{ $history->to_value ?: '—' }}</div>@endif
                                @if ($isStaff && $history->note)<div class="sd-muted">{{ $history->note }}</div>@endif
                            </div>
                        @empty
                            <span class="sd-muted">Belum ada riwayat lain.</span>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('content-script')
    <script>
        if (window.jQuery) {
            jQuery(function ($) {
                var $picSelect = $('#assigned_user_ids');
                var $departmentSelect = $('#service_department_id');

                if ($picSelect.length) {
                    if ($.fn.select2) {
                        $picSelect.select2({
                            width: '100%',
                            placeholder: $picSelect.data('placeholder'),
                            closeOnSelect: false,
                            allowClear: true
                        });
                    }

                    function filterPicOptions() {
                        var departmentId = String($departmentSelect.val() || '');
                        $picSelect.find('option').each(function () {
                            var $option = $(this);
                            var matchesDepartment = String($option.data('department-id')) === departmentId;

                            $option.prop('disabled', !matchesDepartment);
                            if (!matchesDepartment && this.selected) {
                                $option.prop('selected', false);
                            }
                        });
                        $picSelect.trigger('change.select2');
                    }

                    filterPicOptions();
                    $departmentSelect.on('change', filterPicOptions);
                }
            });
        }
    </script>
@endsection
