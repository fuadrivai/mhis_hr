@extends('layouts.main-layout')

@section('content-class')
    @include('service-desk._styles')
@endsection

@section('content-child')
<div class="col-md-12 sd-page">
    @include('service-desk._navigation')
    <div class="sd-hero">
        <div><h1>{{ $serviceRequest->subject }}</h1><p>{{ $serviceRequest->ticket_number }} · Created {{ $serviceRequest->created_at->format('d M Y, H:i') }}</p></div>
        <span class="sd-pill {{ $serviceRequest->status }}" style="font-size:13px;padding:8px 13px">{{ str_replace('_', ' ', ucfirst($serviceRequest->status)) }}</span>
    </div>
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger"><strong>Please correct the highlighted information.</strong><ul style="margin:6px 0 0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="sd-detail-grid">
        <div>
            <div class="sd-card">
                <div class="sd-card-head"><h2><i class="fa fa-file-text-o"></i> Request details</h2><span class="sd-pill {{ $serviceRequest->priority }}">{{ ucfirst($serviceRequest->priority) }}{{ $serviceRequest->requester_type === 'employee' ? ($serviceRequest->priority_verified ? ' · verified' : ' · suggested') : '' }}</span></div>
                <div class="sd-card-body">
                    <div class="sd-meta">
                        <div class="sd-meta-item"><small>Category</small><strong>{{ $serviceRequest->category?->name ?? '—' }}</strong></div>
                        <div class="sd-meta-item"><small>Subcategory</small><strong>{{ $serviceRequest->subcategory?->name ?? '—' }}</strong></div>
                        <div class="sd-meta-item"><small>Department</small><strong>{{ $serviceRequest->department?->name ?? 'Not assigned' }}</strong></div>
                        <div class="sd-meta-item"><small>Requester</small><strong>{{ $serviceRequest->requester_name }}</strong></div>
                        <div class="sd-meta-item"><small>Destination branch</small><strong>{{ $serviceRequest->branch?->name ?? 'Not specified' }}</strong></div>
                        <div class="sd-meta-item"><small>Location</small><strong>{{ $serviceRequest->location_label ?: ($serviceRequest->branch?->name ?? 'Not specified') }}</strong></div>
                        @if ($isStaff && $serviceRequest->requester_type === 'parent')
                            <div class="sd-meta-item"><small>Parent contact</small><strong>{{ $serviceRequest->requester_email ?: $serviceRequest->requester_phone }}</strong></div>
                            @if ($serviceRequest->student_name)<div class="sd-meta-item"><small>Student</small><strong>{{ $serviceRequest->student_name }}{{ $serviceRequest->student_class ? ' · ' . $serviceRequest->student_class : '' }}</strong></div>@endif
                        @endif
                        @if ($isStaff && $serviceRequest->requester_type === 'employee')
                            <div class="sd-meta-item"><small>Requester email</small><strong>{{ $serviceRequest->requester_email }}</strong></div>
                        @endif
                    </div>
                    <div style="margin-top:20px"><strong>Description</strong><p style="white-space:pre-wrap;margin:8px 0 0">{{ $serviceRequest->description }}</p></div>
                    <div class="sd-help" style="margin-top:16px"><strong>Suggested priority:</strong> {{ ucfirst($serviceRequest->requested_priority) }}. Staff may adjust it after reviewing the impact of the request.</div>
                    @if ($serviceRequest->attachments->isNotEmpty())
                        <div style="margin-top:20px">
                            <strong>Supporting files</strong>
                            <div style="display:flex;flex-wrap:wrap;gap:12px;margin-top:10px">
                                @foreach ($serviceRequest->attachments as $attachment)
                                    <a href="{{ route('service-desk.requests.attachments.show', [$serviceRequest, $attachment]) }}" target="_blank" rel="noopener" style="display:block;width:130px;text-decoration:none">
                                        @if (str_starts_with($attachment->mime_type, 'image/'))
                                            <img src="{{ route('service-desk.requests.attachments.show', [$serviceRequest, $attachment]) }}" alt="{{ $attachment->original_name }}" loading="lazy" style="width:130px;height:100px;object-fit:cover;border:1px solid #e3eaf2;border-radius:10px">
                                        @else
                                            <span class="fa fa-file-pdf-o fa-3x" aria-hidden="true"></span>
                                        @endif
                                        <span class="sd-muted" style="display:block;overflow-wrap:anywhere;margin-top:4px">{{ $attachment->original_name }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="sd-card">
                <div class="sd-card-head"><h2><i class="fa fa-comments-o"></i> Conversation</h2></div>
                <div class="sd-card-body">
                    @forelse ($serviceRequest->comments as $comment)
                        <div class="sd-message {{ $comment->is_internal ? 'internal' : '' }}">
                            <div class="clearfix"><strong>{{ $comment->author_name }}</strong>@if ($comment->is_internal)<span class="sd-pill pull-right">Internal note</span>@endif</div>
                            <p>{{ $comment->body }}</p><small class="sd-muted">{{ $comment->created_at->format('d M Y, H:i') }}</small>
                        </div>
                    @empty
                        <p class="sd-muted">No replies yet. The team will add updates here.</p>
                    @endforelse
                    @if ($isStaff)
                        <form method="POST" action="{{ route('service-desk.requests.comments.store', $serviceRequest) }}" style="margin-top:18px">
                            @csrf
                            <div class="sd-field"><label for="body">Write a reply or note</label><textarea class="form-control" id="body" name="body" required maxlength="5000" placeholder="Type your message..."></textarea></div>
                            <label style="font-weight:600;margin:10px 0"><input type="checkbox" name="is_internal" value="1"> Internal note (visible to staff only)</label>
                            <div><button class="btn sd-action" type="submit">Send message</button></div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
        <div>
            @if ($isStaff)
                <div class="sd-card">
                    <div class="sd-card-head"><h2><i class="fa fa-wrench"></i> Staff actions</h2></div>
                    <div class="sd-card-body">
                        <form method="POST" action="{{ route('service-desk.requests.status', $serviceRequest) }}">
                            @csrf
                            <div class="sd-field"><label for="status">Update status</label><select class="form-control" id="status" name="status">
                                @foreach (\App\Models\ServiceRequest::STATUSES as $status => $label)<option value="{{ $status }}" @selected($serviceRequest->status === $status)>{{ $label }}</option>@endforeach
                            </select></div>
                            <div class="sd-field" style="margin-top:10px"><label for="status-note">Note (optional)</label><input class="form-control" id="status-note" name="note" maxlength="2000" placeholder="Reason for the status change"></div>
                            <button class="btn sd-action" style="margin-top:12px" type="submit">Save status</button>
                        </form>
                        <hr>
                        <form method="POST" action="{{ route('service-desk.requests.priority', $serviceRequest) }}">
                            @csrf
                            <div class="sd-field"><label for="priority">Verify priority</label><select class="form-control" id="priority" name="priority">
                                @foreach (\App\Models\ServiceRequest::PRIORITIES as $priority => $label)<option value="{{ $priority }}" @selected($serviceRequest->priority === $priority)>{{ $label }}</option>@endforeach
                            </select></div>
                            <button class="btn btn-default sd-secondary" style="margin-top:10px" type="submit">Update priority</button>
                        </form>
                        <hr>
                        <form method="POST" action="{{ route('service-desk.requests.transfer', $serviceRequest) }}">
                            @csrf
                            <div class="sd-field"><label for="service_department_id">Transfer to department</label><select class="form-control" id="service_department_id" name="service_department_id" required>
                                @foreach ($departments as $department)<option value="{{ $department->id }}" @selected($serviceRequest->service_department_id === $department->id)>{{ $department->name }}</option>@endforeach
                            </select></div>
                            <div class="sd-field" style="margin-top:10px"><label for="assigned_user_ids">PICs (optional, multiple allowed)</label><select class="form-control sd-pic-select" id="assigned_user_ids" name="assigned_user_ids[]" multiple="multiple" data-placeholder="Search for a PIC">
                                @foreach ($departmentMembers as $member)
                                    @if ($member->user)<option value="{{ $member->user_id }}" data-department-id="{{ $member->service_department_id }}" @selected($serviceRequest->assignedUsers->contains('id', (int) $member->user_id))>{{ $member->user->name }} · {{ $member->department?->name }}</option>@endif
                                @endforeach
                            </select></div>
                            <div class="sd-field" style="margin-top:10px"><label for="transfer-reason">Transfer reason / note</label><textarea class="form-control" id="transfer-reason" name="reason" maxlength="2000" placeholder="Explain why the request is being transferred"></textarea></div>
                            <button class="btn btn-default sd-secondary" style="margin-top:10px" type="submit"><i class="fa fa-share"></i> Transfer / assign</button>
                        </form>
                    </div>
                </div>
            @endif
            <div class="sd-card">
                <div class="sd-card-head"><h2><i class="fa fa-history"></i> History</h2></div>
                <div class="sd-card-body">
                    <div class="sd-history">
                        @php
                            $historyTimeline = collect();
                            foreach ($serviceRequest->histories as $history) {
                                $historyTimeline->push(['at' => $history->created_at, 'type' => 'history', 'item' => $history]);
                            }
                            foreach ($serviceRequest->comments as $comment) {
                                $historyTimeline->push(['at' => $comment->created_at, 'type' => 'comment', 'item' => $comment]);
                            }
                            $historyTimeline = $historyTimeline->sortByDesc(fn ($entry) => $entry['at'])->values();
                        @endphp
                        @forelse ($historyTimeline as $entry)
                            @if ($entry['type'] === 'comment')
                                @php($comment = $entry['item'])
                                <div class="sd-history-item" id="history-comment-{{ $comment->id }}">
                                    <strong>Comment{{ $comment->is_internal ? ' — Internal note' : '' }}</strong>
                                    <div class="sd-muted">{{ $comment->created_at->format('d M Y, H:i') }}</div>
                                    <div class="sd-muted">{{ $comment->author_name }}</div>
                                    <div>{{ $comment->body }}</div>
                                </div>
                            @else
                                @php($history = $entry['item'])
                                <div class="sd-history-item">
                                    <strong>{{ ucfirst(str_replace('_', ' ', $history->event)) }}</strong>
                                    <div class="sd-muted">{{ $history->created_at->format('d M Y, H:i') }}</div>
                                    @if ($history->event === 'status_changed' && ($history->from_value || $history->to_value))
                                        <div class="sd-muted">{{ \App\Models\ServiceRequest::STATUSES[$history->from_value] ?? ($history->from_value ?: '—') }} → {{ \App\Models\ServiceRequest::STATUSES[$history->to_value] ?? ($history->to_value ?: '—') }}</div>
                                    @elseif ($isStaff && ($history->from_value || $history->to_value))
                                        <div class="sd-muted">{{ $history->from_value ?: '—' }} → {{ $history->to_value ?: '—' }}</div>
                                    @endif
                                    @if ($isStaff && $history->note)<div class="sd-muted">{{ $history->note }}</div>@endif
                                </div>
                            @endif
                        @empty
                            <span class="sd-muted">No other activity yet.</span>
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
