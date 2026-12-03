@extends('layouts.main-layout')

@section('content-class')
    @include('safe._admin-styles')
@endsection

@section('content-child')
    <div class="col-md-12">
        <div class="safe-wrap">
            <div class="safe-topbar">
                <div class="safe-topbar-title">
                    <div class="safe-topbar-icon"><i class="fa fa-shield"></i></div>
                    <div>
                        <h1>MHIS S.A.F.E. Dashboard</h1>
                        <p>Safeguarding Overview &amp; SLA Monitoring (SOP-MHIS/SEC-X-001)</p>
                    </div>
                </div>
                <div class="safe-nav-pills">
                    <a href="{{ route('safe.dashboard') }}" class="safe-pill-nav active"><i class="fa fa-th-large"></i> Dashboard</a>
                    <a href="{{ route('safe.cases.index') }}" class="safe-pill-nav"><i class="fa fa-inbox"></i> Case Inbox</a>
                    @if (auth()->user()->canAccessSafeSettings())
                        <a href="{{ route('safe.settings.index') }}" class="safe-pill-nav"><i class="fa fa-cog"></i> PIC &amp; QR Settings</a>
                    @endif
                    <a href="{{ route('safe.public.report') }}" target="_blank" rel="noopener" class="safe-pill-nav"><i class="fa fa-external-link"></i> Public Form</a>
                </div>
            </div>

            <div class="safe-kpi-grid">
                <div class="safe-kpi">
                    <div class="safe-kpi-top">
                        <span class="safe-kpi-icon tone-teal"><i class="fa fa-shield"></i></span>
                    </div>
                    <div class="safe-kpi-val">{{ $stats['total'] }}</div>
                    <div class="safe-kpi-label">Total Cases</div>
                </div>
                <div class="safe-kpi">
                    <div class="safe-kpi-top">
                        <span class="safe-kpi-icon tone-amber"><i class="fa fa-clock-o"></i></span>
                    </div>
                    <div class="safe-kpi-val">{{ $stats['pending_ack'] }}</div>
                    <div class="safe-kpi-label">Pending Response</div>
                </div>
                <div class="safe-kpi">
                    <div class="safe-kpi-top">
                        <span class="safe-kpi-icon tone-red"><i class="fa fa-exclamation-triangle"></i></span>
                    </div>
                    <div class="safe-kpi-val">{{ $stats['sla_breached'] }}</div>
                    <div class="safe-kpi-label">24h SLA Breached</div>
                </div>
                <div class="safe-kpi">
                    <div class="safe-kpi-top">
                        <span class="safe-kpi-icon tone-blue"><i class="fa fa-search"></i></span>
                    </div>
                    <div class="safe-kpi-val">{{ $stats['active'] }}</div>
                    <div class="safe-kpi-label">Investigation &amp; Decision</div>
                </div>
                <div class="safe-kpi">
                    <div class="safe-kpi-top">
                        <span class="safe-kpi-icon tone-maroon"><i class="fa fa-heart"></i></span>
                    </div>
                    <div class="safe-kpi-val">{{ $stats['recovery_monitoring'] }}</div>
                    <div class="safe-kpi-label">Recovery &amp; Monitoring</div>
                </div>
                <div class="safe-kpi">
                    <div class="safe-kpi-top">
                        <span class="safe-kpi-icon tone-green"><i class="fa fa-check-circle"></i></span>
                    </div>
                    <div class="safe-kpi-val">{{ $stats['closed'] }}</div>
                    <div class="safe-kpi-label">Closed Cases</div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="safe-card">
                        <div class="safe-card-header">
                            <h2><i class="fa fa-building-o"></i> Cases by Branch</h2>
                        </div>
                        <div class="safe-card-body">
                            @forelse ($byBranch as $row)
                                <div class="safe-stat-row">
                                    <span>{{ $row->branch?->name ?? '-' }}</span>
                                    <span class="safe-badge safe-badge-teal">{{ $row->total }}</span>
                                </div>
                            @empty
                                <div class="safe-empty">
                                    <div class="safe-empty-icon"><i class="fa fa-building-o"></i></div>
                                    <div>No reports submitted yet</div>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="safe-card">
                        <div class="safe-card-header">
                            <h2><i class="fa fa-tags"></i> Violation Forms</h2>
                        </div>
                        <div class="safe-card-body">
                            @forelse ($byViolation as $row)
                                <div class="safe-stat-row">
                                    <span>{{ \App\Models\SafeReport::VIOLATION_FORMS[$row->violation_form] ?? $row->violation_form }}</span>
                                    <span class="safe-badge safe-badge-info">{{ $row->total }}</span>
                                </div>
                            @empty
                                <div class="safe-empty">
                                    <div class="safe-empty-icon"><i class="fa fa-tags"></i></div>
                                    <div>No classified cases yet</div>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="safe-card">
                        <div class="safe-card-header">
                            <h2><i class="fa fa-map-marker"></i> Incident Locations</h2>
                        </div>
                        <div class="safe-card-body">
                            @forelse ($byLocation as $row)
                                <div class="safe-stat-row">
                                    <span>{{ \App\Models\SafeReport::LOCATION_TYPES[$row->location_type] ?? $row->location_type }}</span>
                                    <span class="safe-badge safe-badge-warn">{{ $row->total }}</span>
                                </div>
                            @empty
                                <div class="safe-empty">
                                    <div class="safe-empty-icon"><i class="fa fa-map-marker"></i></div>
                                    <div>No location data yet</div>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <div class="safe-card">
                <div class="safe-card-header">
                    <h2><i class="fa fa-clock-o"></i> Recent Reports</h2>
                    <a href="{{ route('safe.cases.index') }}" class="safe-btn safe-btn-soft safe-btn-sm">View All &rarr;</a>
                </div>
                <div class="safe-card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="safe-table">
                            <thead>
                                <tr>
                                    <th>Ticket Code</th>
                                    <th>Branch &amp; Division</th>
                                    <th>Phase</th>
                                    <th>Status</th>
                                    <th>Submitted</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentCases as $case)
                                    <tr>
                                        <td>
                                            <strong>{{ $case->ticket_code }}</strong>
                                            @if ($case->has_urgent_injury) <span class="safe-badge safe-badge-danger">URGENT</span> @endif
                                            @if ($case->isSlaDayOneBreached()) <span class="safe-badge safe-badge-warn">SLA &gt;24h</span> @endif
                                        </td>
                                        <td>
                                            <strong>{{ $case->branch?->name }}</strong>
                                            <div class="text-muted small">{{ $case->divisionLabels() }}</div>
                                        </td>
                                        <td><span class="safe-badge safe-badge-info">Phase {{ $case->current_stage }}</span></td>
                                        <td>{{ $case->statusLabel() }}</td>
                                        <td class="text-muted">{{ $case->created_at?->format('d M Y H:i') }}</td>
                                        <td class="text-right">
                                            <a href="{{ route('safe.cases.show', $case) }}" class="safe-btn safe-btn-primary safe-btn-sm">Manage</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6">
                                            <div class="safe-empty">
                                                <div class="safe-empty-icon"><i class="fa fa-shield"></i></div>
                                                <div><strong>No reports in your scope yet</strong></div>
                                                <div class="small">Reports submitted via branch QR codes or the public form will appear here.</div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
