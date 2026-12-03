@extends('layouts.main-layout')

@section('content-class')
    @include('safe._admin-styles')
    <style>
        .safe-stepper {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 20px;
        }
        @media (max-width: 991px) {
            .safe-stepper { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (max-width: 575px) {
            .safe-stepper { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .safe-step {
            padding: 10px 12px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            font-size: 12px;
            color: #64748b;
        }
        .safe-step.done {
            background: #e6f6f3;
            border-color: #99d5cb;
            color: #0f766e;
            font-weight: 700;
        }
        .safe-step.current {
            background: #0f766e;
            border-color: #0f766e;
            color: #ffffff;
            font-weight: 700;
            box-shadow: 0 6px 16px rgba(15, 118, 110, 0.22);
        }
        .safe-kv {
            width: 100%;
            border-collapse: collapse;
        }
        .safe-kv tr {
            border-bottom: 1px solid #f1f5f9;
        }
        .safe-kv th {
            width: 34%;
            padding: 10px 12px 10px 0;
            font-size: 12.5px;
            color: #64748b;
            font-weight: 600;
            vertical-align: top;
        }
        .safe-kv td {
            padding: 10px 0;
            font-size: 13.5px;
            color: #1e293b;
        }
    </style>
@endsection

@section('content-child')
    <div class="col-md-12">
        <div class="safe-wrap">
            <div class="safe-topbar">
                <div class="safe-topbar-title">
                    <div class="safe-topbar-icon"><i class="fa fa-folder-open"></i></div>
                    <div>
                        <h1>
                            Case {{ $report->ticket_code }}
                            @if ($report->has_urgent_injury) <span class="safe-badge safe-badge-danger">URGENT</span> @endif
                            @if ($report->has_conflict_of_interest) <span class="safe-badge safe-badge-warn">Internal Escalation</span> @endif
                        </h1>
                        <p>{{ $report->branch?->name }} &bull; {{ $report->divisionLabels() }} &bull; {{ $report->statusLabel() }}</p>
                    </div>
                </div>
                <div class="safe-nav-pills">
                    <a href="{{ route('safe.cases.print', $report) }}" target="_blank" class="safe-pill-nav"><i class="fa fa-print"></i> Print Attachment 1</a>
                    <a href="{{ route('safe.cases.index') }}" class="safe-pill-nav"><i class="fa fa-arrow-left"></i> Back to Inbox</a>
                </div>
            </div>

            @if (session('success'))
                <div class="safe-alert safe-alert-success"><i class="fa fa-check-circle"></i> {{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="safe-alert safe-alert-danger">
                    <ul class="mb-0" style="padding-left:18px; margin:0;">
                        @foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach
                    </ul>
                </div>
            @endif

            {{-- Visual 6-Phase SOP Stepper --}}
            <div class="safe-stepper">
                @foreach (\App\Models\SafeReport::STAGES as $stageNum => $stageLabel)
                    @php
                        $cls = $stageNum < $report->current_stage ? 'done' : ($stageNum === $report->current_stage ? 'current' : '');
                    @endphp
                    <div class="safe-step {{ $cls }}">
                        <div>Phase {{ $stageNum }}</div>
                        <div style="font-size:11px; opacity:0.9; margin-top:2px;">{{ \Illuminate\Support\Str::after($stageLabel, ': ') }}</div>
                    </div>
                @endforeach
            </div>

            <div class="row">
                {{-- Left Column: Detail + OIR/BAP --}}
                <div class="col-md-7">
                    <div class="safe-card">
                        <div class="safe-card-header">
                            <h2><i class="fa fa-file-text-o"></i> Report Details (Attachment 1)</h2>
                            <span class="safe-badge safe-badge-info">{{ $report->stageLabel() }}</span>
                        </div>
                        <div class="safe-card-body">
                            <table class="safe-kv">
                                <tr>
                                    <th>Reporter</th>
                                    <td>
                                        @if ($report->is_anonymous)
                                            <span class="safe-badge safe-badge-muted"><i class="fa fa-user-secret"></i> ANONYMOUS (Identity Protected)</span>
                                        @else
                                            <strong>{{ $report->reporter_name }}</strong> ({{ $report->reporter_contact }})
                                        @endif
                                        <span class="text-muted small"> &bull; {{ \App\Models\SafeReport::REPORTER_STATUSES[$report->reporter_status] ?? $report->reporter_status }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Incident Time &amp; Location</th>
                                    <td>
                                        {{ $report->incident_at?->format('d M Y H:i') }} &bull;
                                        <strong>{{ \App\Models\SafeReport::LOCATION_TYPES[$report->location_type] ?? $report->location_type }}</strong>
                                        {{ $report->location_detail ? '(' . $report->location_detail . ')' : '' }}
                                    </td>
                                </tr>
                                <tr>
                                    <th>Impacted Person (Initial)</th>
                                    <td><strong>{{ $report->impacted_initial }}</strong> {{ $report->impacted_class ? '(' . $report->impacted_class . ')' : '' }}</td>
                                </tr>
                                <tr>
                                    <th>Reported Party</th>
                                    <td>
                                        <strong>{{ $report->reported_name }}</strong> —
                                        {{ \App\Models\SafeReport::REPORTED_TYPES[$report->reported_type] ?? $report->reported_type }}
                                        {{ $report->reported_detail ? '(' . $report->reported_detail . ')' : '' }}
                                    </td>
                                </tr>
                                <tr>
                                    <th>Witnesses</th>
                                    <td>{{ $report->witnesses ? implode(', ', $report->witnesses) : '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Incident Chronology</th>
                                    <td style="white-space:pre-line; background:#f8fafc; padding:12px; border-radius:10px;">{{ $report->chronology }}</td>
                                </tr>
                                <tr>
                                    <th>Supporting Evidence</th>
                                    <td>
                                        @if ($report->evidence_types)
                                            <div class="text-muted small" style="margin-bottom:6px;">Types: {{ implode(', ', $report->evidence_types) }}</div>
                                        @endif
                                        @forelse ($report->evidences as $ev)
                                            <div style="margin-bottom:5px;">
                                                <a href="{{ route('safe.cases.evidences.download', [$report, $ev]) }}"
                                                   @if ($ev->evidence_url) target="_blank" rel="noopener noreferrer" @endif
                                                   class="safe-btn safe-btn-info safe-btn-sm">
                                                    <i class="fa {{ $ev->evidence_url ? 'fa-external-link' : 'fa-download' }}"></i> {{ $ev->original_name }}
                                                </a>
                                                @if ($ev->evidence_url)
                                                    <div class="text-muted small" style="word-break:break-all; margin-top:2px;">{{ $ev->evidence_url }}</div>
                                                @endif
                                            </div>
                                        @empty
                                            <span class="text-muted">No evidence links or files attached.</span>
                                        @endforelse
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    {{-- Phase 3: Official Investigation Record (Attachment 2) --}}
                    <div class="safe-card">
                        <div class="safe-card-header">
                            <h2><i class="fa fa-clipboard"></i> Phase 3: Official Investigation Record (OIR / BAP — Attachment 2)</h2>
                            <span class="safe-badge safe-badge-teal">{{ $report->investigationRecords->count() }} Records</span>
                        </div>
                        <div class="safe-card-body">
                            @if ($report->investigationRecords->isNotEmpty())
                                <div class="table-responsive" style="margin-bottom: 18px;">
                                    <table class="safe-table">
                                        <thead>
                                            <tr>
                                                <th>Date &amp; Room</th>
                                                <th>Subject</th>
                                                <th>Role</th>
                                                <th>Investigators</th>
                                                <th class="text-right">Print</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($report->investigationRecords as $bap)
                                                <tr>
                                                    <td>
                                                        {{ $bap->investigated_at?->format('d M Y H:i') }}
                                                        <div class="text-muted small">{{ $bap->room }}</div>
                                                    </td>
                                                    <td>
                                                        <strong>{{ $bap->subject_initial }}</strong>
                                                        <div class="text-muted small">{{ $bap->subject_class_or_position }}</div>
                                                    </td>
                                                    <td><span class="safe-badge safe-badge-info">{{ $bap->subjectRoleLabel() }}</span></td>
                                                    <td>{{ $bap->investigator_1_name }}{{ $bap->investigator_2_name ? ', ' . $bap->investigator_2_name : '' }}</td>
                                                    <td class="text-right">
                                                        <a href="{{ route('safe.cases.bap.print', [$report, $bap]) }}" target="_blank" class="safe-btn safe-btn-maroon safe-btn-sm">
                                                            <i class="fa fa-print"></i> Print OIR
                                                        </a>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('safe.cases.bap.store', $report) }}" class="safe-form-box" style="margin-bottom:0;">
                                @csrf
                                <h4 style="margin:0 0 14px; font-size:14.5px; font-weight:700; color:#0f766e;">+ Create Separate Investigation Record (OIR / BAP)</h4>
                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label>Date &amp; Time *</label>
                                        <input type="datetime-local" name="investigated_at" class="form-control" value="{{ now()->format('Y-m-d\TH:i') }}" required>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Room *</label>
                                        <input type="text" name="room" class="form-control" placeholder="e.g., Counseling Room (Glass Door)" required>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Investigator 1 (Name / Position) *</label>
                                        <input type="text" name="investigator_1_name" class="form-control" value="{{ auth()->user()->name }}" required>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Investigator 2 (Optional)</label>
                                        <input type="text" name="investigator_2_name" class="form-control" placeholder="Safeguarding Team member">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>Subject Initial *</label>
                                        <input type="text" name="subject_initial" class="form-control" required>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>Status in Case *</label>
                                        <select name="subject_role" class="form-control" required>
                                            @foreach (\App\Models\SafeInvestigationRecord::SUBJECT_ROLES as $key => $label)
                                                <option value="{{ $key }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>Class / Position</label>
                                        <input type="text" name="subject_class_or_position" class="form-control">
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Companion Name (if any)</label>
                                        <input type="text" name="companion_name" class="form-control">
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Relation with Investigated Person</label>
                                        <input type="text" name="companion_relation" class="form-control" placeholder="e.g., Parent / School Counselor">
                                    </div>
                                    <div class="col-md-12 form-group">
                                        <label>1. Explain your whereabouts at the time the incident occurred *</label>
                                        <textarea name="q1_whereabouts" class="form-control" rows="2" required></textarea>
                                    </div>
                                    <div class="col-md-12 form-group">
                                        <label>2. Describe the actions you observed / experienced / took *</label>
                                        <textarea name="q2_actions" class="form-control" rows="3" required></textarea>
                                    </div>
                                    <div class="col-md-12 form-group">
                                        <label>3. Was there anyone else who witnessed it?</label>
                                        <textarea name="q3_witnesses" class="form-control" rows="2"></textarea>
                                    </div>
                                </div>
                                <button type="submit" class="safe-btn safe-btn-primary"><i class="fa fa-save"></i> Save OIR / BAP</button>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Right Column: Workflow + Messaging + Audit --}}
                <div class="col-md-5">
                    <div class="safe-card">
                        <div class="safe-card-header"><h2><i class="fa fa-check-square-o"></i> Phase 1: Initial Response (Day 1)</h2></div>
                        <div class="safe-card-body">
                            @if ($report->acknowledged_at)
                                <div class="safe-alert safe-alert-success" style="margin-bottom:0;">
                                    Acknowledged by <strong>{{ $report->acknowledger?->name }}</strong> on {{ $report->acknowledged_at->format('d M Y H:i') }}.
                                </div>
                            @else
                                <p class="text-muted small">Per SOP, initial response is required within 24 hours of submission.</p>
                                <form method="POST" action="{{ route('safe.cases.acknowledge', $report) }}">
                                    @csrf
                                    <button type="submit" class="safe-btn safe-btn-primary" style="width:100%;">
                                        <i class="fa fa-check"></i> Acknowledge Report
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <div class="safe-card">
                        <div class="safe-card-header"><h2><i class="fa fa-tags"></i> Phase 2: Classification &amp; Track</h2></div>
                        <div class="safe-card-body">
                            <form method="POST" action="{{ route('safe.cases.classify', $report) }}">
                                @csrf
                                <div class="form-group">
                                    <label>Violation Form *</label>
                                    <select name="violation_form" class="form-control" required>
                                        <option value="">-- Select Form --</option>
                                        @foreach (\App\Models\SafeReport::VIOLATION_FORMS as $key => $label)
                                            <option value="{{ $key }}" @selected($report->violation_form === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Severity Level *</label>
                                    <select name="severity_level" class="form-control" required>
                                        <option value="">-- Select Severity --</option>
                                        @foreach (\App\Models\SafeReport::SEVERITY_LEVELS as $key => $label)
                                            <option value="{{ $key }}" @selected($report->severity_level === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Handling Track *</label>
                                    <select name="handling_track" class="form-control" required>
                                        <option value="">-- Select Track --</option>
                                        @foreach (\App\Models\SafeReport::HANDLING_TRACKS as $key => $label)
                                            <option value="{{ $key }}" @selected($report->handling_track === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="submit" class="safe-btn safe-btn-info" style="width:100%;"><i class="fa fa-save"></i> Save Classification</button>
                            </form>
                        </div>
                    </div>

                    <div class="safe-card">
                        <div class="safe-card-header"><h2><i class="fa fa-gavel"></i> Phase 4: Decision &amp; Sanctions</h2></div>
                        <div class="safe-card-body">
                            <form method="POST" action="{{ route('safe.cases.decide', $report) }}">
                                @csrf
                                <div class="form-group">
                                    <label>Sanction / Action Taken *</label>
                                    <input type="text" name="sanction_type" class="form-control" value="{{ $report->sanction_type }}" placeholder="e.g., Written reprimand &amp; mandatory counseling" required>
                                </div>
                                <div class="form-group">
                                    <label>Decision Summary *</label>
                                    <textarea name="decision_summary" class="form-control" rows="3" required>{{ $report->decision_summary }}</textarea>
                                </div>
                                <button type="submit" class="safe-btn safe-btn-warn" style="width:100%;"><i class="fa fa-save"></i> Save Decision</button>
                            </form>
                        </div>
                    </div>

                    <div class="safe-card">
                        <div class="safe-card-header"><h2><i class="fa fa-heart"></i> Phase 5 &amp; 6: Recovery &amp; Monitoring</h2></div>
                        <div class="safe-card-body">
                            <form method="POST" action="{{ route('safe.cases.stage-log', $report) }}">
                                @csrf
                                <div class="form-group">
                                    <label>Next Phase *</label>
                                    <select name="target_status" class="form-control" required>
                                        <option value="recovering" @selected($report->status === 'recovering')>Phase 5: Recovery &amp; Reintegration (1–3 Months)</option>
                                        <option value="monitoring" @selected($report->status === 'monitoring')>Phase 6: Monitoring &amp; Evaluation (6 Months)</option>
                                        <option value="closed" @selected($report->status === 'closed')>Close Case (Resolved &amp; Monitored Safe)</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Counseling / Evaluation Notes *</label>
                                    <textarea name="notes" class="form-control" rows="2" placeholder="Record counseling support or periodic evaluation notes..." required></textarea>
                                </div>
                                <button type="submit" class="safe-btn safe-btn-primary" style="width:100%;"><i class="fa fa-check"></i> Save Log</button>
                            </form>
                        </div>
                    </div>

                    <div class="safe-card">
                        <div class="safe-card-header"><h2><i class="fa fa-comments"></i> Reporter Communication &amp; Internal Notes</h2></div>
                        <div class="safe-card-body">
                            <div style="max-height:240px; overflow-y:auto; margin-bottom:14px;">
                                @forelse ($report->messages as $msg)
                                    <div style="padding:10px 12px; margin-bottom:8px; border-radius:12px; border:1px solid {{ $msg->is_internal_note ? '#fed7aa' : '#cfe4df' }}; background:{{ $msg->is_internal_note ? '#fff7ed' : ($msg->sender_type === 'pic' ? '#f0faf8' : '#f8fafc') }};">
                                        <div class="small text-muted" style="margin-bottom:3px;">
                                            <strong>{{ $msg->sender_type === 'reporter' ? 'Reporter' : ($msg->user?->name ?? 'Safeguarding Team') }}</strong>
                                            @if ($msg->is_internal_note) <span class="safe-badge safe-badge-warn">Internal Only</span> @endif
                                            &bull; {{ $msg->created_at?->format('d M Y H:i') }}
                                        </div>
                                        <div>{{ $msg->message }}</div>
                                    </div>
                                @empty
                                    <div class="text-muted small">No messages yet.</div>
                                @endforelse
                            </div>

                            <form method="POST" action="{{ route('safe.cases.reply', $report) }}">
                                @csrf
                                <div class="form-group">
                                    <textarea name="message" class="form-control" rows="2" placeholder="Write a reply to the reporter or an internal note..." required></textarea>
                                </div>
                                <div class="checkbox">
                                    <label><input type="checkbox" name="is_internal_note" value="1"> Internal Team Note (hidden from reporter on tracking portal)</label>
                                </div>
                                <button type="submit" class="safe-btn safe-btn-primary safe-btn-sm"><i class="fa fa-paper-plane"></i> Send</button>
                            </form>
                        </div>
                    </div>

                    <div class="safe-card">
                        <div class="safe-card-header"><h2><i class="fa fa-history"></i> Access &amp; Activity Audit Trail</h2></div>
                        <div class="safe-card-body" style="max-height:220px; overflow-y:auto;">
                            @foreach ($report->logs as $log)
                                <div style="border-bottom:1px solid #f1f5f9; padding:7px 0; font-size:12.5px;">
                                    <strong>{{ $log->action }}</strong> — {{ $log->user?->name ?? 'Public / Anonymous' }}
                                    <div class="text-muted small">{{ $log->notes }} ({{ $log->created_at?->format('d M Y H:i') }})</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
