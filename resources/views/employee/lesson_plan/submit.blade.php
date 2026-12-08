@extends('layouts.main-layout')

@section('content-class')
    @include('employee.lesson_plan._styles')
@endsection

@section('content-child')
    @php
        $deadline = \Carbon\Carbon::parse($target->deadline_date);
        $daysRemaining = \Carbon\Carbon::today()->diffInDays($deadline, false);
        $hasEditableRows = false;
    @endphp

    <div class="col-md-12 col-sm-12">
        <div class="lp-wrap">
            {{-- Topbar --}}
            <div class="lp-topbar">
                <div class="lp-topbar-title">
                    <div class="lp-topbar-icon"><i class="fa fa-file-text-o"></i></div>
                    <div>
                        <h1>{{ $assignment->subject->name ?? '' }} — {{ $assignment->schoolClass->name ?? '' }}</h1>
                        <p>{{ $target->description }} · {{ $assignment->subject->subjectCategory->name ?? '' }}</p>
                    </div>
                </div>
                <div class="lp-pill-group">
                    <a href="{{ route('employee.lesson-plan.index') }}" class="lp-btn lp-btn-soft lp-btn-sm">
                        <i class="fa fa-arrow-left"></i> Back to My Lesson Plans
                    </a>
                </div>
            </div>

            @if(session('success'))
                <div class="lp-notice lp-notice-success">
                    <div class="lp-notice-text"><i class="fa fa-check-circle"></i> <span>{{ session('success') }}</span></div>
                </div>
            @endif
            @if(session('error'))
                <div class="lp-notice lp-notice-danger">
                    <div class="lp-notice-text"><i class="fa fa-exclamation-triangle"></i> <span>{{ session('error') }}</span></div>
                </div>
            @endif
            @if($errors->any())
                <div class="lp-notice lp-notice-danger">
                    <div class="lp-notice-text"><i class="fa fa-exclamation-triangle"></i> <span>{{ $errors->first() }}</span></div>
                </div>
            @endif

            {{-- Quick Class Switcher --}}
            @if($employeeAssignments->count() > 1)
                <div class="lp-filter-bar" style="padding: 10px 14px;">
                    <div class="lp-pill-group">
                        <span style="font-size: 12px; font-weight: 700; color: #64748b; margin-right: 4px;">
                            <i class="fa fa-exchange"></i> Switch Class:
                        </span>
                        @foreach($employeeAssignments as $ea)
                            @php $isCurrent = $ea->id === $assignment->id; @endphp
                            <a href="{{ route('employee.lesson-plan.submit-form', ['targetId' => $target->id, 'assignmentId' => $ea->id]) }}"
                               class="lp-pill-btn {{ $isCurrent ? 'active' : '' }}" style="height: 32px; font-size: 12px;">
                                {{ $ea->subject->name ?? '' }} · {{ $ea->schoolClass->name ?? '' }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Target & Approver Metadata --}}
            <div class="lp-meta-card">
                <div>
                    <div style="font-size: 13px; color: #1e293b; display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
                        <span><i class="fa fa-calendar-o"></i> Deadline: <strong>{{ $deadline->format('d M Y') }}</strong></span>
                        @if($daysRemaining < 0)
                            <span class="lp-badge lp-badge-red">Overdue · {{ abs($daysRemaining) }}d</span>
                        @elseif($daysRemaining === 0)
                            <span class="lp-badge lp-badge-red">Due Today</span>
                        @elseif($daysRemaining <= 7)
                            <span class="lp-badge lp-badge-amber">Due in {{ $daysRemaining }}d</span>
                        @else
                            <span class="lp-badge lp-badge-muted">In {{ $daysRemaining }} days</span>
                        @endif
                    </div>
                    <div style="font-size: 12px; color: #64748b; margin-top: 6px;">
                        <i class="fa fa-info-circle"></i> Make sure your Google Docs/Drive link access is open for reviewers, or tick <em>No Lesson / Holiday</em> if there is no class.
                    </div>
                </div>
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px;">
                    <span style="font-size: 12px; font-weight: 700; color: #475569;">Approver(s):</span>
                    @if($approvers->isEmpty())
                        <span class="lp-badge lp-badge-muted">Not configured</span>
                    @else
                        @foreach($approvers as $ap)
                            <span class="lp-badge lp-badge-teal">
                                L{{ $ap->level }}: {{ $ap->employee->user->name ?? 'Unknown' }}
                            </span>
                        @endforeach
                    @endif
                </div>
            </div>

            <form id="batchLessonPlanForm"
                  action="{{ route('employee.lesson-plan.batch-submit', ['targetId' => $target->id, 'assignmentId' => $assignment->id]) }}"
                  method="POST">
                @csrf

                @foreach($target->months as $month)
                    <div class="lp-card">
                        <div class="lp-card-header" style="cursor: default; background: #f8fafc;">
                            <div class="lp-card-title-row">
                                <i class="fa fa-calendar" style="color: var(--lp-teal);"></i>
                                <h3 class="lp-card-title">{{ $month->month }} {{ $month->year }}</h3>
                            </div>
                            <span class="lp-badge lp-badge-teal">{{ $month->has_5_weeks ? '5 Weeks' : '4 Weeks' }}</span>
                        </div>
                        <div class="lp-card-body-table table-responsive">
                            <table class="lp-table">
                                <thead>
                                    <tr>
                                        <th style="width: 9%;">Week</th>
                                        <th style="width: 26%;">Lesson Plan Title</th>
                                        <th style="width: 31%;">File Link / Holiday</th>
                                        <th style="width: 22%;">Status &amp; Feedback</th>
                                        <th style="width: 12%; text-align: right;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @for($w = 1; $w <= ($month->has_5_weeks ? 5 : 4); $w++)
                                        @php
                                            $sub = isset($submissions[$month->id]) ? $submissions[$month->id]->where('week_number', $w)->first() : null;
                                            $isApproved = $sub && $sub->status === 'approved';
                                            $isSubmitted = $sub && $sub->status === 'submitted';
                                            $isRevision = $sub && $sub->status === 'need_revision';
                                            $canEditSubmitted = $isSubmitted && (int) $sub->current_approval_level === 1;
                                            $isEditable = !$sub || in_array($sub->status, ['draft', 'need_revision'], true);
                                            if ($isEditable || $canEditSubmitted) {
                                                $hasEditableRows = true;
                                            }

                                            $oldTitle = old("entries.{$month->id}.{$w}.title", $sub->title ?? '');
                                            $oldLink = old("entries.{$month->id}.{$w}.file_link", $sub->file_link ?? '');
                                            $oldNoLesson = old("entries.{$month->id}.{$w}.is_no_lesson", $sub && $sub->is_no_lesson ? 1 : 0);
                                            $oldUnlocked = old("entries.{$month->id}.{$w}.unlock_edit", 0);

                                            $approvalsHistory = $sub ? $sub->approvals->map(function ($ap) {
                                                return [
                                                    'status' => $ap->status,
                                                    'approver' => $ap->approverEmployee->user->name ?? 'Approver',
                                                    'date' => $ap->created_at ? $ap->created_at->format('d M Y H:i') : '',
                                                    'comments' => $ap->comments ?? '',
                                                ];
                                            })->values() : collect();
                                        @endphp
                                        <tr class="lp-week-row" style="{{ $isRevision ? 'background-color: #fffafa;' : '' }}">
                                            <td><strong>Week {{ $w }}</strong></td>

                                            @if($isApproved)
                                                <td>{{ $sub->title }}</td>
                                                <td>
                                                    @if($sub->is_no_lesson || empty($sub->file_link))
                                                        <span class="lp-badge lp-badge-muted"><i class="fa fa-calendar-times-o"></i> No Lesson / Holiday</span>
                                                    @else
                                                        <a href="{{ $sub->file_link }}" target="_blank" class="lp-btn lp-btn-info-soft lp-btn-xs">
                                                            <i class="fa fa-external-link"></i> View File
                                                        </a>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px;">
                                                        <span class="lp-badge lp-badge-green"><i class="fa fa-check"></i> Approved</span>
                                                        @if($approvalsHistory->isNotEmpty())
                                                            <button type="button" class="lp-btn lp-btn-soft lp-btn-xs btn-history"
                                                                    data-week="{{ $month->month }} {{ $month->year }} - Week {{ $w }}"
                                                                    data-history='@json($approvalsHistory)'>
                                                                <i class="fa fa-history"></i> ({{ $approvalsHistory->count() }})
                                                            </button>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td style="text-align: right;">
                                                    <span style="font-size: 12px; color: #64748b;">Completed</span>
                                                </td>
                                            @elseif($isSubmitted)
                                                <td>
                                                    <div class="lp-readonly-cell" style="{{ $oldUnlocked ? 'display:none;' : '' }}">
                                                        {{ $sub->title }}
                                                    </div>
                                                    @if($canEditSubmitted)
                                                        <div class="lp-edit-cell" style="{{ $oldUnlocked ? '' : 'display:none;' }}">
                                                            <input type="hidden"
                                                                   name="entries[{{ $month->id }}][{{ $w }}][unlock_edit]"
                                                                   class="lp-unlock-flag"
                                                                   value="{{ $oldUnlocked ? '1' : '0' }}">
                                                            <input type="text"
                                                                   name="entries[{{ $month->id }}][{{ $w }}][title]"
                                                                   class="form-control lp-control lp-title-input"
                                                                   value="{{ $oldTitle }}"
                                                                   placeholder="Lesson Plan Title">
                                                        </div>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="lp-readonly-cell" style="{{ $oldUnlocked ? 'display:none;' : '' }}">
                                                        @if($sub->is_no_lesson || empty($sub->file_link))
                                                            <span class="lp-badge lp-badge-muted"><i class="fa fa-calendar-times-o"></i> No Lesson / Holiday</span>
                                                        @else
                                                            <a href="{{ $sub->file_link }}" target="_blank" class="lp-btn lp-btn-info-soft lp-btn-xs">
                                                                <i class="fa fa-external-link"></i> View File
                                                            </a>
                                                        @endif
                                                    </div>
                                                    @if($canEditSubmitted)
                                                        <div class="lp-edit-cell" style="{{ $oldUnlocked ? '' : 'display:none;' }}">
                                                            <input type="url"
                                                                   name="entries[{{ $month->id }}][{{ $w }}][file_link]"
                                                                   class="form-control lp-control lp-link-input"
                                                                   value="{{ $oldLink }}"
                                                                   placeholder="https://docs.google.com/..."
                                                                   {{ $oldNoLesson ? 'disabled' : '' }}>
                                                            <label class="lp-no-lesson-label">
                                                                <input type="checkbox"
                                                                       name="entries[{{ $month->id }}][{{ $w }}][is_no_lesson]"
                                                                       value="1"
                                                                       class="lp-no-lesson-toggle"
                                                                       {{ $oldNoLesson ? 'checked' : '' }}>
                                                                No Lesson / Holiday
                                                            </label>
                                                        </div>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px;">
                                                        <span class="lp-badge lp-badge-blue"><i class="fa fa-clock-o"></i> In Review (L{{ $sub->current_approval_level }})</span>
                                                        @if($approvalsHistory->isNotEmpty())
                                                            <button type="button" class="lp-btn lp-btn-soft lp-btn-xs btn-history"
                                                                    data-week="{{ $month->month }} {{ $month->year }} - Week {{ $w }}"
                                                                    data-history='@json($approvalsHistory)'>
                                                                <i class="fa fa-history"></i> ({{ $approvalsHistory->count() }})
                                                            </button>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td style="text-align: right;">
                                                    @if($canEditSubmitted)
                                                        <div class="lp-readonly-cell" style="{{ $oldUnlocked ? 'display:none;' : '' }}">
                                                            <button type="button" class="lp-btn lp-btn-soft lp-btn-xs btn-unlock-edit">
                                                                <i class="fa fa-pencil"></i> Edit
                                                            </button>
                                                        </div>
                                                        <div class="lp-edit-cell" style="{{ $oldUnlocked ? '' : 'display:none;' }}">
                                                            <div style="display: inline-flex; gap: 6px;">
                                                                <button type="submit"
                                                                        name="single_week"
                                                                        value="{{ $month->id }}:{{ $w }}"
                                                                        class="lp-btn lp-btn-success lp-btn-xs">
                                                                    <i class="fa fa-save"></i> Update
                                                                </button>
                                                                <button type="button" class="lp-btn lp-btn-soft lp-btn-xs btn-cancel-edit">Cancel</button>
                                                            </div>
                                                        </div>
                                                    @else
                                                        <span style="font-size: 12px; color: #64748b;">Pending L{{ $sub->current_approval_level }}</span>
                                                    @endif
                                                </td>
                                            @else
                                                <td>
                                                    <input type="text"
                                                           name="entries[{{ $month->id }}][{{ $w }}][title]"
                                                           class="form-control lp-control lp-title-input"
                                                           value="{{ $oldTitle }}"
                                                           placeholder="{{ $oldNoLesson ? 'No Lesson / Holiday (optional note)' : 'Lesson Plan Title' }}">
                                                </td>
                                                <td>
                                                    <input type="url"
                                                           name="entries[{{ $month->id }}][{{ $w }}][file_link]"
                                                           class="form-control lp-control lp-link-input"
                                                           value="{{ $oldLink }}"
                                                           placeholder="https://docs.google.com/..."
                                                           {{ $oldNoLesson ? 'disabled' : '' }}>
                                                    <label class="lp-no-lesson-label">
                                                        <input type="checkbox"
                                                               name="entries[{{ $month->id }}][{{ $w }}][is_no_lesson]"
                                                               value="1"
                                                               class="lp-no-lesson-toggle"
                                                               {{ $oldNoLesson ? 'checked' : '' }}>
                                                        No Lesson / Holiday
                                                    </label>
                                                </td>
                                                <td>
                                                    @if($isRevision)
                                                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px;">
                                                            <span class="lp-badge lp-badge-red"><i class="fa fa-exclamation-triangle"></i> Needs Revision</span>
                                                            @if($approvalsHistory->count() > 1)
                                                                <button type="button" class="lp-btn lp-btn-soft lp-btn-xs btn-history"
                                                                        data-week="{{ $month->month }} {{ $month->year }} - Week {{ $w }}"
                                                                        data-history='@json($approvalsHistory)'>
                                                                    <i class="fa fa-history"></i> ({{ $approvalsHistory->count() }})
                                                                </button>
                                                            @endif
                                                        </div>
                                                        @php
                                                            $lastRevision = $sub->approvals->where('status', 'need_revision')->last();
                                                        @endphp
                                                        @if($lastRevision)
                                                            <div class="lp-revision-note">
                                                                <strong>{{ $lastRevision->approverEmployee->user->name ?? 'Reviewer' }}:</strong>
                                                                {{ $lastRevision->comments ?: 'No comment provided.' }}
                                                            </div>
                                                        @endif
                                                    @else
                                                        <span class="lp-badge lp-badge-muted">Not Submitted</span>
                                                    @endif
                                                </td>
                                                <td style="text-align: right;">
                                                    <button type="submit"
                                                            name="single_week"
                                                            value="{{ $month->id }}:{{ $w }}"
                                                            class="lp-btn {{ $isRevision ? 'lp-btn-danger' : 'lp-btn-success' }} lp-btn-xs">
                                                        <i class="fa fa-paper-plane"></i> {{ $isRevision ? 'Resubmit' : 'Submit' }}
                                                    </button>
                                                </td>
                                            @endif
                                        </tr>
                                    @endfor
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach

                @if($hasEditableRows)
                    <div class="lp-batch-footer">
                        <div style="flex: 1; min-width: 240px;">
                            <span style="font-size: 12.5px; color: #64748b;">
                                <i class="fa fa-lightbulb-o"></i> Fill 1, several, or all weeks for <strong>{{ $assignment->schoolClass->name ?? '' }}</strong>, then submit individually or all at once.
                            </span>
                        </div>
                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
                            <button type="submit" class="lp-btn lp-btn-teal">
                                <i class="fa fa-check-circle"></i> Submit All Filled Weeks
                            </button>
                        </div>
                    </div>
                @endif
            </form>
        </div>
    </div>

    {{-- Approval & Revision History Modal --}}
    <div class="modal fade" id="lpHistoryModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content" style="border-radius: 12px; overflow: hidden;">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title"><i class="fa fa-history"></i> Review History — <span id="lpHistoryTitle"></span></h4>
                </div>
                <div class="modal-body" id="lpHistoryBody"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('content-script')
    <script>
        $(document).ready(function() {
            $(document).on('change', '.lp-no-lesson-toggle', function() {
                var $row = $(this).closest('.lp-week-row');
                var isChecked = $(this).is(':checked');
                var $linkInput = $row.find('.lp-link-input');
                var $titleInput = $row.find('.lp-title-input');

                $linkInput.prop('disabled', isChecked);
                if (isChecked) {
                    $titleInput.attr('placeholder', 'No Lesson / Holiday (optional note)');
                } else {
                    $titleInput.attr('placeholder', 'Lesson Plan Title');
                }
            });

            $(document).on('click', '.btn-unlock-edit', function() {
                var $row = $(this).closest('.lp-week-row');
                $row.find('.lp-readonly-cell').hide();
                $row.find('.lp-edit-cell').show();
                $row.find('.lp-unlock-flag').val('1');
            });

            $(document).on('click', '.btn-cancel-edit', function() {
                var $row = $(this).closest('.lp-week-row');
                $row.find('.lp-edit-cell').hide();
                $row.find('.lp-readonly-cell').show();
                $row.find('.lp-unlock-flag').val('0');
            });

            $(document).on('click', '.btn-history', function() {
                var weekTitle = $(this).data('week');
                var history = $(this).data('history') || [];
                $('#lpHistoryTitle').text(weekTitle);

                if (!history.length) {
                    $('#lpHistoryBody').html('<p class="text-muted">No review records yet.</p>');
                } else {
                    var html = '<ul class="list-group" style="margin-bottom:0;">';
                    history.forEach(function(item) {
                        var badge = item.status === 'approved'
                            ? '<span class="lp-badge lp-badge-green">Approved</span>'
                            : '<span class="lp-badge lp-badge-red">Needs Revision</span>';
                        var commentHtml = item.comments
                            ? '<div style="margin-top:6px; color:#334155;">' + $('<div>').text(item.comments).html() + '</div>'
                            : '<div style="margin-top:6px; color:#94a3b8;"><em>No comment</em></div>';
                        html += '<li class="list-group-item">'
                            + '<div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">'
                            + '<div>' + badge + ' <strong style="margin-left:6px;">' + $('<div>').text(item.approver).html() + '</strong></div>'
                            + '<span style="font-size:11px; color:#64748b;">' + $('<div>').text(item.date).html() + '</span></div>'
                            + commentHtml
                            + '</li>';
                    });
                    html += '</ul>';
                    $('#lpHistoryBody').html(html);
                }
                $('#lpHistoryModal').modal('show');
            });
        });
    </script>
@endsection
