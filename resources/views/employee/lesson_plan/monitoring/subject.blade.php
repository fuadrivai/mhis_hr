@extends('layouts.main-layout')

@section('content-class')
    @include('employee.lesson_plan._styles')
@endsection

@section('content-child')
    @php
        $expandByDefault = count($details) <= 4;
    @endphp

    <div class="col-md-12 col-sm-12">
        <div class="lp-wrap">
            {{-- Topbar --}}
            <div class="lp-topbar">
                <div class="lp-topbar-title">
                    <div class="lp-topbar-icon"><i class="fa fa-book"></i></div>
                    <div>
                        <h1>{{ $subject->name }}</h1>
                        <p>{{ $subject->subjectCategory->name ?? '' }} · {{ $target->description ?: 'Lesson Plan Target' }}</p>
                    </div>
                </div>
                <div class="lp-pill-group">
                    @if(!empty($details))
                        <button type="button" class="lp-btn lp-btn-soft lp-btn-sm" id="btnToggleAllTeachers">
                            <i class="fa {{ $expandByDefault ? 'fa-compress' : 'fa-expand' }}"></i>
                            <span>{{ $expandByDefault ? 'Collapse All' : 'Expand All' }}</span>
                        </button>
                    @endif
                    <a href="{{ route('employee.lesson-plan.monitoring.show', $target->id) }}" class="lp-btn lp-btn-soft lp-btn-sm">
                        <i class="fa fa-arrow-left"></i> Back to Target
                    </a>
                </div>
            </div>

            {{-- Target Meta Card --}}
            <div class="lp-meta-card">
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px; font-size: 13px;">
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
                <div class="lp-pill-group">
                    @foreach($target->months as $m)
                        <span class="lp-badge lp-badge-teal">{{ $m->month }} {{ $m->year }} · {{ $m->has_5_weeks ? '5w' : '4w' }}</span>
                    @endforeach
                </div>
            </div>

            {{-- KPI Cards --}}
            <div class="lp-kpi-grid">
                <div class="lp-kpi active-filter" data-kpi-filter="all">
                    <div class="lp-kpi-icon lp-tone-blue"><i class="fa fa-users"></i></div>
                    <div>
                        <div class="lp-kpi-val">{{ $summary['assignments_total'] }}</div>
                        <div class="lp-kpi-label">Teacher Class Assignments</div>
                    </div>
                </div>
                <div class="lp-kpi" data-kpi-filter="on_time">
                    <div class="lp-kpi-icon lp-tone-green"><i class="fa fa-calendar-check-o"></i></div>
                    <div>
                        <div class="lp-kpi-val">{{ $summary['on_time_weeks'] }} <small>/ {{ $summary['expected_weeks'] }}</small></div>
                        <div class="lp-kpi-label">Submitted Before Deadline</div>
                    </div>
                </div>
                <div class="lp-kpi" data-kpi-filter="has_late">
                    <div class="lp-kpi-icon lp-tone-red"><i class="fa fa-clock-o"></i></div>
                    <div>
                        <div class="lp-kpi-val">{{ $summary['late_weeks'] }}</div>
                        <div class="lp-kpi-label">Submitted After Deadline</div>
                    </div>
                </div>
                <div class="lp-kpi" data-kpi-filter="need_attention">
                    <div class="lp-kpi-icon lp-tone-amber"><i class="fa fa-exclamation-triangle"></i></div>
                    <div>
                        <div class="lp-kpi-val">{{ $summary['missing_or_revision_weeks'] }}</div>
                        <div class="lp-kpi-label">Not Submitted / Revision</div>
                    </div>
                </div>
            </div>

            {{-- Filter Bar --}}
            <div class="lp-filter-bar">
                <div class="lp-pill-group" id="subjectCompliancePills">
                    <button type="button" class="lp-pill-btn active" data-filter="all">All</button>
                    <button type="button" class="lp-pill-btn" data-filter="has_late">Has Late</button>
                    <button type="button" class="lp-pill-btn" data-filter="need_attention">Missing / Revision</button>
                    <button type="button" class="lp-pill-btn" data-filter="on_time">On Time</button>
                    <button type="button" class="lp-pill-btn" data-filter="completed">Completed</button>
                </div>

                <div class="lp-controls-group">
                    @if($classOptions->count() > 1)
                        <select id="filterClass" class="lp-control">
                            <option value="">All Classes</option>
                            @foreach($classOptions as $cls)
                                <option value="{{ $cls }}">{{ $cls }}</option>
                            @endforeach
                        </select>
                    @endif
                    <div class="lp-search-wrap">
                        <i class="fa fa-search"></i>
                        <input type="text" id="filterSearch" class="lp-control" placeholder="Search teacher or class...">
                    </div>
                    <button type="button" class="lp-btn lp-btn-soft" id="btnResetSubjectFilters" title="Reset Filters">
                        <i class="fa fa-undo"></i> Reset
                    </button>
                </div>
            </div>

            @if(empty($details))
                <div class="lp-notice lp-notice-info">
                    <div class="lp-notice-text">
                        <i class="fa fa-info-circle"></i>
                        <span>No teachers are currently assigned to this subject.</span>
                    </div>
                </div>
            @else
                <div id="teacherBreakdownContainer">
                    @foreach($details as $detail)
                        @php
                            $collapseId = 'esPanel_' . $detail['employee_subject_id'];
                            $hasIssue = $detail['late_count'] > 0 || $detail['revision_count'] > 0;
                        @endphp
                        <div class="lp-card lp-teacher-card {{ $detail['revision_count'] > 0 ? 'has-revision' : '' }}"
                             data-status="{{ $detail['filter_status'] }}"
                             data-class="{{ $detail['class_name'] }}"
                             data-search="{{ strtolower($detail['employee_name'] . ' ' . $detail['class_name']) }}">
                            <div class="lp-card-header" data-toggle="collapse" data-target="#{{ $collapseId }}" aria-expanded="{{ $expandByDefault ? 'true' : 'false' }}">
                                <div class="lp-card-title-block" style="flex: 1; min-width: 260px;">
                                    <div class="lp-card-title-row">
                                        <i class="fa {{ $expandByDefault ? 'fa-chevron-down' : 'fa-chevron-right' }} toggle-icon" style="width: 14px; color: #64748b;"></i>
                                        <h3 class="lp-card-title">{{ $detail['employee_name'] }}</h3>
                                        <span class="lp-badge lp-badge-blue">{{ $detail['class_name'] }}</span>

                                        @if($detail['late_count'] > 0)
                                            <span class="lp-badge lp-badge-red">
                                                <i class="fa fa-clock-o"></i> {{ $detail['late_count'] }} Late (max +{{ $detail['max_days_late'] }}d)
                                            </span>
                                        @endif
                                        @if($detail['on_time_count'] > 0 && $detail['not_submitted_count'] === 0 && $detail['late_count'] === 0)
                                            <span class="lp-badge lp-badge-green">
                                                <i class="fa fa-check"></i> All On Time
                                            </span>
                                        @elseif($detail['on_time_count'] > 0)
                                            <span class="lp-badge lp-badge-teal">{{ $detail['on_time_count'] }} On Time</span>
                                        @endif
                                        @if($detail['not_submitted_count'] > 0)
                                            <span class="lp-badge lp-badge-amber">{{ $detail['not_submitted_count'] }} Not Submitted</span>
                                        @endif
                                    </div>
                                    <div class="lp-card-meta-row">
                                        @if($detail['earliest_submit_at'])
                                            <span style="font-size: 12px; color: #64748b;">
                                                <i class="fa fa-paper-plane-o"></i> First Submitted: <strong>{{ $detail['earliest_submit_at']->format('d M Y, H:i') }}</strong>
                                            </span>
                                            @if($detail['latest_first_submit_at'] && !$detail['latest_first_submit_at']->isSameMinute($detail['earliest_submit_at']))
                                                <span style="font-size: 12px; color: #64748b;">
                                                    · Latest Week Added: <strong>{{ $detail['latest_first_submit_at']->format('d M Y, H:i') }}</strong>
                                                </span>
                                            @endif
                                        @else
                                            <span style="font-size: 12px; color: #94a3b8;"><em>No weeks submitted yet</em></span>
                                        @endif
                                    </div>
                                </div>

                                <div style="min-width: 220px;">
                                    <div class="lp-seg-bar">
                                        @if($detail['progress_approved'] > 0)
                                            <div class="lp-seg-approved" style="width: {{ $detail['progress_approved'] }}%;"></div>
                                        @endif
                                        @if($detail['progress_revision'] > 0)
                                            <div class="lp-seg-revision" style="width: {{ $detail['progress_revision'] }}%;"></div>
                                        @endif
                                        @if($detail['progress_submitted'] > 0)
                                            <div class="lp-seg-submitted" style="width: {{ $detail['progress_submitted'] }}%;"></div>
                                        @endif
                                    </div>
                                    <div class="lp-seg-legend">
                                        <span>
                                            <strong style="color:#059669;">{{ $detail['approved_count'] }}</strong> Appr
                                            · <strong style="color:#2563eb;">{{ $detail['submitted_count'] }}</strong> Review
                                            @if($detail['revision_count'] > 0)
                                                · <strong style="color:#dc2626;">{{ $detail['revision_count'] }}</strong> Rev
                                            @endif
                                            · <strong>{{ $detail['unfilled_count'] }}</strong> Empty
                                        </span>
                                        <span>{{ $detail['expected_count'] }} wks</span>
                                    </div>
                                </div>
                            </div>

                            <div id="{{ $collapseId }}" class="panel-collapse collapse {{ $expandByDefault ? 'in' : '' }}">
                                <div class="lp-card-body-table table-responsive">
                                    <table class="lp-table">
                                        <thead>
                                            <tr>
                                                <th style="width: 17%;">Month &amp; Week</th>
                                                <th style="width: 27%;">Lesson Plan &amp; File</th>
                                                <th style="width: 16%;">First Submitted</th>
                                                <th style="width: 18%;">Deadline Check</th>
                                                <th style="width: 22%;">Approval &amp; History</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($detail['week_entries'] as $entry)
                                                @php
                                                    $sub = $entry['submission'];
                                                    $comp = $entry['compliance'];
                                                    $history = $entry['approvals_history'];
                                                @endphp
                                                <tr>
                                                    <td>
                                                        <strong>{{ $entry['month_label'] }}</strong>
                                                        <div style="font-size: 11.5px; color: #64748b;">Week {{ $entry['week_number'] }}</div>
                                                    </td>
                                                    <td>
                                                        @if(!$sub || $sub->status === 'draft')
                                                            <span style="font-size: 12px; color: #94a3b8;"><em>Not filled yet</em></span>
                                                        @else
                                                            <div style="font-weight: 600; color: #1e293b;">{{ $sub->title }}</div>
                                                            <div style="margin-top: 4px;">
                                                                @if($sub->is_no_lesson || empty($sub->file_link))
                                                                    <span class="lp-badge lp-badge-muted"><i class="fa fa-calendar-times-o"></i> No Lesson / Holiday</span>
                                                                @else
                                                                    <a href="{{ $sub->file_link }}" target="_blank" class="lp-btn lp-btn-info-soft lp-btn-xs">
                                                                        <i class="fa fa-external-link"></i> Open File
                                                                    </a>
                                                                @endif
                                                            </div>
                                                        @endif
                                                    </td>
                                                    <td style="font-size: 12px; color: #334155;">
                                                        @if($comp['submitted_at'])
                                                            <strong>{{ $comp['submitted_at']->format('d M Y') }}</strong>
                                                            <div style="font-size: 11px; color: #64748b;">{{ $comp['submitted_at']->format('H:i') }}</div>
                                                        @else
                                                            <span style="color: #94a3b8;">—</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if($comp['status'] === 'on_time')
                                                            <span class="lp-badge lp-badge-green">
                                                                <i class="fa fa-check"></i> On Time · {{ $comp['label'] }}
                                                            </span>
                                                        @elseif($comp['status'] === 'late')
                                                            <span class="lp-badge lp-badge-red">
                                                                <i class="fa fa-clock-o"></i> Late · {{ $comp['label'] }}
                                                            </span>
                                                        @else
                                                            <span class="lp-badge lp-badge-muted">Not Submitted</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px;">
                                                            @if(!$sub || $sub->status === 'draft')
                                                                <span class="lp-badge lp-badge-muted">Pending Submit</span>
                                                            @elseif($sub->status === 'approved')
                                                                <span class="lp-badge lp-badge-green"><i class="fa fa-check"></i> Approved</span>
                                                            @elseif($sub->status === 'need_revision')
                                                                <span class="lp-badge lp-badge-red"><i class="fa fa-exclamation-triangle"></i> Needs Revision</span>
                                                            @else
                                                                <span class="lp-badge lp-badge-blue"><i class="fa fa-clock-o"></i> In Review (L{{ $sub->current_approval_level }})</span>
                                                            @endif

                                                            @if($history->isNotEmpty())
                                                                <button type="button" class="lp-btn lp-btn-soft lp-btn-xs btn-history"
                                                                        data-week="{{ $detail['employee_name'] }} ({{ $detail['class_name'] }}) · {{ $entry['month_label'] }} Week {{ $entry['week_number'] }}"
                                                                        data-history='@json($history)'>
                                                                    <i class="fa fa-history"></i> ({{ $history->count() }})
                                                                </button>
                                                            @endif
                                                        </div>
                                                        @if($sub && $sub->approvals->isNotEmpty())
                                                            @php $lastApproval = $sub->approvals->last(); @endphp
                                                            <div style="font-size: 11px; color: #64748b; margin-top: 4px;">
                                                                Last review by <strong>{{ $lastApproval->approverEmployee->user->name ?? 'Approver' }}</strong>
                                                            </div>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div id="emptySubjectFilterState" class="lp-notice lp-notice-info" style="display: none;">
                    <div class="lp-notice-text">
                        <i class="fa fa-filter"></i>
                        <span>No teacher records match the active filters.</span>
                    </div>
                    <button type="button" class="lp-btn lp-btn-soft lp-btn-xs" id="btnResetSubjectEmpty">Reset Filters</button>
                </div>
            @endif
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
            var activeFilter = 'all';
            var allExpanded = {{ $expandByDefault ? 'true' : 'false' }};

            function rowMatchesFilter(status, filter) {
                if (filter === 'all') return true;
                if (filter === 'on_time') {
                    return status === 'on_time' || status === 'completed';
                }
                return status === filter;
            }

            function applyFilters() {
                var cls = $('#filterClass').val() || '';
                var q = ($('#filterSearch').val() || '').toLowerCase().trim();
                var visible = 0;

                $('.lp-teacher-card').each(function() {
                    var $card = $(this);
                    var ok = rowMatchesFilter($card.data('status'), activeFilter)
                        && (!cls || $card.data('class') === cls)
                        && (!q || String($card.data('search') || '').indexOf(q) !== -1);

                    $card.toggle(ok);
                    if (ok) visible++;
                });

                $('#emptySubjectFilterState').toggle(visible === 0);
            }

            function setFilter(filter) {
                activeFilter = filter;
                $('#subjectCompliancePills .lp-pill-btn').removeClass('active');
                $('#subjectCompliancePills .lp-pill-btn[data-filter="' + filter + '"]').addClass('active');
                $('.lp-kpi').removeClass('active-filter');
                $('.lp-kpi[data-kpi-filter="' + filter + '"]').addClass('active-filter');
                applyFilters();
            }

            $('#subjectCompliancePills .lp-pill-btn').on('click', function() {
                setFilter($(this).data('filter'));
            });

            $('.lp-kpi').on('click', function() {
                var target = $(this).data('kpi-filter');
                setFilter(activeFilter === target ? 'all' : target);
            });

            $('#filterClass').on('change', applyFilters);
            $('#filterSearch').on('input', applyFilters);

            $('#btnResetSubjectFilters, #btnResetSubjectEmpty').on('click', function() {
                $('#filterClass').val('');
                $('#filterSearch').val('');
                setFilter('all');
            });

            $('#btnToggleAllTeachers').on('click', function() {
                allExpanded = !allExpanded;
                $('.lp-teacher-card:visible .panel-collapse').collapse(allExpanded ? 'show' : 'hide');
                $(this).find('span').text(allExpanded ? 'Collapse All' : 'Expand All');
                $(this).find('i').toggleClass('fa-expand', !allExpanded).toggleClass('fa-compress', allExpanded);
            });

            $('.panel-collapse').on('show.bs.collapse', function() {
                $(this).closest('.lp-teacher-card').find('.toggle-icon')
                    .removeClass('fa-chevron-right').addClass('fa-chevron-down');
            }).on('hide.bs.collapse', function() {
                $(this).closest('.lp-teacher-card').find('.toggle-icon')
                    .removeClass('fa-chevron-down').addClass('fa-chevron-right');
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
