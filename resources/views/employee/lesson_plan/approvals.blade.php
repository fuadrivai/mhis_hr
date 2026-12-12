@extends('layouts.main-layout')

@section('content-class')
    @include('employee.lesson_plan._styles')
    <style>
        .lp-bulk-bar {
            position: sticky;
            bottom: 14px;
            z-index: 50;
            background: #1e293b;
            color: #ffffff;
            border-radius: 14px;
            padding: 12px 18px;
            margin-top: 16px;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.25);
            display: none;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .lp-bulk-bar.visible {
            display: flex;
        }
        .lp-chip-group {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 10px;
        }
        .lp-chip {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 999px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #334155;
            font-size: 11.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .lp-chip:hover {
            background: #e2e8f0;
            border-color: #94a3b8;
        }
        .lp-check {
            width: 16px;
            height: 16px;
            cursor: pointer;
            margin: 0 !important;
        }
        .lp-prev-rev {
            background: #fff7ed;
            border-left: 3px solid #d97706;
            color: #7c2d12;
            padding: 5px 9px;
            margin-top: 6px;
            border-radius: 4px;
            font-size: 11.5px;
            line-height: 1.4;
        }
    </style>
@endsection

@section('content-child')
    <div class="col-md-12 col-sm-12">
        <div class="lp-wrap">
            {{-- Topbar --}}
            <div class="lp-topbar">
                <div class="lp-topbar-title">
                    <div class="lp-topbar-icon"><i class="fa fa-check-square-o"></i></div>
                    <div>
                        <h1>Lesson Plan Approvals</h1>
                        <p>Review pending teacher submissions by package, verify resubmissions, or approve in batch</p>
                    </div>
                </div>
                <div class="lp-pill-group">
                    <button type="button" class="lp-btn lp-btn-soft lp-btn-sm" id="btnTogglePackages">
                        <i class="fa fa-compress"></i> <span>Collapse All</span>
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
            @if($errors->any())
                <div class="lp-notice lp-notice-danger">
                    <div class="lp-notice-text"><i class="fa fa-exclamation-triangle"></i> <span>{{ $errors->first() }}</span></div>
                </div>
            @endif

            {{-- KPI Cards --}}
            <div class="lp-kpi-grid">
                <div class="lp-kpi active-filter" data-kpi-action="pending_all">
                    <div class="lp-kpi-icon lp-tone-blue"><i class="fa fa-inbox"></i></div>
                    <div>
                        <div class="lp-kpi-val">{{ $summary['pending_total'] }} <small>({{ $summary['packages_total'] }} pkg)</small></div>
                        <div class="lp-kpi-label">Pending Your Review</div>
                    </div>
                </div>
                <div class="lp-kpi" data-kpi-action="resubmitted_only">
                    <div class="lp-kpi-icon lp-tone-red"><i class="fa fa-refresh"></i></div>
                    <div>
                        <div class="lp-kpi-val">{{ $summary['resubmitted_total'] }}</div>
                        <div class="lp-kpi-label">Resubmitted After Revision</div>
                    </div>
                </div>
                <div class="lp-kpi" data-kpi-action="waiting_tab">
                    <div class="lp-kpi-icon lp-tone-amber"><i class="fa fa-hourglass-half"></i></div>
                    <div>
                        <div class="lp-kpi-val">{{ $summary['waiting_revision_total'] }}</div>
                        <div class="lp-kpi-label">Waiting Teacher Revision</div>
                    </div>
                </div>
                <div class="lp-kpi" data-kpi-action="history_tab">
                    <div class="lp-kpi-icon lp-tone-green"><i class="fa fa-history"></i></div>
                    <div>
                        <div class="lp-kpi-val">{{ $summary['processed_total'] }}</div>
                        <div class="lp-kpi-label">Total Reviewed by You</div>
                    </div>
                </div>
            </div>

            {{-- View Tabs --}}
            <div class="lp-filter-bar" style="padding: 10px 14px;">
                <div class="lp-pill-group" id="approvalTabs">
                    <button type="button" class="lp-pill-btn active" data-tab="pending">
                        <i class="fa fa-inbox"></i> Pending Review
                        <span class="lp-badge lp-badge-blue" style="padding: 2px 7px;">{{ $summary['pending_total'] }}</span>
                    </button>
                    <button type="button" class="lp-pill-btn" data-tab="waiting">
                        <i class="fa fa-exclamation-circle"></i> Waiting Teacher Revision
                        <span class="lp-badge lp-badge-amber" style="padding: 2px 7px;">{{ $summary['waiting_revision_total'] }}</span>
                    </button>
                    <button type="button" class="lp-pill-btn" data-tab="history">
                        <i class="fa fa-history"></i> Review History (Latest 50)
                    </button>
                </div>
            </div>

            {{-- TAB 1: PENDING REVIEW --}}
            <div id="tabPanelPending" class="lp-tab-panel">
                {{-- Filter Bar --}}
                <div class="lp-filter-bar">
                    <div class="lp-pill-group" id="pendingModePills">
                        <button type="button" class="lp-pill-btn active" data-mode="all">All Pending</button>
                        <button type="button" class="lp-pill-btn" data-mode="resubmitted">
                            Resubmitted Only ({{ $summary['resubmitted_total'] }})
                        </button>
                    </div>
                    <div class="lp-controls-group">
                        <select id="filterTeacher" class="lp-control">
                            <option value="">All Teachers</option>
                            @foreach($teacherOptions as $t)
                                <option value="{{ $t }}">{{ $t }}</option>
                            @endforeach
                        </select>
                        <select id="filterSubject" class="lp-control">
                            <option value="">All Subjects</option>
                            @foreach($subjectOptions as $s)
                                <option value="{{ $s }}">{{ $s }}</option>
                            @endforeach
                        </select>
                        <select id="filterClass" class="lp-control">
                            <option value="">All Classes</option>
                            @foreach($classOptions as $c)
                                <option value="{{ $c }}">{{ $c }}</option>
                            @endforeach
                        </select>
                        <select id="filterMonth" class="lp-control">
                            <option value="">All Months</option>
                            @foreach($monthOptions as $m)
                                <option value="{{ $m }}">{{ $m }}</option>
                            @endforeach
                        </select>
                        <div class="lp-search-wrap">
                            <i class="fa fa-search"></i>
                            <input type="text" id="filterSearch" class="lp-control" placeholder="Search title or teacher...">
                        </div>
                        <button type="button" class="lp-btn lp-btn-soft" id="btnResetApprovalFilters" title="Reset Filters">
                            <i class="fa fa-undo"></i> Reset
                        </button>
                    </div>
                </div>

                @if(empty($packages))
                    <div class="lp-notice lp-notice-success">
                        <div class="lp-notice-text">
                            <i class="fa fa-check-circle"></i>
                            <span>All caught up! There are no pending lesson plans waiting for your review.</span>
                        </div>
                    </div>
                @else
                    <div id="approvalPackagesContainer">
                        @foreach($packages as $pkg)
                            @php
                                $collapseId = 'pkg_' . $pkg['key'];
                                $pkgIds = $pkg['items']->pluck('id')->values();
                                $days = $pkg['days_remaining'];
                            @endphp
                            <div class="lp-card lp-pkg-card"
                                 data-teacher="{{ $pkg['teacher'] }}"
                                 data-subject="{{ $pkg['subject'] }}"
                                 data-class="{{ $pkg['class'] }}"
                                 data-month="{{ $pkg['month_label'] }}"
                                 data-has-resubmitted="{{ $pkg['resubmitted_count'] > 0 ? '1' : '0' }}">
                                <div class="lp-card-header" style="cursor: default;">
                                    <div style="display: flex; align-items: flex-start; gap: 12px; flex: 1; min-width: 260px;">
                                        <div style="padding-top: 3px;">
                                            <input type="checkbox" class="lp-check lp-pkg-check" title="Select all in this package">
                                        </div>
                                        <div class="lp-card-title-block" style="flex: 1;">
                                            <div class="lp-card-title-row" data-toggle="collapse" data-target="#{{ $collapseId }}" style="cursor: pointer;">
                                                <i class="fa fa-chevron-down toggle-icon" style="width: 14px; color: #64748b;"></i>
                                                <h3 class="lp-card-title">{{ $pkg['teacher'] }}</h3>
                                                <span class="lp-badge lp-badge-blue">{{ $pkg['subject'] }} · {{ $pkg['class'] }}</span>
                                                <span class="lp-badge lp-badge-teal">{{ $pkg['month_label'] }}</span>
                                                @if($pkg['resubmitted_count'] > 0)
                                                    <span class="lp-badge lp-badge-red">
                                                        <i class="fa fa-refresh"></i> {{ $pkg['resubmitted_count'] }} Resubmitted
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="lp-card-meta-row">
                                                <span style="font-size: 12px; color: #64748b;">{{ $pkg['target_description'] }}</span>
                                                @if($pkg['deadline'])
                                                    <span style="font-size: 12px; color: #64748b;">· Due: <strong>{{ $pkg['deadline']->format('d M Y') }}</strong></span>
                                                    @if($days < 0)
                                                        <span class="lp-badge lp-badge-red">Overdue · {{ abs($days) }}d</span>
                                                    @elseif($days <= 7)
                                                        <span class="lp-badge lp-badge-amber">Due in {{ $days }}d</span>
                                                    @endif
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <span class="lp-badge lp-badge-muted">{{ $pkg['items']->count() }} week(s)</span>
                                        <button type="button"
                                                class="lp-btn lp-btn-success lp-btn-sm btn-approve-package"
                                                data-ids='@json($pkgIds)'
                                                data-label="{{ $pkg['teacher'] }} ({{ $pkg['class'] }} · {{ $pkg['month_label'] }})">
                                            <i class="fa fa-check-circle"></i> Approve All ({{ $pkg['items']->count() }})
                                        </button>
                                    </div>
                                </div>

                                <div id="{{ $collapseId }}" class="panel-collapse collapse in">
                                    <div class="lp-card-body-table table-responsive">
                                        <table class="lp-table">
                                            <thead>
                                                <tr>
                                                    <th style="width: 4%;"></th>
                                                    <th style="width: 14%;">Week</th>
                                                    <th style="width: 38%;">Lesson Plan Title &amp; Context</th>
                                                    <th style="width: 14%;">File</th>
                                                    <th style="width: 14%;">Submitted</th>
                                                    <th style="width: 16%; text-align: right;">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($pkg['items'] as $sub)
                                                    @php
                                                        $isResubmitted = $sub->approvals->isNotEmpty();
                                                        $lastRev = $sub->approvals->where('status', 'need_revision')->last();
                                                    @endphp
                                                    <tr class="lp-approval-row"
                                                        data-resubmitted="{{ $isResubmitted ? '1' : '0' }}"
                                                        data-search="{{ strtolower($pkg['teacher'] . ' ' . $pkg['subject'] . ' ' . $pkg['class'] . ' ' . $sub->title) }}"
                                                        style="{{ $isResubmitted ? 'background-color: #fffafa;' : '' }}">
                                                        <td>
                                                            <input type="checkbox" class="lp-check lp-row-check" value="{{ $sub->id }}">
                                                        </td>
                                                        <td>
                                                            <strong>Week {{ $sub->week_number }}</strong>
                                                            <div style="font-size: 11px; color: #64748b;">Level {{ $sub->current_approval_level }}</div>
                                                        </td>
                                                        <td>
                                                            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px;">
                                                                <strong style="color: #1e293b;">{{ $sub->title }}</strong>
                                                                @if($isResubmitted)
                                                                    <span class="lp-badge lp-badge-red"><i class="fa fa-refresh"></i> Resubmitted</span>
                                                                @endif
                                                            </div>
                                                            @if($lastRev && $lastRev->comments)
                                                                <div class="lp-prev-rev">
                                                                    <strong>Previous Revision Note:</strong> {{ $lastRev->comments }}
                                                                </div>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if($sub->is_no_lesson || empty($sub->file_link))
                                                                <span class="lp-badge lp-badge-muted"><i class="fa fa-calendar-times-o"></i> No Lesson</span>
                                                            @else
                                                                <a href="{{ $sub->file_link }}" target="_blank" class="lp-btn lp-btn-info-soft lp-btn-xs">
                                                                    <i class="fa fa-external-link"></i> Open File
                                                                </a>
                                                            @endif
                                                        </td>
                                                        <td style="font-size: 12px; color: #64748b;">
                                                            {{ $sub->updated_at ? $sub->updated_at->format('d M Y, H:i') : '-' }}
                                                        </td>
                                                        <td style="text-align: right;">
                                                            <div style="display: inline-flex; align-items: center; gap: 6px;">
                                                                <button type="button"
                                                                        class="lp-btn lp-btn-success lp-btn-xs btn-single-approve"
                                                                        data-url="{{ route('lesson-plan.approvals.process', $sub->id) }}">
                                                                    <i class="fa fa-check"></i> Approve
                                                                </button>
                                                                <button type="button"
                                                                        class="lp-btn lp-btn-danger-soft lp-btn-xs btn-open-revision"
                                                                        data-url="{{ route('lesson-plan.approvals.process', $sub->id) }}"
                                                                        data-context="{{ $pkg['teacher'] }} · {{ $pkg['subject'] }} ({{ $pkg['class'] }}) · {{ $pkg['month_label'] }} Week {{ $sub->week_number }}">
                                                                    <i class="fa fa-times"></i> Revision
                                                                </button>
                                                            </div>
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

                    <div id="emptyPendingFilterState" class="lp-notice lp-notice-info" style="display: none;">
                        <div class="lp-notice-text">
                            <i class="fa fa-filter"></i>
                            <span>No pending submissions match the active filters.</span>
                        </div>
                        <button type="button" class="lp-btn lp-btn-soft lp-btn-xs" id="btnResetPendingEmpty">Reset Filters</button>
                    </div>
                @endif
            </div>

            {{-- TAB 2: WAITING TEACHER REVISION --}}
            <div id="tabPanelWaiting" class="lp-tab-panel" style="display: none;">
                @if($waitingRevisions->isEmpty())
                    <div class="lp-notice lp-notice-success">
                        <div class="lp-notice-text"><i class="fa fa-check-circle"></i> <span>No submissions are currently waiting for teacher revision.</span></div>
                    </div>
                @else
                    <div class="lp-card">
                        <div class="lp-card-header" style="cursor: default;">
                            <div class="lp-card-title-row">
                                <i class="fa fa-exclamation-circle" style="color: var(--lp-amber);"></i>
                                <h3 class="lp-card-title">Waiting for Teacher Revision</h3>
                            </div>
                            <span class="lp-badge lp-badge-amber">{{ $waitingRevisions->count() }} item(s)</span>
                        </div>
                        <div class="lp-card-body-table table-responsive">
                            <table class="lp-table">
                                <thead>
                                    <tr>
                                        <th>Teacher</th>
                                        <th>Subject &amp; Class</th>
                                        <th>Month / Week</th>
                                        <th>Title &amp; Revision Comment</th>
                                        <th>File</th>
                                        <th>Updated</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($waitingRevisions as $rev)
                                        @php $lastNote = $rev->approvals->where('status', 'need_revision')->last(); @endphp
                                        <tr>
                                            <td><strong>{{ $rev->employeeSubject->employee->user->name ?? 'Unknown' }}</strong></td>
                                            <td>
                                                {{ $rev->employeeSubject->subject->name ?? '' }}
                                                <div><span class="lp-badge lp-badge-blue">{{ $rev->employeeSubject->schoolClass->name ?? '' }}</span></div>
                                            </td>
                                            <td>
                                                <span class="lp-badge lp-badge-teal">{{ $rev->lessonPlanTargetMonth->month ?? '' }} {{ $rev->lessonPlanTargetMonth->year ?? '' }}</span>
                                                <div style="font-size: 12px; color: #64748b; margin-top: 3px;">Week {{ $rev->week_number }}</div>
                                            </td>
                                            <td>
                                                <strong>{{ $rev->title }}</strong>
                                                @if($lastNote && $lastNote->comments)
                                                    <div class="lp-revision-note">
                                                        <strong>{{ $lastNote->approverEmployee->user->name ?? 'Reviewer' }}:</strong> {{ $lastNote->comments }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td>
                                                @if($rev->is_no_lesson || empty($rev->file_link))
                                                    <span class="lp-badge lp-badge-muted">No Lesson</span>
                                                @else
                                                    <a href="{{ $rev->file_link }}" target="_blank" class="lp-btn lp-btn-info-soft lp-btn-xs">
                                                        <i class="fa fa-external-link"></i> Open File
                                                    </a>
                                                @endif
                                            </td>
                                            <td style="font-size: 12px; color: #64748b;">
                                                {{ $rev->updated_at ? $rev->updated_at->format('d M Y, H:i') : '-' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>

            {{-- TAB 3: REVIEW HISTORY --}}
            <div id="tabPanelHistory" class="lp-tab-panel" style="display: none;">
                @if($recentHistory->isEmpty())
                    <div class="lp-notice lp-notice-info">
                        <div class="lp-notice-text"><i class="fa fa-info-circle"></i> <span>You have not reviewed any lesson plans yet.</span></div>
                    </div>
                @else
                    <div class="lp-card">
                        <div class="lp-card-header" style="cursor: default;">
                            <div class="lp-card-title-row">
                                <i class="fa fa-history" style="color: var(--lp-teal);"></i>
                                <h3 class="lp-card-title">Your Recent Decisions (Latest 50)</h3>
                            </div>
                            <span class="lp-badge lp-badge-muted">Total all time: {{ $summary['processed_total'] }}</span>
                        </div>
                        <div class="lp-card-body-table table-responsive">
                            <table class="lp-table">
                                <thead>
                                    <tr>
                                        <th>Reviewed At</th>
                                        <th>Teacher</th>
                                        <th>Subject &amp; Class</th>
                                        <th>Month / Week</th>
                                        <th>Decision</th>
                                        <th>Comment</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentHistory as $hist)
                                        @php $sub = $hist->lessonPlanSubmission; @endphp
                                        <tr>
                                            <td style="font-size: 12px; color: #64748b;">
                                                {{ $hist->created_at ? $hist->created_at->format('d M Y, H:i') : '-' }}
                                            </td>
                                            <td><strong>{{ $sub->employeeSubject->employee->user->name ?? 'Unknown' }}</strong></td>
                                            <td>
                                                {{ $sub->employeeSubject->subject->name ?? '' }}
                                                <div><span class="lp-badge lp-badge-blue">{{ $sub->employeeSubject->schoolClass->name ?? '' }}</span></div>
                                            </td>
                                            <td>
                                                @if($sub && $sub->lessonPlanTargetMonth)
                                                    <span class="lp-badge lp-badge-teal">{{ $sub->lessonPlanTargetMonth->month }} {{ $sub->lessonPlanTargetMonth->year }}</span>
                                                    <div style="font-size: 12px; color: #64748b; margin-top: 3px;">Week {{ $sub->week_number }}</div>
                                                @endif
                                            </td>
                                            <td>
                                                @if($hist->status === 'approved')
                                                    <span class="lp-badge lp-badge-green"><i class="fa fa-check"></i> Approved</span>
                                                @else
                                                    <span class="lp-badge lp-badge-red"><i class="fa fa-times"></i> Needs Revision</span>
                                                @endif
                                            </td>
                                            <td style="font-size: 12.5px; color: #334155;">
                                                {{ $hist->comments ?: '—' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Floating Bulk Action Bar --}}
            <div id="lpBulkBar" class="lp-bulk-bar">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span class="lp-badge lp-badge-teal" id="lpSelectedCount">0 selected</span>
                    <span style="font-size: 13px; color: #cbd5e1;">Ready to approve in one batch</span>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <button type="button" class="lp-btn lp-btn-soft lp-btn-sm" id="btnClearSelection">Clear Selection</button>
                    <button type="button" class="lp-btn lp-btn-success lp-btn-sm" id="btnSubmitBulkApprove">
                        <i class="fa fa-check-circle"></i> Approve Selected
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Hidden Forms (no nested forms in table) --}}
    <form id="singleProcessForm" method="POST" style="display: none;">
        @csrf
        <input type="hidden" name="status" value="approved">
    </form>

    <form id="bulkApproveForm" action="{{ route('lesson-plan.approvals.bulk-approve') }}" method="POST" style="display: none;">
        @csrf
        <div id="bulkApproveInputs"></div>
    </form>

    {{-- Single Shared Revision Modal --}}
    <div class="modal fade" id="sharedRevisionModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content" style="border-radius: 14px; overflow: hidden;">
                <form id="sharedRevisionForm" method="POST">
                    @csrf
                    <input type="hidden" name="status" value="need_revision">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title"><i class="fa fa-exclamation-triangle text-danger"></i> Request Revision</h4>
                    </div>
                    <div class="modal-body">
                        <div id="revisionModalContext" style="font-size: 13px; font-weight: 600; color: #1e293b; background: #f8fafc; padding: 8px 12px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 12px;"></div>
                        <div style="font-size: 12px; font-weight: 700; color: #64748b; margin-bottom: 6px;">Quick Comment Templates:</div>
                        <div class="lp-chip-group">
                            <span class="lp-chip" data-text="Please type the complete Learning Objectives description, not only the code.">Missing LO description</span>
                            <span class="lp-chip" data-text="Link cannot be opened. Please check sharing permissions for reviewers.">Link permission denied</span>
                            <span class="lp-chip" data-text="Content appears duplicated with another week. Please check and upload the correct lesson plan.">Duplicate week content</span>
                            <span class="lp-chip" data-text="Learning Objectives in Part A and Part B do not match. Please check and revise.">LO Part A &amp; B mismatch</span>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>Comments / Reason <span class="text-danger">*</span></label>
                            <textarea name="comments" id="sharedRevisionComments" class="form-control" required rows="4" placeholder="Explain clearly what needs to be revised..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger"><i class="fa fa-paper-plane"></i> Send Revision Request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('content-script')
    <script>
        $(document).ready(function() {
            var storageKey = 'lp_approvals_filters_v1';
            var activeTab = 'pending';
            var pendingMode = 'all';
            var allCollapsed = false;

            function saveFilterState() {
                try {
                    sessionStorage.setItem(storageKey, JSON.stringify({
                        mode: pendingMode,
                        teacher: $('#filterTeacher').val() || '',
                        subject: $('#filterSubject').val() || '',
                        cls: $('#filterClass').val() || '',
                        month: $('#filterMonth').val() || '',
                        search: $('#filterSearch').val() || ''
                    }));
                } catch (e) {}
            }

            function restoreFilterState() {
                try {
                    var raw = sessionStorage.getItem(storageKey);
                    if (!raw) return;
                    var st = JSON.parse(raw);
                    if (st.mode) setPendingMode(st.mode, false);
                    if (st.teacher) $('#filterTeacher').val(st.teacher);
                    if (st.subject) $('#filterSubject').val(st.subject);
                    if (st.cls) $('#filterClass').val(st.cls);
                    if (st.month) $('#filterMonth').val(st.month);
                    if (st.search) $('#filterSearch').val(st.search);
                } catch (e) {}
            }

            function switchTab(tab) {
                activeTab = tab;
                $('#approvalTabs .lp-pill-btn').removeClass('active');
                $('#approvalTabs .lp-pill-btn[data-tab="' + tab + '"]').addClass('active');
                $('#tabPanelPending').toggle(tab === 'pending');
                $('#tabPanelWaiting').toggle(tab === 'waiting');
                $('#tabPanelHistory').toggle(tab === 'history');
                $('#btnTogglePackages').toggle(tab === 'pending');
                updateBulkBar();
            }

            function setPendingMode(mode, persist) {
                pendingMode = mode;
                $('#pendingModePills .lp-pill-btn').removeClass('active');
                $('#pendingModePills .lp-pill-btn[data-mode="' + mode + '"]').addClass('active');
                applyPendingFilters();
                if (persist !== false) saveFilterState();
            }

            function applyPendingFilters() {
                var teacher = $('#filterTeacher').val() || '';
                var subject = $('#filterSubject').val() || '';
                var cls = $('#filterClass').val() || '';
                var month = $('#filterMonth').val() || '';
                var q = ($('#filterSearch').val() || '').toLowerCase().trim();
                var visiblePackages = 0;

                $('.lp-pkg-card').each(function() {
                    var $pkg = $(this);
                    var matchPkg = (!teacher || $pkg.data('teacher') === teacher)
                        && (!subject || $pkg.data('subject') === subject)
                        && (!cls || $pkg.data('class') === cls)
                        && (!month || $pkg.data('month') === month);

                    var visibleRows = 0;
                    $pkg.find('.lp-approval-row').each(function() {
                        var $row = $(this);
                        var isResub = String($row.data('resubmitted')) === '1';
                        var searchBlob = ($row.data('search') || '').toString();
                        var ok = matchPkg
                            && (pendingMode !== 'resubmitted' || isResub)
                            && (!q || searchBlob.indexOf(q) !== -1);

                        $row.toggle(ok);
                        if (!ok) {
                            $row.find('.lp-row-check').prop('checked', false);
                        }
                        if (ok) visibleRows++;
                    });

                    $pkg.toggle(visibleRows > 0);
                    if (visibleRows > 0) visiblePackages++;
                    syncPackageCheckbox($pkg);
                });

                $('#emptyPendingFilterState').toggle(visiblePackages === 0);
                updateBulkBar();
                saveFilterState();
            }

            function syncPackageCheckbox($pkg) {
                var $visibleChecks = $pkg.find('.lp-approval-row:visible .lp-row-check');
                var total = $visibleChecks.length;
                var checked = $visibleChecks.filter(':checked').length;
                $pkg.find('.lp-pkg-check').prop('checked', total > 0 && checked === total);
            }

            function updateBulkBar() {
                if (activeTab !== 'pending') {
                    $('#lpBulkBar').removeClass('visible');
                    return;
                }
                var count = $('.lp-row-check:checked').length;
                $('#lpSelectedCount').text(count + ' selected');
                $('#lpBulkBar').toggleClass('visible', count > 0);
            }

            function submitBulkIds(ids) {
                if (!ids.length) return;
                var $container = $('#bulkApproveInputs').empty();
                ids.forEach(function(id) {
                    $container.append($('<input>', { type: 'hidden', name: 'submission_ids[]', value: id }));
                });
                $('#bulkApproveForm').trigger('submit');
            }

            // Tab & KPI handlers
            $('#approvalTabs .lp-pill-btn').on('click', function() {
                switchTab($(this).data('tab'));
            });

            $('.lp-kpi').on('click', function() {
                $('.lp-kpi').removeClass('active-filter');
                $(this).addClass('active-filter');
                var action = $(this).data('kpi-action');
                if (action === 'pending_all') {
                    switchTab('pending');
                    setPendingMode('all');
                } else if (action === 'resubmitted_only') {
                    switchTab('pending');
                    setPendingMode('resubmitted');
                } else if (action === 'waiting_tab') {
                    switchTab('waiting');
                } else if (action === 'history_tab') {
                    switchTab('history');
                }
            });

            $('#pendingModePills .lp-pill-btn').on('click', function() {
                setPendingMode($(this).data('mode'));
            });

            $('#filterTeacher, #filterSubject, #filterClass, #filterMonth').on('change', applyPendingFilters);
            $('#filterSearch').on('input', applyPendingFilters);

            $('#btnResetApprovalFilters, #btnResetPendingEmpty').on('click', function() {
                $('#filterTeacher, #filterSubject, #filterClass, #filterMonth, #filterSearch').val('');
                setPendingMode('all');
            });

            // Collapse / Expand all packages
            $('#btnTogglePackages').on('click', function() {
                allCollapsed = !allCollapsed;
                $('.lp-pkg-card:visible .panel-collapse').collapse(allCollapsed ? 'hide' : 'show');
                $(this).find('span').text(allCollapsed ? 'Expand All' : 'Collapse All');
                $(this).find('i').toggleClass('fa-expand', allCollapsed).toggleClass('fa-compress', !allCollapsed);
            });

            $('.panel-collapse').on('show.bs.collapse', function() {
                $(this).closest('.lp-pkg-card').find('.toggle-icon')
                    .removeClass('fa-chevron-right').addClass('fa-chevron-down');
            }).on('hide.bs.collapse', function() {
                $(this).closest('.lp-pkg-card').find('.toggle-icon')
                    .removeClass('fa-chevron-down').addClass('fa-chevron-right');
            });

            // Checkboxes
            $(document).on('change', '.lp-pkg-check', function() {
                var $pkg = $(this).closest('.lp-pkg-card');
                var checked = $(this).is(':checked');
                $pkg.find('.lp-approval-row:visible .lp-row-check').prop('checked', checked);
                updateBulkBar();
            });

            $(document).on('change', '.lp-row-check', function() {
                syncPackageCheckbox($(this).closest('.lp-pkg-card'));
                updateBulkBar();
            });

            $('#btnClearSelection').on('click', function() {
                $('.lp-row-check, .lp-pkg-check').prop('checked', false);
                updateBulkBar();
            });

            $('#btnSubmitBulkApprove').on('click', function() {
                var ids = $('.lp-row-check:checked').map(function() { return $(this).val(); }).get();
                submitBulkIds(ids);
            });

            $(document).on('click', '.btn-approve-package', function() {
                var ids = $(this).data('ids') || [];
                var label = $(this).data('label') || '';
                if (confirm('Approve all ' + ids.length + ' lesson plan(s) for ' + label + '?')) {
                    submitBulkIds(ids);
                }
            });

            $(document).on('click', '.btn-single-approve', function() {
                var url = $(this).data('url');
                $('#singleProcessForm').attr('action', url).trigger('submit');
            });

            // Shared Revision Modal
            $(document).on('click', '.btn-open-revision', function() {
                $('#sharedRevisionForm').attr('action', $(this).data('url'));
                $('#revisionModalContext').text($(this).data('context') || '');
                $('#sharedRevisionComments').val('');
                $('#sharedRevisionModal').modal('show');
            });

            $(document).on('click', '.lp-chip', function() {
                var text = $(this).data('text');
                var $ta = $('#sharedRevisionComments');
                var current = $ta.val().trim();
                $ta.val(current ? (current + '\n' + text) : text).focus();
            });

            restoreFilterState();
            applyPendingFilters();
        });
    </script>
@endsection
