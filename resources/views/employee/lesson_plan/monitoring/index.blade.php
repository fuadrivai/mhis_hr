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
                    <div class="lp-topbar-icon"><i class="fa fa-eye"></i></div>
                    <div>
                        <h1>Lesson Plan Monitoring</h1>
                        <p>Track submission progress, review status, and first-submit deadline compliance across your categories</p>
                    </div>
                </div>
                @php
                    $monitorCatNames = $monitorRoles
                        ->filter(function($r) { return (bool) $r->subjectCategory; })
                        ->map(function($r) { return $r->subjectCategory->name; })
                        ->values();
                @endphp
                <div class="lp-pill-group">
                    @foreach($monitorCatNames->take(5) as $catName)
                        <span class="lp-badge lp-badge-teal">
                            <i class="fa fa-tag"></i> {{ $catName }}
                        </span>
                    @endforeach
                    @if($monitorCatNames->count() > 5)
                        <span class="lp-badge lp-badge-muted"
                              title="{{ $monitorCatNames->slice(5)->implode(', ') }}">
                            +{{ $monitorCatNames->count() - 5 }} more
                        </span>
                    @endif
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
                <div class="lp-kpi active-filter" data-status-filter="all">
                    <div class="lp-kpi-icon lp-tone-blue"><i class="fa fa-bullseye"></i></div>
                    <div>
                        <div class="lp-kpi-val">{{ $summary['total_targets'] }}</div>
                        <div class="lp-kpi-label">Monitored Targets</div>
                    </div>
                </div>
                <div class="lp-kpi" data-status-filter="overdue">
                    <div class="lp-kpi-icon lp-tone-red"><i class="fa fa-clock-o"></i></div>
                    <div>
                        <div class="lp-kpi-val">{{ $summary['overdue_targets'] }}</div>
                        <div class="lp-kpi-label">Overdue Targets</div>
                    </div>
                </div>
                <div class="lp-kpi" data-status-filter="completed">
                    <div class="lp-kpi-icon lp-tone-green"><i class="fa fa-check-circle"></i></div>
                    <div>
                        <div class="lp-kpi-val">{{ $summary['approval_rate'] }}% <small>({{ $summary['total_approved'] }}/{{ $summary['total_expected'] }})</small></div>
                        <div class="lp-kpi-label">Overall Approval Rate</div>
                    </div>
                </div>
                <div class="lp-kpi" data-status-filter="active">
                    <div class="lp-kpi-icon lp-tone-amber"><i class="fa fa-calendar-check-o"></i></div>
                    <div>
                        <div class="lp-kpi-val">{{ $summary['on_time_rate'] }}% <small>({{ $summary['on_time_weeks'] }}/{{ $summary['submitted_weeks'] }})</small></div>
                        <div class="lp-kpi-label">On-Time First Submissions</div>
                    </div>
                </div>
            </div>

            {{-- Filter Toolbar --}}
            <div class="lp-filter-bar">
                <div class="lp-pill-group" id="targetStatusPills">
                    <button type="button" class="lp-pill-btn active" data-filter="all">All Targets</button>
                    <button type="button" class="lp-pill-btn" data-filter="active">Active / Upcoming</button>
                    <button type="button" class="lp-pill-btn" data-filter="overdue">Overdue</button>
                    <button type="button" class="lp-pill-btn" data-filter="completed">Completed</button>
                </div>

                <div class="lp-controls-group">
                    @if($categoryOptions->count() > 1)
                        <select id="filterCategory" class="lp-control">
                            <option value="">All Monitored Categories</option>
                            @foreach($categoryOptions as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    @endif
                    <div class="lp-search-wrap">
                        <i class="fa fa-search"></i>
                        <input type="text" id="filterSearch" class="lp-control" placeholder="Search target or month...">
                    </div>
                </div>
            </div>

            @if(empty($targetCards))
                <div class="lp-notice lp-notice-info">
                    <div class="lp-notice-text">
                        <i class="fa fa-info-circle"></i>
                        <span>No lesson plan targets match your monitored categories yet.</span>
                    </div>
                </div>
            @else
                <div id="monitoringTargetsContainer">
                    @foreach($targetCards as $card)
                        @php
                            $target = $card['target'];
                            $m = $card['metrics'];
                            $days = $card['days_remaining'];
                            $monthsText = $target->months->map(fn ($mo) => $mo->month . ' ' . $mo->year)->implode(' ');
                            $catNames = $target->subjectCategories->isEmpty()
                                ? $categoryOptions->all()
                                : $target->subjectCategories->pluck('name')->all();
                        @endphp
                        <div class="lp-card lp-monitor-target-card"
                             data-status="{{ $card['status'] }}"
                             data-categories="{{ implode('|', $catNames) }}"
                             data-is-all-cats="{{ $target->subjectCategories->isEmpty() ? '1' : '0' }}"
                             data-search="{{ strtolower(($target->description ?? '') . ' ' . $monthsText . ' ' . implode(' ', $catNames)) }}">
                            <div class="lp-card-header" style="cursor: default;">
                                <div class="lp-card-title-block" style="flex: 1; min-width: 260px;">
                                    <div class="lp-card-title-row">
                                        <h3 class="lp-card-title">{{ $target->description ?: 'Lesson Plan Target' }}</h3>
                                        @if($card['is_completed'])
                                            <span class="lp-badge lp-badge-green"><i class="fa fa-check"></i> Completed</span>
                                        @elseif($days < 0)
                                            <span class="lp-badge lp-badge-red"><i class="fa fa-clock-o"></i> Overdue · {{ abs($days) }}d</span>
                                        @elseif($days === 0)
                                            <span class="lp-badge lp-badge-red"><i class="fa fa-clock-o"></i> Due Today</span>
                                        @elseif($days <= 7)
                                            <span class="lp-badge lp-badge-amber"><i class="fa fa-clock-o"></i> Due in {{ $days }}d</span>
                                        @else
                                            <span class="lp-badge lp-badge-muted">Due {{ $card['deadline']->format('d M Y') }}</span>
                                        @endif
                                    </div>
                                    <div class="lp-card-meta-row" style="padding-left: 0;">
                                        @foreach($target->months as $month)
                                            <span class="lp-badge lp-badge-teal">{{ $month->month }} {{ $month->year }} · {{ $month->has_5_weeks ? '5w' : '4w' }}</span>
                                        @endforeach
                                        @if($target->subjectCategories->isEmpty())
                                            <span class="lp-badge lp-badge-blue"><i class="fa fa-globe"></i> All Categories</span>
                                        @else
                                            @foreach($target->subjectCategories as $sc)
                                                <span class="lp-badge lp-badge-blue">{{ $sc->name }}</span>
                                            @endforeach
                                        @endif
                                        <span style="font-size: 12px; color: #64748b;">
                                            <i class="fa fa-calendar-o"></i> Deadline: <strong>{{ $card['deadline']->format('d M Y') }}</strong>
                                        </span>
                                    </div>
                                </div>

                                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 16px;">
                                    <div style="min-width: 220px; flex: 1;">
                                        <div class="lp-seg-bar" title="Approved: {{ $m['approved'] }}, Revision: {{ $m['revision'] }}, In Review: {{ $m['submitted'] }}, Not Submitted: {{ $m['unfilled'] }}">
                                            @if($m['pct_approved'] > 0)
                                                <div class="lp-seg-approved" style="width: {{ $m['pct_approved'] }}%;"></div>
                                            @endif
                                            @if($m['pct_revision'] > 0)
                                                <div class="lp-seg-revision" style="width: {{ $m['pct_revision'] }}%;"></div>
                                            @endif
                                            @if($m['pct_submitted'] > 0)
                                                <div class="lp-seg-submitted" style="width: {{ $m['pct_submitted'] }}%;"></div>
                                            @endif
                                        </div>
                                        <div class="lp-seg-legend">
                                            <span>
                                                <strong style="color:#059669;">{{ $m['approved'] }}</strong> Appr
                                                · <strong style="color:#2563eb;">{{ $m['submitted'] }}</strong> Review
                                                @if($m['revision'] > 0)
                                                    · <strong style="color:#dc2626;">{{ $m['revision'] }}</strong> Rev
                                                @endif
                                                · <strong>{{ $m['unfilled'] }}</strong> Empty
                                            </span>
                                            <span>{{ $m['pct_approved'] }}%</span>
                                        </div>
                                    </div>

                                    <div class="lp-pill-group" style="gap: 5px;">
                                        <span class="lp-badge lp-badge-green" title="First submitted on or before deadline">
                                            <i class="fa fa-check"></i> {{ $m['on_time'] }} On Time
                                        </span>
                                        @if($m['late'] > 0)
                                            <span class="lp-badge lp-badge-red" title="First submitted after deadline">
                                                <i class="fa fa-clock-o"></i> {{ $m['late'] }} Late
                                            </span>
                                        @endif
                                    </div>

                                    <a href="{{ route('employee.lesson-plan.monitoring.show', $target->id) }}" class="lp-btn lp-btn-teal lp-btn-sm">
                                        <i class="fa fa-folder-open"></i> Open Monitoring
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div id="emptyTargetsState" class="lp-notice lp-notice-info" style="display: none;">
                    <div class="lp-notice-text">
                        <i class="fa fa-filter"></i>
                        <span>No targets match the active filters.</span>
                    </div>
                    <button type="button" class="lp-btn lp-btn-soft lp-btn-xs" id="btnResetTargetFilters">Reset Filters</button>
                </div>
            @endif
        </div>
    </div>
@endsection

@section('content-script')
    <script>
        $(document).ready(function() {
            var activeStatus = 'all';

            function applyFilters() {
                var cat = $('#filterCategory').val() || '';
                var q = ($('#filterSearch').val() || '').toLowerCase().trim();
                var visible = 0;

                $('.lp-monitor-target-card').each(function() {
                    var $card = $(this);
                    var status = $card.data('status');
                    var cats = String($card.data('categories') || '').split('|');
                    var isAllCats = String($card.data('is-all-cats')) === '1';
                    var blob = String($card.data('search') || '');

                    var matchStatus = activeStatus === 'all' || status === activeStatus;
                    var matchCat = !cat || isAllCats || cats.indexOf(cat) !== -1;
                    var matchSearch = !q || blob.indexOf(q) !== -1;

                    var show = matchStatus && matchCat && matchSearch;
                    $card.toggle(show);
                    if (show) visible++;
                });

                $('#emptyTargetsState').toggle(visible === 0);
            }

            function setStatusFilter(status) {
                activeStatus = status;
                $('#targetStatusPills .lp-pill-btn').removeClass('active');
                $('#targetStatusPills .lp-pill-btn[data-filter="' + status + '"]').addClass('active');
                $('.lp-kpi').removeClass('active-filter');
                $('.lp-kpi[data-status-filter="' + status + '"]').addClass('active-filter');
                applyFilters();
            }

            $('#targetStatusPills .lp-pill-btn').on('click', function() {
                setStatusFilter($(this).data('filter'));
            });

            $('.lp-kpi').on('click', function() {
                var target = $(this).data('status-filter');
                setStatusFilter(activeStatus === target ? 'all' : target);
            });

            $('#filterCategory').on('change', applyFilters);
            $('#filterSearch').on('input', applyFilters);

            $('#btnResetTargetFilters').on('click', function() {
                $('#filterCategory').val('');
                $('#filterSearch').val('');
                setStatusFilter('all');
            });
        });
    </script>
@endsection
