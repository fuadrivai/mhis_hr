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
                    <div class="lp-topbar-icon"><i class="fa fa-list-alt"></i></div>
                    <div>
                        <h1>{{ $target->description ?: 'Monitoring Target Details' }}</h1>
                        <p>
                            Deadline: <strong>{{ $deadline->format('d M Y') }}</strong>
                            @if($daysRemaining < 0)
                                · <span style="color:#dc2626; font-weight:700;">Overdue {{ abs($daysRemaining) }}d</span>
                            @elseif($daysRemaining === 0)
                                · <span style="color:#dc2626; font-weight:700;">Due Today</span>
                            @elseif($daysRemaining <= 7)
                                · <span style="color:#d97706; font-weight:700;">Due in {{ $daysRemaining }}d</span>
                            @else
                                · <span>In {{ $daysRemaining }} days</span>
                            @endif
                            · {{ $target->months->map(fn ($m) => $m->month . ' ' . $m->year)->implode(', ') }}
                        </p>
                    </div>
                </div>
                <div class="lp-pill-group">
                    @if(!empty($groupedData))
                        <button type="button" class="lp-btn lp-btn-teal lp-btn-sm" data-toggle="modal" data-target="#lpExportModal">
                            <i class="fa fa-file-excel-o"></i> Export Excel
                        </button>
                        <button type="button" class="lp-btn lp-btn-primary lp-btn-sm" data-toggle="modal" data-target="#lpPrintModal">
                            <i class="fa fa-print"></i> Print Report
                        </button>
                        <button type="button" class="lp-btn lp-btn-success lp-btn-sm" data-toggle="modal" data-target="#lpNotifyModal">
                            <i class="fa fa-whatsapp"></i> WhatsApp Notify
                        </button>
                    @endif
                    <a href="{{ route('employee.lesson-plan.monitoring.index') }}" class="lp-btn lp-btn-soft lp-btn-sm">
                        <i class="fa fa-arrow-left"></i> Back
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

            {{-- KPI Cards --}}
            <div class="lp-kpi-grid">
                <div class="lp-kpi active-filter" data-kpi-filter="all">
                    <div class="lp-kpi-icon lp-tone-blue"><i class="fa fa-book"></i></div>
                    <div>
                        <div class="lp-kpi-val">{{ $summary['subjects_total'] }} <small>({{ $summary['teachers_total'] }} teachers)</small></div>
                        <div class="lp-kpi-label">Monitored Subjects</div>
                    </div>
                </div>
                <div class="lp-kpi" data-kpi-filter="on_time">
                    <div class="lp-kpi-icon lp-tone-green"><i class="fa fa-calendar-check-o"></i></div>
                    <div>
                        <div class="lp-kpi-val">{{ $summary['on_time_weeks'] }} <small>/ {{ $summary['expected_weeks'] }} wks</small></div>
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

            @if(empty($groupedData))
                <div class="lp-notice lp-notice-info">
                    <div class="lp-notice-text">
                        <i class="fa fa-info-circle"></i>
                        <span>No data available for the monitored categories in this target.</span>
                    </div>
                </div>
            @else
                {{-- View Tabs --}}
                <div class="lp-filter-bar" style="padding: 10px 14px;">
                    <div class="lp-pill-group" id="monitoringViewTabs">
                        <button type="button" class="lp-pill-btn active" data-tab="subjects">
                            <i class="fa fa-book"></i> By Subject
                            <span class="lp-badge lp-badge-blue" style="padding: 2px 7px;">{{ $summary['subjects_total'] }}</span>
                        </button>
                        <button type="button" class="lp-pill-btn" data-tab="teachers">
                            <i class="fa fa-users"></i> By Teacher
                            <span class="lp-badge lp-badge-teal" style="padding: 2px 7px;">{{ $summary['teachers_total'] }}</span>
                        </button>
                    </div>
                    <div style="font-size: 12px; color: #64748b;">
                        <i class="fa fa-info-circle"></i> Deadline compliance is calculated from each week's <strong>first submission</strong> timestamp against <strong>{{ $deadline->format('d M Y') }}</strong>.
                    </div>
                </div>

                {{-- Filter Bar --}}
                <div class="lp-filter-bar">
                    <div class="lp-pill-group" id="complianceFilterPills">
                        <button type="button" class="lp-pill-btn active" data-filter="all">All</button>
                        <button type="button" class="lp-pill-btn" data-filter="has_late">Has Late</button>
                        <button type="button" class="lp-pill-btn" data-filter="need_attention">Missing / Revision</button>
                        <button type="button" class="lp-pill-btn" data-filter="on_time">On Time</button>
                        <button type="button" class="lp-pill-btn" data-filter="completed">Completed</button>
                    </div>

                    <div class="lp-controls-group">
                        @if($categoryOptions->count() > 1)
                            <select id="filterCategory" class="lp-control">
                                <option value="">All Categories</option>
                                @foreach($categoryOptions as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        @endif
                        <select id="sortRows" class="lp-control" title="Sort rows">
                            <option value="az">Sort: A – Z</option>
                            <option value="most_late">Sort: Most Late</option>
                            <option value="most_missing">Sort: Most Not Submitted</option>
                            <option value="lowest_ontime">Sort: Lowest On-Time %</option>
                        </select>
                        <div class="lp-search-wrap">
                            <i class="fa fa-search"></i>
                            <input type="text" id="filterSearch" class="lp-control" placeholder="Search subject or teacher...">
                        </div>
                        <button type="button" class="lp-btn lp-btn-soft" id="btnResetFilters" title="Reset Filters">
                            <i class="fa fa-undo"></i> Reset
                        </button>
                    </div>
                </div>

                {{-- TAB 1: BY SUBJECT --}}
                <div id="tabPanelSubjects" class="lp-tab-panel">
                    <div class="lp-card">
                        <div class="lp-card-body-table table-responsive">
                            <table class="lp-table">
                                <thead>
                                    <tr>
                                        <th style="width: 24%;">Subject &amp; Category</th>
                                        <th style="width: 30%;">Approval Progress</th>
                                        <th style="width: 32%;">First Submit vs Deadline</th>
                                        <th style="width: 14%; text-align: right;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($groupedData as $subjectId => $data)
                                        @php
                                            $subOnTimeRate = $data['total_expected'] > 0
                                                ? round(($data['on_time_count'] / $data['total_expected']) * 100, 1)
                                                : 0;
                                        @endphp
                                        <tr class="lp-subject-row"
                                            data-status="{{ $data['filter_status'] }}"
                                            data-category="{{ $data['category_name'] }}"
                                            data-name="{{ strtolower($data['subject_name']) }}"
                                            data-late="{{ $data['late_count'] }}"
                                            data-missing="{{ $data['not_submitted_count'] }}"
                                            data-ontime-rate="{{ $subOnTimeRate }}"
                                            data-search="{{ strtolower($data['subject_name'] . ' ' . $data['category_name']) }}">
                                            <td>
                                                <strong style="color: #1e293b;">{{ $data['subject_name'] }}</strong>
                                                <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-top: 4px;">
                                                    <span class="lp-badge lp-badge-blue">{{ $data['category_name'] }}</span>
                                                    <span class="lp-badge lp-badge-muted">{{ $data['teacher_count'] }} teacher(s)</span>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="lp-seg-bar" title="Approved: {{ $data['total_approved'] }}, Revision: {{ $data['total_revision'] }}, Submitted: {{ $data['total_submitted'] }}, Empty: {{ $data['total_unfilled'] }}">
                                                    @if($data['progress_approved'] > 0)
                                                        <div class="lp-seg-approved" style="width: {{ $data['progress_approved'] }}%;"></div>
                                                    @endif
                                                    @if($data['progress_revision'] > 0)
                                                        <div class="lp-seg-revision" style="width: {{ $data['progress_revision'] }}%;"></div>
                                                    @endif
                                                    @if($data['progress_submitted'] > 0)
                                                        <div class="lp-seg-submitted" style="width: {{ $data['progress_submitted'] }}%;"></div>
                                                    @endif
                                                </div>
                                                <div class="lp-seg-legend">
                                                    <span>
                                                        <strong style="color:#059669;">{{ $data['total_approved'] }}</strong> Appr
                                                        · <strong style="color:#2563eb;">{{ $data['total_submitted'] }}</strong> Review
                                                        @if($data['total_revision'] > 0)
                                                            · <strong style="color:#dc2626;">{{ $data['total_revision'] }}</strong> Rev
                                                        @endif
                                                        · <strong>{{ $data['total_unfilled'] }}</strong> Empty
                                                    </span>
                                                    <span>{{ $data['total_expected'] }} wks</span>
                                                </div>
                                            </td>
                                            <td>
                                                <div style="display: flex; flex-wrap: wrap; gap: 5px;">
                                                    <span class="lp-badge lp-badge-green"><i class="fa fa-check"></i> {{ $data['on_time_count'] }} On Time</span>
                                                    @if($data['late_count'] > 0)
                                                        <span class="lp-badge lp-badge-red"><i class="fa fa-clock-o"></i> {{ $data['late_count'] }} Late (max +{{ $data['max_days_late'] }}d)</span>
                                                    @endif
                                                    @if($data['not_submitted_count'] > 0)
                                                        <span class="lp-badge lp-badge-amber">{{ $data['not_submitted_count'] }} Not Submitted</span>
                                                    @endif
                                                </div>
                                                <div style="font-size: 11.5px; color: #64748b; margin-top: 5px;">
                                                    @if($data['earliest_submit_at'])
                                                        First: <strong>{{ $data['earliest_submit_at']->format('d M Y') }}</strong>
                                                        @if($data['latest_first_submit_at'] && !$data['latest_first_submit_at']->isSameDay($data['earliest_submit_at']))
                                                            · Latest: <strong>{{ $data['latest_first_submit_at']->format('d M Y') }}</strong>
                                                        @endif
                                                    @else
                                                        <em>No submissions yet</em>
                                                    @endif
                                                </div>
                                            </td>
                                            <td style="text-align: right;">
                                                <a href="{{ route('employee.lesson-plan.monitoring.subject', ['id' => $target->id, 'subject_id' => $subjectId]) }}"
                                                   class="lp-btn lp-btn-info-soft lp-btn-sm">
                                                    <i class="fa fa-eye"></i> View Details
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- TAB 2: BY TEACHER --}}
                <div id="tabPanelTeachers" class="lp-tab-panel" style="display: none;">
                    <div class="lp-card">
                        <div class="lp-card-body-table table-responsive">
                            <table class="lp-table">
                                <thead>
                                    <tr>
                                        <th style="width: 22%;">Teacher</th>
                                        <th style="width: 26%;">Assigned Subjects &amp; Classes</th>
                                        <th style="width: 24%;">Approval Progress</th>
                                        <th style="width: 28%;">First Submit vs Deadline</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($teacherRows as $tRow)
                                        @php
                                            $tCats = collect($tRow['assignments'])->pluck('category_name')->unique()->implode('|');
                                            $tOnTimeRate = $tRow['total_expected'] > 0
                                                ? round(($tRow['on_time_count'] / $tRow['total_expected']) * 100, 1)
                                                : 0;
                                        @endphp
                                        <tr class="lp-teacher-row"
                                            data-status="{{ $tRow['filter_status'] }}"
                                            data-categories="{{ $tCats }}"
                                            data-name="{{ strtolower($tRow['employee_name']) }}"
                                            data-late="{{ $tRow['late_count'] }}"
                                            data-missing="{{ $tRow['not_submitted_count'] }}"
                                            data-ontime-rate="{{ $tOnTimeRate }}"
                                            data-search="{{ $tRow['search_blob'] }}">
                                            <td>
                                                <strong style="color: #1e293b;">{{ $tRow['employee_name'] }}</strong>
                                                <div style="font-size: 11.5px; color: #64748b; margin-top: 2px;">
                                                    {{ $tRow['assignments_count'] }} class assignment(s)
                                                </div>
                                            </td>
                                            <td>
                                                <div style="display: flex; flex-wrap: wrap; gap: 4px; align-items: center;">
                                                    @foreach($tRow['assignments'] as $asgIdx => $asg)
                                                        <a href="{{ route('employee.lesson-plan.monitoring.subject', ['id' => $target->id, 'subject_id' => $asg['subject_id']]) }}"
                                                           class="lp-badge lp-badge-blue {{ $asgIdx >= 6 ? 'lp-extra-asg' : '' }}"
                                                           style="text-decoration: none; font-size: 11px; padding: 3px 8px; {{ $asgIdx >= 6 ? 'display: none;' : '' }}"
                                                           title="Open {{ $asg['subject_name'] }} details">
                                                            {{ $asg['subject_name'] }} · {{ $asg['class_name'] }}
                                                        </a>
                                                    @endforeach
                                                    @if(count($tRow['assignments']) > 6)
                                                        <button type="button"
                                                                class="lp-badge lp-badge-muted lp-toggle-more-asg"
                                                                data-extra="{{ count($tRow['assignments']) - 6 }}"
                                                                style="border: 1px solid #cbd5e1; cursor: pointer; font-size: 11px; padding: 3px 8px;">
                                                            +{{ count($tRow['assignments']) - 6 }} more
                                                        </button>
                                                    @endif
                                                </div>
                                            </td>
                                            <td>
                                                <div class="lp-seg-bar">
                                                    @if($tRow['progress_approved'] > 0)
                                                        <div class="lp-seg-approved" style="width: {{ $tRow['progress_approved'] }}%;"></div>
                                                    @endif
                                                    @if($tRow['progress_revision'] > 0)
                                                        <div class="lp-seg-revision" style="width: {{ $tRow['progress_revision'] }}%;"></div>
                                                    @endif
                                                    @if($tRow['progress_submitted'] > 0)
                                                        <div class="lp-seg-submitted" style="width: {{ $tRow['progress_submitted'] }}%;"></div>
                                                    @endif
                                                </div>
                                                <div class="lp-seg-legend">
                                                    <span>
                                                        <strong style="color:#059669;">{{ $tRow['total_approved'] }}</strong> Appr
                                                        · <strong style="color:#2563eb;">{{ $tRow['total_submitted'] }}</strong> Review
                                                        @if($tRow['total_revision'] > 0)
                                                            · <strong style="color:#dc2626;">{{ $tRow['total_revision'] }}</strong> Rev
                                                        @endif
                                                        · <strong>{{ $tRow['total_unfilled'] }}</strong> Empty
                                                    </span>
                                                    <span>{{ $tRow['total_expected'] }} wks</span>
                                                </div>
                                            </td>
                                            <td>
                                                <div style="display: flex; flex-wrap: wrap; gap: 5px;">
                                                    <span class="lp-badge lp-badge-green"><i class="fa fa-check"></i> {{ $tRow['on_time_count'] }} On Time</span>
                                                    @if($tRow['late_count'] > 0)
                                                        <span class="lp-badge lp-badge-red"><i class="fa fa-clock-o"></i> {{ $tRow['late_count'] }} Late (max +{{ $tRow['max_days_late'] }}d)</span>
                                                    @endif
                                                    @if($tRow['not_submitted_count'] > 0)
                                                        <span class="lp-badge lp-badge-amber">{{ $tRow['not_submitted_count'] }} Not Submitted</span>
                                                    @endif
                                                </div>
                                                <div style="font-size: 11.5px; color: #64748b; margin-top: 5px;">
                                                    @if($tRow['earliest_submit_at'])
                                                        First Submit: <strong>{{ $tRow['earliest_submit_at']->format('d M Y, H:i') }}</strong>
                                                        @if($tRow['latest_first_submit_at'] && !$tRow['latest_first_submit_at']->isSameDay($tRow['earliest_submit_at']))
                                                            <br>Last Week Added: <strong>{{ $tRow['latest_first_submit_at']->format('d M Y, H:i') }}</strong>
                                                        @endif
                                                    @else
                                                        <em>Has not submitted any week yet</em>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div id="emptyMonitoringFilterState" class="lp-notice lp-notice-info" style="display: none;">
                    <div class="lp-notice-text">
                        <i class="fa fa-filter"></i>
                        <span>No records match the active filters.</span>
                    </div>
                    <button type="button" class="lp-btn lp-btn-soft lp-btn-xs" id="btnResetEmpty">Reset Filters</button>
                </div>
            @endif
        </div>
    </div>

    {{-- Print Modal --}}
    <div class="modal fade" id="lpPrintModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content" style="border-radius: 14px; overflow: hidden;">
                <form action="{{ route('employee.lesson-plan.monitoring.print', $target->id) }}" method="POST" target="_blank">
                    @csrf
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title"><i class="fa fa-print"></i> Print Monitoring Report</h4>
                    </div>
                    <div class="modal-body">
                        <p style="font-size: 13px; color: #475569;">Select categories to include in the printable report:</p>
                        <div style="display: flex; flex-wrap: wrap; gap: 10px; max-height: 200px; overflow-y: auto; padding-right: 4px;">
                            @foreach($monitorRoles as $role)
                                @if($role->subjectCategory && $target->appliesToCategory($role->subject_category_id))
                                    <label style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border: 1px solid #e2e8f0; border-radius: 8px; background: #f8fafc; cursor: pointer; font-weight: 600; font-size: 12.5px;">
                                        <input type="checkbox" name="category_ids[]" value="{{ $role->subject_category_id }}" checked style="margin:0;">
                                        {{ $role->subjectCategory->name }}
                                    </label>
                                @endif
                            @endforeach
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary"><i class="fa fa-print"></i> Print Selected</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- WhatsApp Notification Modal --}}
    <div class="modal fade" id="lpNotifyModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content" style="border-radius: 14px; overflow: hidden;">
                <form action="{{ route('employee.lesson-plan.monitoring.notify', $target->id) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title"><i class="fa fa-whatsapp text-success"></i> Send WhatsApp Notification</h4>
                    </div>
                    <div class="modal-body">
                        <p style="font-size: 13px; color: #475569;">Select categories to include in the notification summary:</p>
                        <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; max-height: 200px; overflow-y: auto; padding-right: 4px;">
                            @foreach($monitorRoles as $role)
                                @if($role->subjectCategory && $target->appliesToCategory($role->subject_category_id))
                                    <label style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border: 1px solid #e2e8f0; border-radius: 8px; background: #f8fafc; cursor: pointer; font-weight: 600; font-size: 12.5px;">
                                        <input type="checkbox" name="category_ids[]" value="{{ $role->subject_category_id }}" checked style="margin:0;">
                                        {{ $role->subjectCategory->name }}
                                    </label>
                                @endif
                            @endforeach
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="whatsapp_numbers">WhatsApp Numbers (comma-separated, start with 62 or 0) <span class="text-danger">*</span></label>
                            <input type="text" name="whatsapp_numbers" id="whatsapp_numbers" class="form-control" required placeholder="e.g. 6281383151326, 6281234567890">
                            <small class="text-muted">Messages are sent sequentially to all listed numbers.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success"><i class="fa fa-paper-plane"></i> Send Notification</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Export Excel Modal --}}
    <div class="modal fade" id="lpExportModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content" style="border-radius: 14px; overflow: hidden;">
                <form id="lpExportForm" action="{{ route('employee.lesson-plan.monitoring.export', $target->id) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title"><i class="fa fa-file-excel-o text-success"></i> Export Lesson Plan Compliance (.xlsx)</h4>
                    </div>
                    <div class="modal-body">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <span style="font-size: 13px; font-weight: 600; color: #334155;">Select categories to export:</span>
                            <div style="display: flex; gap: 8px;">
                                <button type="button" class="btn btn-xs btn-default" id="btnExportSelectAll">Select All</button>
                                <button type="button" class="btn btn-xs btn-default" id="btnExportClearAll">Clear</button>
                            </div>
                        </div>
                        <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; max-height: 200px; overflow-y: auto; padding-right: 4px;">
                            @foreach($monitorRoles as $role)
                                @if($role->subjectCategory && $target->appliesToCategory($role->subject_category_id))
                                    <label style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border: 1px solid #e2e8f0; border-radius: 8px; background: #f8fafc; cursor: pointer; font-weight: 600; font-size: 12.5px;">
                                        <input type="checkbox" name="category_ids[]" class="lp-export-cat-check" value="{{ $role->subject_category_id }}" checked style="margin:0;">
                                        {{ $role->subjectCategory->name }}
                                    </label>
                                @endif
                            @endforeach
                        </div>
                        <div id="exportCatWarning" class="alert alert-danger" style="display: none; padding: 8px 12px; font-size: 12px; margin-bottom: 12px;">
                            Please select at least one category before exporting.
                        </div>
                        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px; font-size: 12px; color: #475569;">
                            <strong>Included Sheets (Sorted A–Z &amp; Filterable in Excel):</strong>
                            <ul style="margin: 6px 0 0 18px; padding: 0;">
                                <li><strong>Summary Per Teacher</strong> — On Time, Late, Not Submitted, Rates &amp; Totals</li>
                                <li><strong>Per Subject &amp; Class</strong> — Breakdown per teacher, subject &amp; class</li>
                                <li><strong>Weekly Detail</strong> — Week-by-week first submit timestamps vs deadline</li>
                            </ul>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success"><i class="fa fa-download"></i> Download Excel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('content-script')
    <script>
        $(document).ready(function() {
            var activeTab = 'subjects';
            var activeFilter = 'all';

            function rowMatchesFilter(status, filter) {
                if (filter === 'all') return true;
                if (filter === 'on_time') {
                    return status === 'on_time' || status === 'completed';
                }
                return status === filter;
            }

            function applySort() {
                var sortBy = $('#sortRows').val() || 'az';
                var $tbody = activeTab === 'subjects'
                    ? $('#tabPanelSubjects tbody')
                    : $('#tabPanelTeachers tbody');
                var rowSel = activeTab === 'subjects' ? '.lp-subject-row' : '.lp-teacher-row';
                var $rows = $tbody.children(rowSel).get();

                $rows.sort(function(a, b) {
                    var $a = $(a), $b = $(b);
                    var nameA = String($a.data('name') || '');
                    var nameB = String($b.data('name') || '');

                    if (sortBy === 'most_late') {
                        var diffLate = (Number($b.data('late')) || 0) - (Number($a.data('late')) || 0);
                        return diffLate !== 0 ? diffLate : nameA.localeCompare(nameB);
                    }
                    if (sortBy === 'most_missing') {
                        var diffMiss = (Number($b.data('missing')) || 0) - (Number($a.data('missing')) || 0);
                        return diffMiss !== 0 ? diffMiss : nameA.localeCompare(nameB);
                    }
                    if (sortBy === 'lowest_ontime') {
                        var diffRate = (Number($a.data('ontime-rate')) || 0) - (Number($b.data('ontime-rate')) || 0);
                        return diffRate !== 0 ? diffRate : nameA.localeCompare(nameB);
                    }
                    return nameA.localeCompare(nameB);
                });

                $.each($rows, function(_, row) {
                    $tbody.append(row);
                });
            }

            function applyFilters() {
                var cat = $('#filterCategory').val() || '';
                var q = ($('#filterSearch').val() || '').toLowerCase().trim();
                var visible = 0;

                if (activeTab === 'subjects') {
                    $('.lp-subject-row').each(function() {
                        var $row = $(this);
                        var ok = rowMatchesFilter($row.data('status'), activeFilter)
                            && (!cat || $row.data('category') === cat)
                            && (!q || String($row.data('search') || '').indexOf(q) !== -1);
                        $row.toggle(ok);
                        if (ok) visible++;
                    });
                } else {
                    $('.lp-teacher-row').each(function() {
                        var $row = $(this);
                        var rowCats = String($row.data('categories') || '').split('|');
                        var ok = rowMatchesFilter($row.data('status'), activeFilter)
                            && (!cat || rowCats.indexOf(cat) !== -1)
                            && (!q || String($row.data('search') || '').indexOf(q) !== -1);
                        $row.toggle(ok);
                        if (ok) visible++;
                    });
                }

                $('#emptyMonitoringFilterState').toggle(visible === 0);
            }

            function setFilter(filter) {
                activeFilter = filter;
                $('#complianceFilterPills .lp-pill-btn').removeClass('active');
                $('#complianceFilterPills .lp-pill-btn[data-filter="' + filter + '"]').addClass('active');
                $('.lp-kpi').removeClass('active-filter');
                $('.lp-kpi[data-kpi-filter="' + filter + '"]').addClass('active-filter');
                applyFilters();
            }

            $('#monitoringViewTabs .lp-pill-btn').on('click', function() {
                activeTab = $(this).data('tab');
                $('#monitoringViewTabs .lp-pill-btn').removeClass('active');
                $(this).addClass('active');
                $('#tabPanelSubjects').toggle(activeTab === 'subjects');
                $('#tabPanelTeachers').toggle(activeTab === 'teachers');
                applySort();
                applyFilters();
            });

            $('#complianceFilterPills .lp-pill-btn').on('click', function() {
                setFilter($(this).data('filter'));
            });

            $('.lp-kpi').on('click', function() {
                var target = $(this).data('kpi-filter');
                setFilter(activeFilter === target ? 'all' : target);
            });

            $('#filterCategory').on('change', applyFilters);
            $('#sortRows').on('change', applySort);
            $('#filterSearch').on('input', applyFilters);

            $(document).on('click', '.lp-toggle-more-asg', function() {
                var $btn = $(this);
                var $extras = $btn.closest('td').find('.lp-extra-asg');
                var expanded = $btn.data('expanded') === true;
                $extras.css('display', expanded ? 'none' : 'inline-flex');
                $btn.data('expanded', !expanded);
                $btn.text(expanded ? ('+' + $btn.data('extra') + ' more') : 'Show less');
            });

            $('#btnResetFilters, #btnResetEmpty').on('click', function() {
                $('#filterCategory').val('');
                $('#sortRows').val('az');
                $('#filterSearch').val('');
                applySort();
                setFilter('all');
            });

            $('#btnExportSelectAll').on('click', function() {
                $('.lp-export-cat-check').prop('checked', true);
                $('#exportCatWarning').hide();
            });

            $('#btnExportClearAll').on('click', function() {
                $('.lp-export-cat-check').prop('checked', false);
            });

            $('.lp-export-cat-check').on('change', function() {
                if ($('.lp-export-cat-check:checked').length > 0) {
                    $('#exportCatWarning').hide();
                }
            });

            $('#lpExportForm').on('submit', function(e) {
                if ($('.lp-export-cat-check:checked').length === 0) {
                    e.preventDefault();
                    $('#exportCatWarning').show();
                    return false;
                }
                $('#lpExportModal').modal('hide');
            });
        });
    </script>
@endsection
