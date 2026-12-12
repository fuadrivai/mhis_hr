@extends('layouts.main-layout')

@section('content-class')
    @include('employee.lesson_plan._styles')
@endsection

@section('content-child')
    <div class="col-md-12 col-sm-12">
        <div class="lp-wrap">
            {{-- Topbar --}}
            <div class="lp-topbar">
                <div class="lp-topbar-title">
                    <div class="lp-topbar-icon"><i class="fa fa-book"></i></div>
                    <div>
                        <h1>My Lesson Plans</h1>
                        <p>Track weekly progress, resolve revisions quickly, and submit lesson plans by target</p>
                    </div>
                </div>
                <div class="lp-pill-group">
                    <button type="button" class="lp-btn lp-btn-soft lp-btn-sm" id="btnToggleAllPanels">
                        <i class="fa fa-expand"></i> <span>Expand All</span>
                    </button>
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

            {{-- KPI Cards --}}
            <div class="lp-kpi-grid">
                <div class="lp-kpi" data-status-filter="need_revision">
                    <div class="lp-kpi-icon lp-tone-red"><i class="fa fa-exclamation-triangle"></i></div>
                    <div>
                        <div class="lp-kpi-val">{{ $summary['revision_weeks'] }}</div>
                        <div class="lp-kpi-label">Weeks Need Revision</div>
                    </div>
                </div>
                <div class="lp-kpi" data-status-filter="action_required">
                    <div class="lp-kpi-icon lp-tone-amber"><i class="fa fa-pencil-square-o"></i></div>
                    <div>
                        <div class="lp-kpi-val">{{ $summary['incomplete_rows'] }}</div>
                        <div class="lp-kpi-label">Class Targets Incomplete</div>
                    </div>
                </div>
                <div class="lp-kpi" data-status-filter="in_review">
                    <div class="lp-kpi-icon lp-tone-blue"><i class="fa fa-clock-o"></i></div>
                    <div>
                        <div class="lp-kpi-val">{{ $summary['in_review_weeks'] }}</div>
                        <div class="lp-kpi-label">Weeks In Review</div>
                    </div>
                </div>
                <div class="lp-kpi" data-status-filter="completed">
                    <div class="lp-kpi-icon lp-tone-green"><i class="fa fa-check-circle"></i></div>
                    <div>
                        <div class="lp-kpi-val">{{ $summary['completed_rows'] }} <small>/ {{ $summary['total_rows'] }}</small></div>
                        <div class="lp-kpi-label">Class Targets Completed</div>
                    </div>
                </div>
            </div>

            {{-- Soft Revision Notice (Aligned) --}}
            @if($summary['revision_weeks'] > 0)
                <div class="lp-notice lp-notice-danger">
                    <div class="lp-notice-text">
                        <i class="fa fa-exclamation-circle"></i>
                        <span>You have <strong>{{ $summary['revision_weeks'] }} week(s)</strong> marked as <strong>Needs Revision</strong>. Targets with revisions are pinned at the top.</span>
                    </div>
                    <button type="button" class="lp-btn lp-btn-danger lp-btn-sm" id="btnFilterRevisionOnly">
                        <i class="fa fa-filter"></i> Show Revisions Only
                    </button>
                </div>
            @endif

            {{-- Unified Aligned Filter Bar --}}
            <div class="lp-filter-bar">
                <div class="lp-pill-group" id="statusFilterPills">
                    <button type="button" class="lp-pill-btn active" data-filter="all">All</button>
                    <button type="button" class="lp-pill-btn" data-filter="action_required">Needs Action</button>
                    <button type="button" class="lp-pill-btn" data-filter="need_revision">Needs Revision</button>
                    <button type="button" class="lp-pill-btn" data-filter="in_review">In Review</button>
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

                    @if($subjectOptions->count() > 1)
                        <select id="filterSubject" class="lp-control">
                            <option value="">All Subjects</option>
                            @foreach($subjectOptions as $subj)
                                <option value="{{ $subj }}">{{ $subj }}</option>
                            @endforeach
                        </select>
                    @endif

                    <div class="lp-search-wrap">
                        <i class="fa fa-search"></i>
                        <input type="text" id="filterSearch" class="lp-control" placeholder="Search target or month...">
                    </div>
                </div>
            </div>

            {{-- Target Cards --}}
            @if(empty($targetGroups))
                <div class="lp-notice lp-notice-info">
                    <div class="lp-notice-text">
                        <i class="fa fa-info-circle"></i>
                        <span>No lesson plan targets are currently assigned to your subjects.</span>
                    </div>
                </div>
            @else
                <div id="targetGroupsContainer">
                    @foreach($targetGroups as $group)
                        @php
                            $target = $group['target'];
                            $stats = $group['stats'];
                            $days = $group['days_remaining'];
                            $collapseId = 'targetPanel_' . $target->id;
                            $monthsText = $target->months->map(fn($m) => $m->month . ' ' . $m->year)->implode(' ');
                        @endphp
                        <div class="lp-card lp-target-panel {{ $group['has_revision'] ? 'has-revision' : '' }}"
                             data-group-status="{{ $group['status'] }}"
                             data-search="{{ strtolower($target->description . ' ' . $monthsText) }}">
                            <div class="lp-card-header" data-toggle="collapse" data-target="#{{ $collapseId }}" aria-expanded="{{ $group['expanded_by_default'] ? 'true' : 'false' }}">
                                <div class="lp-card-title-block">
                                    <div class="lp-card-title-row">
                                        <i class="fa {{ $group['expanded_by_default'] ? 'fa-chevron-down' : 'fa-chevron-right' }} toggle-icon" style="width: 14px; color: #64748b;"></i>
                                        <h3 class="lp-card-title">{{ $target->description }}</h3>
                                        @if($group['is_completed'])
                                            <span class="lp-badge lp-badge-green"><i class="fa fa-check"></i> All Approved</span>
                                        @elseif($days < 0)
                                            <span class="lp-badge lp-badge-red"><i class="fa fa-clock-o"></i> Overdue · {{ abs($days) }}d</span>
                                        @elseif($days === 0)
                                            <span class="lp-badge lp-badge-red"><i class="fa fa-clock-o"></i> Due Today</span>
                                        @elseif($days <= 7)
                                            <span class="lp-badge lp-badge-amber"><i class="fa fa-clock-o"></i> Due in {{ $days }}d</span>
                                        @else
                                            <span class="lp-badge lp-badge-muted">Due {{ $group['deadline']->format('d M Y') }}</span>
                                        @endif
                                    </div>
                                    <div class="lp-card-meta-row">
                                        @foreach($target->months as $m)
                                            <span class="lp-badge lp-badge-teal">{{ $m->month }} {{ $m->year }} · {{ $m->has_5_weeks ? '5w' : '4w' }}</span>
                                        @endforeach
                                        <span style="font-size: 12px; color: #64748b; margin-left: 4px;">
                                            <i class="fa fa-calendar-o"></i> Deadline: <strong>{{ $group['deadline']->format('d M Y') }}</strong>
                                        </span>
                                    </div>
                                </div>

                                <div class="lp-card-summary">
                                    @if($stats['revision'] > 0)
                                        <span class="lp-badge lp-badge-red">{{ $stats['revision'] }} Revision</span>
                                    @endif
                                    @if($stats['unfilled'] > 0)
                                        <span class="lp-badge lp-badge-amber">{{ $stats['unfilled'] }} Not Submitted</span>
                                    @endif
                                    @if($stats['submitted'] > 0)
                                        <span class="lp-badge lp-badge-blue">{{ $stats['submitted'] }} In Review</span>
                                    @endif
                                    <span class="lp-badge lp-badge-green">{{ $stats['approved'] }}/{{ $stats['expected'] }} Approved</span>
                                </div>
                            </div>

                            <div id="{{ $collapseId }}" class="panel-collapse collapse {{ $group['expanded_by_default'] ? 'in' : '' }}">
                                <div class="lp-card-body-table table-responsive">
                                    <table class="lp-table">
                                        <thead>
                                            <tr>
                                                <th style="width: 24%;">Subject</th>
                                                <th style="width: 18%;">Class</th>
                                                <th style="width: 30%;">Weekly Progress</th>
                                                <th style="width: 14%;">Status</th>
                                                <th style="width: 14%; text-align: right;">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($group['rows'] as $row)
                                                @php $a = $row['assignment']; @endphp
                                                <tr class="lp-assignment-row"
                                                    data-row-status="{{ $row['status'] }}"
                                                    data-class="{{ $a->schoolClass->name ?? '' }}"
                                                    data-subject="{{ $a->subject->name ?? '' }}">
                                                    <td>
                                                        <strong style="color: #1e293b;">{{ $a->subject->name ?? '' }}</strong>
                                                        <div style="font-size: 11.5px; color: #64748b;">{{ $a->subject->subjectCategory->name ?? '' }}</div>
                                                    </td>
                                                    <td>
                                                        <span class="lp-badge lp-badge-blue">{{ $a->schoolClass->name ?? '' }}</span>
                                                    </td>
                                                    <td>
                                                        <div class="lp-seg-bar" title="Approved: {{ $row['approved'] }}, Revision: {{ $row['revision'] }}, In Review: {{ $row['submitted'] }}, Empty: {{ $row['unfilled'] }}">
                                                            @if($row['pct_approved'] > 0)
                                                                <div class="lp-seg-approved" style="width: {{ $row['pct_approved'] }}%;"></div>
                                                            @endif
                                                            @if($row['pct_revision'] > 0)
                                                                <div class="lp-seg-revision" style="width: {{ $row['pct_revision'] }}%;"></div>
                                                            @endif
                                                            @if($row['pct_submitted'] > 0)
                                                                <div class="lp-seg-submitted" style="width: {{ $row['pct_submitted'] }}%;"></div>
                                                            @endif
                                                        </div>
                                                        <div class="lp-seg-legend">
                                                            <span>
                                                                <strong style="color:#059669;">{{ $row['approved'] }}</strong> Approved
                                                                @if($row['revision'] > 0)
                                                                    · <strong style="color:#dc2626;">{{ $row['revision'] }}</strong> Revision
                                                                @endif
                                                                @if($row['submitted'] > 0)
                                                                    · <strong style="color:#2563eb;">{{ $row['submitted'] }}</strong> In Review
                                                                @endif
                                                                @if($row['unfilled'] > 0)
                                                                    · <strong>{{ $row['unfilled'] }}</strong> Empty
                                                                @endif
                                                            </span>
                                                            <span>{{ $row['total_weeks'] }} wks</span>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        @if($row['status'] === 'need_revision')
                                                            <span class="lp-badge lp-badge-red"><i class="fa fa-exclamation-triangle"></i> Needs Revision</span>
                                                        @elseif($row['status'] === 'completed')
                                                            <span class="lp-badge lp-badge-green"><i class="fa fa-check"></i> Completed</span>
                                                        @elseif($row['status'] === 'in_review')
                                                            <span class="lp-badge lp-badge-blue"><i class="fa fa-clock-o"></i> In Review</span>
                                                        @else
                                                            <span class="lp-badge lp-badge-amber"><i class="fa fa-pencil"></i> Incomplete</span>
                                                        @endif
                                                    </td>
                                                    <td style="text-align: right;">
                                                        @php
                                                            $btnClass = 'lp-btn-teal';
                                                            $btnLabel = 'Fill & Submit';
                                                            $btnIcon = 'fa-upload';
                                                            if ($row['status'] === 'need_revision') {
                                                                $btnClass = 'lp-btn-danger';
                                                                $btnLabel = 'Fix Revision';
                                                                $btnIcon = 'fa-wrench';
                                                            } elseif ($row['status'] === 'completed') {
                                                                $btnClass = 'lp-btn-soft';
                                                                $btnLabel = 'View';
                                                                $btnIcon = 'fa-eye';
                                                            } elseif ($row['status'] === 'in_review') {
                                                                $btnClass = 'lp-btn-info-soft';
                                                                $btnLabel = 'View / Edit';
                                                                $btnIcon = 'fa-eye';
                                                            }
                                                        @endphp
                                                        <a href="{{ route('employee.lesson-plan.submit-form', ['targetId' => $target->id, 'assignmentId' => $a->id]) }}"
                                                           class="lp-btn {{ $btnClass }} lp-btn-sm">
                                                            <i class="fa {{ $btnIcon }}"></i> {{ $btnLabel }}
                                                        </a>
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

                <div id="emptyFilterState" class="lp-notice lp-notice-info" style="display: none;">
                    <div class="lp-notice-text">
                        <i class="fa fa-filter"></i>
                        <span>No lesson plan targets match the selected filters.</span>
                    </div>
                    <button type="button" class="lp-btn lp-btn-soft lp-btn-xs" id="btnResetFilters">Reset Filters</button>
                </div>
            @endif
        </div>
    </div>
@endsection

@section('content-script')
    <script>
        $(document).ready(function() {
            var activeStatusFilter = 'all';
            var allExpanded = false;

            function rowMatchesStatus(rowStatus, filter) {
                if (filter === 'all') return true;
                if (filter === 'action_required') {
                    return rowStatus === 'need_revision' || rowStatus === 'incomplete';
                }
                return rowStatus === filter;
            }

            function applyFilters() {
                var cls = $('#filterClass').val() || '';
                var subj = $('#filterSubject').val() || '';
                var q = ($('#filterSearch').val() || '').toLowerCase().trim();
                var visiblePanels = 0;

                $('.lp-target-panel').each(function() {
                    var $panel = $(this);
                    var searchBlob = ($panel.data('search') || '').toString();
                    var searchMatch = !q || searchBlob.indexOf(q) !== -1;
                    var visibleRows = 0;

                    $panel.find('.lp-assignment-row').each(function() {
                        var $row = $(this);
                        var rStatus = $row.data('row-status');
                        var rClass = $row.data('class');
                        var rSubj = $row.data('subject');

                        var ok = rowMatchesStatus(rStatus, activeStatusFilter)
                            && (!cls || rClass === cls)
                            && (!subj || rSubj === subj)
                            && (searchMatch || (rClass + ' ' + rSubj).toLowerCase().indexOf(q) !== -1);

                        $row.toggle(ok);
                        if (ok) visibleRows++;
                    });

                    if (visibleRows > 0) {
                        $panel.show();
                        visiblePanels++;
                        if (activeStatusFilter !== 'all' || cls || subj || q) {
                            $panel.find('.panel-collapse').collapse('show');
                        }
                    } else {
                        $panel.hide();
                    }
                });

                $('#emptyFilterState').toggle(visiblePanels === 0);
            }

            function setStatusFilter(filter) {
                activeStatusFilter = filter;
                $('#statusFilterPills .lp-pill-btn').removeClass('active');
                $('#statusFilterPills .lp-pill-btn[data-filter="' + filter + '"]').addClass('active');
                $('.lp-kpi').removeClass('active-filter');
                $('.lp-kpi[data-status-filter="' + filter + '"]').addClass('active-filter');
                applyFilters();
            }

            $('#statusFilterPills .lp-pill-btn').on('click', function() {
                setStatusFilter($(this).data('filter'));
            });

            $('.lp-kpi').on('click', function() {
                var targetFilter = $(this).data('status-filter');
                setStatusFilter(activeStatusFilter === targetFilter ? 'all' : targetFilter);
            });

            $('#btnFilterRevisionOnly').on('click', function() {
                setStatusFilter('need_revision');
            });

            $('#btnResetFilters').on('click', function() {
                $('#filterClass').val('');
                $('#filterSubject').val('');
                $('#filterSearch').val('');
                setStatusFilter('all');
            });

            $('#filterClass, #filterSubject').on('change', applyFilters);
            $('#filterSearch').on('input', applyFilters);

            $('#btnToggleAllPanels').on('click', function() {
                allExpanded = !allExpanded;
                $('.lp-target-panel:visible .panel-collapse').collapse(allExpanded ? 'show' : 'hide');
                $(this).find('span').text(allExpanded ? 'Collapse All' : 'Expand All');
                $(this).find('i').toggleClass('fa-expand', !allExpanded).toggleClass('fa-compress', allExpanded);
            });

            $('.panel-collapse').on('show.bs.collapse', function() {
                $(this).closest('.lp-target-panel').find('.toggle-icon')
                    .removeClass('fa-chevron-right').addClass('fa-chevron-down');
            }).on('hide.bs.collapse', function() {
                $(this).closest('.lp-target-panel').find('.toggle-icon')
                    .removeClass('fa-chevron-down').addClass('fa-chevron-right');
            });
        });
    </script>
@endsection
