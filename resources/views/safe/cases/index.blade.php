@extends('layouts.main-layout')

@section('content-class')
    @include('safe._admin-styles')
@endsection

@section('content-child')
    <div class="col-md-12">
        <div class="safe-wrap">
            <div class="safe-topbar">
                <div class="safe-topbar-title">
                    <div class="safe-topbar-icon"><i class="fa fa-inbox"></i></div>
                    <div>
                        <h1>MHIS S.A.F.E. Case Inbox</h1>
                        <p>Incoming reports &amp; 6-phase SOP case handling workspace</p>
                    </div>
                </div>
                <div class="safe-nav-pills">
                    <a href="{{ route('safe.dashboard') }}" class="safe-pill-nav"><i class="fa fa-th-large"></i> Dashboard</a>
                    <a href="{{ route('safe.cases.index') }}" class="safe-pill-nav active"><i class="fa fa-inbox"></i> Case Inbox</a>
                    @if (auth()->user()->canAccessSafeSettings())
                        <a href="{{ route('safe.settings.index') }}" class="safe-pill-nav"><i class="fa fa-cog"></i> PIC &amp; QR Settings</a>
                    @endif
                </div>
            </div>

            <div class="safe-card">
                <div class="safe-card-header">
                    <h2><i class="fa fa-filter"></i> Filter &amp; Search Cases</h2>
                    <span class="safe-badge safe-badge-muted">{{ $reports->total() }} Cases Found</span>
                </div>
                <div class="safe-card-body">
                    <form method="GET" action="{{ route('safe.cases.index') }}" class="safe-form-box" style="margin-bottom: 20px;">
                        <div class="row">
                            <div class="col-md-3 col-sm-6 form-group">
                                <label>Search Ticket / Initial / Reported</label>
                                <input type="text" name="q" class="form-control" value="{{ request('q') }}" placeholder="e.g., SAFE-BIN-...">
                            </div>
                            <div class="col-md-2 col-sm-6 form-group">
                                <label>Branch</label>
                                <select name="branch_id" class="form-control">
                                    <option value="">All Branches</option>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2 col-sm-6 form-group">
                                <label>Division</label>
                                <select name="organization_id" class="form-control">
                                    <option value="">All Divisions</option>
                                    @foreach ($organizations as $org)
                                        <option value="{{ $org->id }}" @selected(request('organization_id') == $org->id)>{{ $org->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2 col-sm-6 form-group">
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <option value="">All Statuses</option>
                                    @foreach ($statuses as $key => $label)
                                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 col-sm-12 form-group">
                                <label>Severity &amp; Actions</label>
                                <div style="display:flex; gap:8px;">
                                    <select name="severity_level" class="form-control">
                                        <option value="">All Severities</option>
                                        @foreach ($severities as $key => $label)
                                            <option value="{{ $key }}" @selected(request('severity_level') === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="safe-btn safe-btn-primary"><i class="fa fa-search"></i></button>
                                    <a href="{{ route('safe.cases.index') }}" class="safe-btn safe-btn-soft" title="Reset Filter"><i class="fa fa-refresh"></i></a>
                                </div>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="safe-table">
                            <thead>
                                <tr>
                                    <th>Ticket Code</th>
                                    <th>Branch &amp; Division</th>
                                    <th>Reporter</th>
                                    <th>Impacted &amp; Reported</th>
                                    <th>Severity</th>
                                    <th>Phase / Status</th>
                                    <th>Received</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($reports as $report)
                                    <tr>
                                        <td>
                                            <strong>{{ $report->ticket_code }}</strong>
                                            <div style="margin-top:4px; display:flex; flex-wrap:wrap; gap:4px;">
                                                @if ($report->has_urgent_injury)
                                                    <span class="safe-badge safe-badge-danger">URGENT</span>
                                                @endif
                                                @if ($report->has_conflict_of_interest)
                                                    <span class="safe-badge safe-badge-warn">Escalated</span>
                                                @endif
                                                @if ($report->isSlaDayOneBreached())
                                                    <span class="safe-badge safe-badge-danger">SLA &gt; 24h</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <strong>{{ $report->branch?->name }}</strong>
                                            <div class="text-muted small">{{ $report->divisionLabels() }}</div>
                                        </td>
                                        <td>
                                            @if ($report->is_anonymous)
                                                <span class="safe-badge safe-badge-muted"><i class="fa fa-user-secret"></i> Anonymous</span>
                                            @else
                                                <strong>{{ $report->reporter_name }}</strong>
                                            @endif
                                            <div class="text-muted small" style="margin-top:3px;">{{ \App\Models\SafeReport::REPORTER_STATUSES[$report->reporter_status] ?? $report->reporter_status }}</div>
                                        </td>
                                        <td>
                                            <div><strong>Impacted:</strong> {{ $report->impacted_initial }}</div>
                                            <div class="text-muted small"><strong>Reported:</strong> {{ $report->reported_name }}</div>
                                        </td>
                                        <td>
                                            @if ($report->severity_level === 'severe')
                                                <span class="safe-badge safe-badge-danger">{{ \App\Models\SafeReport::SEVERITY_LEVELS[$report->severity_level] }}</span>
                                            @elseif ($report->severity_level === 'moderate')
                                                <span class="safe-badge safe-badge-warn">{{ \App\Models\SafeReport::SEVERITY_LEVELS[$report->severity_level] }}</span>
                                            @elseif ($report->severity_level === 'minor')
                                                <span class="safe-badge safe-badge-teal">{{ \App\Models\SafeReport::SEVERITY_LEVELS[$report->severity_level] }}</span>
                                            @else
                                                <span class="safe-badge safe-badge-muted">Unclassified</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="safe-badge safe-badge-info">Phase {{ $report->current_stage }}</span>
                                            <div class="text-muted small" style="margin-top:3px;">{{ $report->statusLabel() }}</div>
                                        </td>
                                        <td class="text-muted">{{ $report->created_at?->format('d M Y H:i') }}</td>
                                        <td class="text-right">
                                            <a href="{{ route('safe.cases.show', $report) }}" class="safe-btn safe-btn-primary safe-btn-sm">
                                                <i class="fa fa-folder-open"></i> Manage
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8">
                                            <div class="safe-empty">
                                                <div class="safe-empty-icon"><i class="fa fa-inbox"></i></div>
                                                <div><strong>No cases match your filter or access scope</strong></div>
                                                <div class="small">Try adjusting the filters above or wait for reports submitted via branch QR channels.</div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div style="margin-top: 14px;">
                        {{ $reports->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
