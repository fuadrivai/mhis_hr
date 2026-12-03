<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Organization;
use App\Models\SafeCaseMessage;
use App\Models\SafeQrChannel;
use App\Models\SafeReport;
use App\Services\SafeReportingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class SafePublicController extends Controller
{
    public function __construct(private readonly SafeReportingService $safeService)
    {
    }

    public function showByToken(string $token)
    {
        $channel = SafeQrChannel::with(['branch', 'organization'])
            ->where('token', $token)
            ->first();

        if (!$channel || !$channel->is_active || !$channel->branch?->is_active) {
            return response()->view('safe.public.unavailable', [], 404);
        }

        // Increment aggregate counter only (no IP/identity tracking)
        $channel->increment('scan_count');

        return $this->renderReportForm($channel);
    }

    public function showGeneralForm()
    {
        return $this->renderReportForm(null);
    }

    public function storeByToken(Request $request, string $token)
    {
        $channel = SafeQrChannel::with(['branch', 'organization'])
            ->where('token', $token)
            ->first();

        if (!$channel || !$channel->is_active || !$channel->branch?->is_active) {
            return response()->view('safe.public.unavailable', [], 404);
        }

        return $this->handleStore($request, $channel);
    }

    public function storeGeneral(Request $request)
    {
        return $this->handleStore($request, null);
    }

    public function submitted(Request $request)
    {
        $receipt = $request->session()->get('safe_submitted_ticket');
        if (!$receipt) {
            return redirect()->route('safe.public.track');
        }

        return view('safe.public.submitted', [
            'receipt' => $receipt,
        ]);
    }

    public function trackForm(Request $request)
    {
        return view('safe.public.track', [
            'report' => null,
            'ticketCode' => (string) $request->query('ticket', ''),
            'plainPin' => '',
        ]);
    }

    public function trackLookup(Request $request)
    {
        $validated = $request->validate([
            'ticket_code' => ['required', 'string', 'max:40'],
            'pin' => ['required', 'string', 'max:12'],
        ]);

        $ticketCode = strtoupper(trim($validated['ticket_code']));
        $pin = trim($validated['pin']);

        $report = SafeReport::with([
            'branch',
            'organization',
            'organizations',
            'messages' => fn ($q) => $q->where('is_internal_note', false)->oldest('created_at'),
        ])->where('ticket_code', $ticketCode)->first();

        if (!$report || !Hash::check($pin, $report->pin_hash)) {
            return back()
                ->withInput($request->only('ticket_code'))
                ->withErrors(['pin' => 'Ticket code or PIN did not match. Please double-check and try again.']);
        }

        return view('safe.public.track', [
            'report' => $report,
            'ticketCode' => $ticketCode,
            'plainPin' => $pin,
        ]);
    }

    public function trackReply(Request $request)
    {
        $validated = $request->validate([
            'ticket_code' => ['required', 'string', 'max:40'],
            'pin' => ['required', 'string', 'max:12'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $ticketCode = strtoupper(trim($validated['ticket_code']));
        $pin = trim($validated['pin']);

        $report = SafeReport::where('ticket_code', $ticketCode)->first();

        if (!$report || !Hash::check($pin, $report->pin_hash)) {
            return redirect()->route('safe.public.track')
                ->withErrors(['pin' => 'Invalid ticket session. Please re-enter your Ticket Code and PIN.']);
        }

        SafeCaseMessage::create([
            'safe_report_id' => $report->id,
            'sender_type' => 'reporter',
            'user_id' => null,
            'is_internal_note' => false,
            'message' => trim($validated['message']),
        ]);

        $this->safeService->recordCaseLog($report, null, 'reporter_replied', 'Reporter sent a follow-up message via the tracking portal.');

        $report->load([
            'branch',
            'organization',
            'organizations',
            'messages' => fn ($q) => $q->where('is_internal_note', false)->oldest('created_at'),
        ]);

        return view('safe.public.track', [
            'report' => $report,
            'ticketCode' => $ticketCode,
            'plainPin' => $pin,
            'replySuccess' => 'Your message has been sent securely to the Safeguarding Team.',
        ]);
    }

    private function renderReportForm(?SafeQrChannel $channel)
    {
        $branches = Branch::where('is_active', true)->orderBy('name')->get();
        $branchDivisionMap = [];

        foreach ($branches as $branch) {
            $visibleOrgs = $this->safeService->getPublicVisibleOrganizations($branch->id);
            if ($channel && $channel->branch_id === $branch->id && $channel->organization && !$visibleOrgs->contains('id', $channel->organization_id)) {
                $visibleOrgs = $visibleOrgs->push($channel->organization)->sortBy('name')->values();
            }
            $branchDivisionMap[$branch->id] = $visibleOrgs->map(fn ($org) => [
                'id' => (int) $org->id,
                'name' => $org->name,
            ])->values()->all();
        }

        $initialBranchId = $channel?->branch_id ?? (old('branch_id') ? (int) old('branch_id') : $branches->first()?->id);
        $organizations = $initialBranchId
            ? collect($branchDivisionMap[$initialBranchId] ?? [])->map(fn ($item) => (object) $item)
            : $this->safeService->getPublicVisibleOrganizations(null);

        return view('safe.public.report', [
            'channel' => $channel,
            'branches' => $branches,
            'organizations' => $organizations,
            'branchDivisionMap' => $branchDivisionMap,
            'initialBranchId' => $initialBranchId,
            'reporterStatuses' => SafeReport::REPORTER_STATUSES,
            'locationTypes' => SafeReport::LOCATION_TYPES,
            'reportedTypes' => SafeReport::REPORTED_TYPES,
        ]);
    }

    private function handleStore(Request $request, ?SafeQrChannel $channel)
    {
        $isAnonymous = $request->boolean('is_anonymous');

        $rules = [
            'is_anonymous' => ['nullable', 'boolean'],
            'reporter_status' => ['required', Rule::in(array_keys(SafeReport::REPORTER_STATUSES))],
            'reporter_status_other' => ['nullable', 'string', 'max:120'],
            'reporter_name' => [$isAnonymous ? 'nullable' : 'required', 'string', 'max:150'],
            'reporter_contact' => [$isAnonymous ? 'nullable' : 'required', 'string', 'max:150'],
            'incident_at' => ['required', 'date'],
            'location_type' => ['required', Rule::in(array_keys(SafeReport::LOCATION_TYPES))],
            'location_detail' => ['nullable', 'string', 'max:255'],
            'has_urgent_injury' => ['nullable', 'boolean'],
            'impacted_initial' => ['required', 'string', 'max:100'],
            'impacted_class' => ['nullable', 'string', 'max:100'],
            'reported_name' => ['required', 'string', 'max:150'],
            'reported_type' => ['required', Rule::in(array_keys(SafeReport::REPORTED_TYPES))],
            'reported_detail' => ['nullable', 'string', 'max:255'],
            'witnesses' => ['nullable', 'array', 'max:10'],
            'witnesses.*' => ['nullable', 'string', 'max:150'],
            'chronology' => ['required', 'string', 'min:10', 'max:8000'],
            'evidence_types' => ['nullable', 'array'],
            'evidence_types.*' => ['nullable', 'string', 'max:60'],
            'evidence_links' => ['nullable', 'array', 'max:5'],
            'evidence_links.*' => ['nullable', 'url', 'max:1000', 'regex:/^https:\/\/(drive|docs)\.google\.com\//i'],
            'organization_ids' => ['nullable', 'array', 'min:1'],
            'organization_ids.*' => ['integer', Rule::exists('organizations', 'id')],
            'organization_id' => ['nullable', Rule::exists('organizations', 'id')],
        ];

        if (!$channel) {
            $rules['branch_id'] = ['required', Rule::exists('branches', 'id')->where('is_active', true)];
        }
        if ((!$channel || !$channel->organization_id) && !$request->filled('organization_id')) {
            $rules['organization_ids'] = ['required', 'array', 'min:1'];
        }

        $validated = $request->validate($rules, [
            'evidence_links.*.url' => 'Please enter a valid Google Drive URL.',
            'evidence_links.*.regex' => 'Evidence link must be a valid Google Drive URL (https://drive.google.com/... or https://docs.google.com/...).',
        ]);

        $result = $this->safeService->submitPublicReport(
            $validated,
            $validated['evidence_links'] ?? [],
            $channel
        );

        /** @var SafeReport $report */
        $report = $result['report'];

        $request->session()->flash('safe_submitted_ticket', [
            'ticket_code' => $report->ticket_code,
            'plain_pin' => $result['plain_pin'],
            'is_anonymous' => $report->is_anonymous,
            'branch_name' => $report->branch?->name,
            'division_name' => $report->divisionLabels(),
            'has_urgent_injury' => $report->has_urgent_injury,
            'submitted_at' => $report->created_at?->format('d M Y H:i'),
        ]);

        return redirect()->route('safe.public.submitted');
    }
}
