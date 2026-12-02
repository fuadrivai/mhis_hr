<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Organization;
use App\Models\SafeCaseMessage;
use App\Models\SafeInvestigationRecord;
use App\Models\SafeReport;
use App\Models\SafeReportEvidence;
use App\Services\SafeReportingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SafeCaseController extends Controller
{
    public function __construct(private readonly SafeReportingService $safeService)
    {
    }

    public function dashboard(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessSafeModule(), 403);

        $baseQuery = $this->safeService->visibleReportsQuery($user);

        $totalCases = (clone $baseQuery)->count();
        $pendingAcknowledge = (clone $baseQuery)->whereNull('acknowledged_at')->where('status', '!=', 'closed')->count();
        $slaBreached = (clone $baseQuery)
            ->whereNull('acknowledged_at')
            ->where('status', '!=', 'closed')
            ->where('created_at', '<', now()->subHours(24))
            ->count();
        $activeInvestigations = (clone $baseQuery)->whereIn('status', ['acknowledged', 'investigating', 'decided'])->count();
        $recoveryMonitoring = (clone $baseQuery)->whereIn('status', ['recovering', 'monitoring'])->count();
        $closedCases = (clone $baseQuery)->where('status', 'closed')->count();

        $byBranch = (clone $baseQuery)
            ->selectRaw('branch_id, count(*) as total')
            ->groupBy('branch_id')
            ->with('branch')
            ->get();

        $byViolation = (clone $baseQuery)
            ->selectRaw('violation_form, count(*) as total')
            ->whereNotNull('violation_form')
            ->groupBy('violation_form')
            ->get();

        $byLocation = (clone $baseQuery)
            ->selectRaw('location_type, count(*) as total')
            ->groupBy('location_type')
            ->orderByDesc('total')
            ->get();

        $recentCases = (clone $baseQuery)
            ->with(['branch', 'organization', 'organizations'])
            ->latest('id')
            ->limit(8)
            ->get();

        return view('safe.dashboard', [
            'title' => 'MHIS S.A.F.E. Dashboard',
            'stats' => [
                'total' => $totalCases,
                'pending_ack' => $pendingAcknowledge,
                'sla_breached' => $slaBreached,
                'active' => $activeInvestigations,
                'recovery_monitoring' => $recoveryMonitoring,
                'closed' => $closedCases,
            ],
            'byBranch' => $byBranch,
            'byViolation' => $byViolation,
            'byLocation' => $byLocation,
            'recentCases' => $recentCases,
        ]);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessSafeModule(), 403);

        $query = $this->safeService->visibleReportsQuery($user)
            ->with(['branch', 'organization', 'organizations', 'acknowledger'])
            ->latest('id');

        if ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->input('branch_id'));
        }
        if ($request->filled('organization_id')) {
            $orgFilterId = (int) $request->input('organization_id');
            $query->where(function ($sub) use ($orgFilterId) {
                $sub->where('organization_id', $orgFilterId)
                    ->orWhereHas('organizations', fn ($piv) => $piv->where('organizations.id', $orgFilterId));
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('severity_level')) {
            $query->where('severity_level', $request->input('severity_level'));
        }
        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($term) {
                $sub->where('ticket_code', 'like', "%{$term}%")
                    ->orWhere('impacted_initial', 'like', "%{$term}%")
                    ->orWhere('reported_name', 'like', "%{$term}%");
            });
        }

        $reports = $query->paginate(20)->withQueryString();

        return view('safe.cases.index', [
            'title' => 'MHIS S.A.F.E. Case Inbox',
            'reports' => $reports,
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
            'organizations' => Organization::orderBy('name')->get(),
            'statuses' => SafeReport::STATUSES,
            'severities' => SafeReport::SEVERITY_LEVELS,
        ]);
    }

    public function show(Request $request, SafeReport $report)
    {
        $user = $request->user();
        abort_unless($user && $this->safeService->canViewReport($user, $report), 403);

        $this->safeService->recordCaseLog($report, $user, 'viewed_case', 'Viewed case details.');

        $report->load([
            'branch',
            'organization',
            'organizations',
            'qrChannel',
            'acknowledger',
            'evidences',
            'investigationRecords.creator',
            'messages.user',
            'logs.user',
        ]);

        return view('safe.cases.show', [
            'title' => 'Case ' . $report->ticket_code,
            'report' => $report,
        ]);
    }

    public function acknowledge(Request $request, SafeReport $report)
    {
        $user = $request->user();
        abort_unless($user && $this->safeService->canViewReport($user, $report), 403);

        if ($report->acknowledged_at === null) {
            $report->update([
                'acknowledged_by' => $user->id,
                'acknowledged_at' => now(),
                'status' => $report->status === 'submitted' ? 'acknowledged' : $report->status,
                'current_stage' => max(2, $report->current_stage),
            ]);

            $this->safeService->recordCaseLog(
                $report,
                $user,
                'acknowledged',
                'Report acknowledged by Safeguarding Team (Phase 1).'
            );
        }

        return redirect()->route('safe.cases.show', $report)->with('success', 'Report acknowledged.');
    }

    public function classify(Request $request, SafeReport $report)
    {
        $user = $request->user();
        abort_unless($user && $this->safeService->canViewReport($user, $report), 403);

        $validated = $request->validate([
            'violation_form' => ['required', Rule::in(array_keys(SafeReport::VIOLATION_FORMS))],
            'severity_level' => ['required', Rule::in(array_keys(SafeReport::SEVERITY_LEVELS))],
            'handling_track' => ['required', Rule::in(array_keys(SafeReport::HANDLING_TRACKS))],
        ]);

        $report->update([
            'violation_form' => $validated['violation_form'],
            'severity_level' => $validated['severity_level'],
            'handling_track' => $validated['handling_track'],
            'acknowledged_by' => $report->acknowledged_by ?? $user->id,
            'acknowledged_at' => $report->acknowledged_at ?? now(),
            'current_stage' => max(3, $report->current_stage),
            'status' => in_array($report->status, ['submitted', 'acknowledged'], true) ? 'investigating' : $report->status,
        ]);

        $this->safeService->recordCaseLog(
            $report,
            $user,
            'classified',
            sprintf(
                'Classification: %s | %s | %s',
                SafeReport::VIOLATION_FORMS[$validated['violation_form']],
                SafeReport::SEVERITY_LEVELS[$validated['severity_level']],
                SafeReport::HANDLING_TRACKS[$validated['handling_track']]
            )
        );

        return redirect()->route('safe.cases.show', $report)->with('success', 'Phase 2 classification saved.');
    }

    public function storeBap(Request $request, SafeReport $report)
    {
        $user = $request->user();
        abort_unless($user && $this->safeService->canViewReport($user, $report), 403);

        $validated = $request->validate([
            'investigated_at' => ['required', 'date'],
            'room' => ['required', 'string', 'max:150'],
            'investigator_1_name' => ['required', 'string', 'max:150'],
            'investigator_2_name' => ['nullable', 'string', 'max:150'],
            'subject_initial' => ['required', 'string', 'max:100'],
            'subject_role' => ['required', Rule::in(array_keys(SafeInvestigationRecord::SUBJECT_ROLES))],
            'subject_class_or_position' => ['nullable', 'string', 'max:150'],
            'companion_name' => ['nullable', 'string', 'max:150'],
            'companion_relation' => ['nullable', 'string', 'max:150'],
            'q1_whereabouts' => ['required', 'string', 'max:5000'],
            'q2_actions' => ['required', 'string', 'max:8000'],
            'q3_witnesses' => ['nullable', 'string', 'max:5000'],
        ]);

        $bap = SafeInvestigationRecord::create([
            ...$validated,
            'safe_report_id' => $report->id,
            'created_by' => $user->id,
        ]);

        if ($report->current_stage < 3) {
            $report->update([
                'current_stage' => 3,
                'status' => 'investigating',
            ]);
        }

        $this->safeService->recordCaseLog(
            $report,
            $user,
            'bap_created',
            'OIR/BAP #' . $bap->id . ' created for ' . $bap->subjectRoleLabel() . ' (' . $bap->subject_initial . ').'
        );

        return redirect()->route('safe.cases.show', $report)->with('success', 'Official Investigation Record (OIR / BAP) saved.');
    }

    public function printBap(Request $request, SafeReport $report, SafeInvestigationRecord $bap)
    {
        $user = $request->user();
        abort_unless($user && $this->safeService->canViewReport($user, $report), 403);
        abort_unless($bap->safe_report_id === $report->id, 404);

        $this->safeService->recordCaseLog($report, $user, 'bap_printed', 'Printed OIR/BAP #' . $bap->id);
        $report->load(['branch', 'organization']);

        return view('safe.cases.print-bap', [
            'report' => $report,
            'bap' => $bap,
        ]);
    }

    public function printReport(Request $request, SafeReport $report)
    {
        $user = $request->user();
        abort_unless($user && $this->safeService->canViewReport($user, $report), 403);

        $this->safeService->recordCaseLog($report, $user, 'report_printed', 'Printed Reporting Form (Attachment 1).');
        $report->load(['branch', 'organization', 'organizations', 'acknowledger']);

        return view('safe.cases.print-report', [
            'report' => $report,
        ]);
    }

    public function decide(Request $request, SafeReport $report)
    {
        $user = $request->user();
        abort_unless($user && $this->safeService->canViewReport($user, $report), 403);

        $validated = $request->validate([
            'sanction_type' => ['required', 'string', 'max:150'],
            'decision_summary' => ['required', 'string', 'max:5000'],
        ]);

        $report->update([
            'sanction_type' => $validated['sanction_type'],
            'decision_summary' => $validated['decision_summary'],
            'current_stage' => max(4, $report->current_stage),
            'status' => 'decided',
        ]);

        $this->safeService->recordCaseLog(
            $report,
            $user,
            'decided',
            'Phase 4 Decision & Sanction set: ' . $validated['sanction_type']
        );

        return redirect()->route('safe.cases.show', $report)->with('success', 'Phase 4 decision & sanctions saved.');
    }

    public function updateStageLog(Request $request, SafeReport $report)
    {
        $user = $request->user();
        abort_unless($user && $this->safeService->canViewReport($user, $report), 403);

        $validated = $request->validate([
            'target_status' => ['required', Rule::in(['recovering', 'monitoring', 'closed'])],
            'notes' => ['required', 'string', 'max:3000'],
        ]);

        $target = $validated['target_status'];
        $stageMap = [
            'recovering' => 5,
            'monitoring' => 6,
            'closed' => 6,
        ];

        $report->update([
            'status' => $target,
            'current_stage' => max($stageMap[$target], $report->current_stage),
            'closed_at' => $target === 'closed' ? now() : $report->closed_at,
        ]);

        $actionMap = [
            'recovering' => 'recovery_logged',
            'monitoring' => 'monitoring_logged',
            'closed' => 'case_closed',
        ];

        $this->safeService->recordCaseLog($report, $user, $actionMap[$target], $validated['notes']);

        return redirect()->route('safe.cases.show', $report)->with('success', 'Phase log (' . $target . ') saved.');
    }

    public function reply(Request $request, SafeReport $report)
    {
        $user = $request->user();
        abort_unless($user && $this->safeService->canViewReport($user, $report), 403);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:3000'],
            'is_internal_note' => ['nullable', 'boolean'],
        ]);

        $isInternal = $request->boolean('is_internal_note');

        SafeCaseMessage::create([
            'safe_report_id' => $report->id,
            'sender_type' => 'pic',
            'user_id' => $user->id,
            'is_internal_note' => $isInternal,
            'message' => trim($validated['message']),
        ]);

        $this->safeService->recordCaseLog(
            $report,
            $user,
            $isInternal ? 'internal_note_added' : 'replied',
            $isInternal ? 'Added an internal team note.' : 'Sent an official reply to the reporter via tracking portal.'
        );

        return redirect()->route('safe.cases.show', $report)->with('success', $isInternal ? 'Internal note saved.' : 'Reply sent to reporter.');
    }

    public function downloadEvidence(Request $request, SafeReport $report, SafeReportEvidence $evidence)
    {
        $user = $request->user();
        abort_unless($user && $this->safeService->canViewReport($user, $report), 403);
        abort_unless($evidence->safe_report_id === $report->id, 404);

        if ($evidence->evidence_url) {
            $this->safeService->recordCaseLog(
                $report,
                $user,
                'downloaded_evidence',
                'Opened Google Drive evidence link: ' . $evidence->evidence_url
            );

            return redirect()->away($evidence->evidence_url);
        }

        abort_unless($evidence->file_path && Storage::disk($evidence->disk)->exists($evidence->file_path), 404);

        $this->safeService->recordCaseLog(
            $report,
            $user,
            'downloaded_evidence',
            'Downloaded evidence: ' . $evidence->original_name
        );

        return Storage::disk($evidence->disk)->download($evidence->file_path, $evidence->original_name);
    }
}
