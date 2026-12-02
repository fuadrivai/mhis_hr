<?php

namespace App\Services\Implement;

use App\Mail\SafeReportSubmittedMail;
use App\Models\Branch;
use App\Models\Organization;
use App\Models\SafeCaseLog;
use App\Models\SafeDivisionPic;
use App\Models\SafeDivisionSetting;
use App\Models\SafeQrChannel;
use App\Models\SafeReport;
use App\Models\SafeReportEvidence;
use App\Models\User;
use App\Services\SafeReportingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SafeReportingImplement implements SafeReportingService
{
    public function createQrChannel(array $data, ?User $actor = null): SafeQrChannel
    {
        $branch = Branch::findOrFail($data['branch_id']);
        $prefix = $this->branchPrefix($branch->name);
        $sequence = SafeQrChannel::where('branch_id', $branch->id)->count() + 1;
        $code = sprintf('QR-%s-%02d', $prefix, $sequence);
        while (SafeQrChannel::where('code', $code)->exists()) {
            $sequence++;
            $code = sprintf('QR-%s-%02d', $prefix, $sequence);
        }

        return SafeQrChannel::create([
            'branch_id' => $branch->id,
            'organization_id' => $data['organization_id'] ?? null,
            'code' => $code,
            'token' => Str::random(32),
            'location_label' => $data['location_label'],
            'description' => $data['description'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'created_by' => $actor?->id,
        ]);
    }

    public function regenerateQrToken(SafeQrChannel $channel): SafeQrChannel
    {
        $channel->update([
            'token' => Str::random(32),
        ]);

        return $channel->fresh();
    }

    public function toggleQrChannel(SafeQrChannel $channel): SafeQrChannel
    {
        $channel->update([
            'is_active' => !$channel->is_active,
        ]);

        return $channel->fresh();
    }

    public function assignPic(array $data): SafeDivisionPic
    {
        return SafeDivisionPic::updateOrCreate(
            [
                'branch_id' => $data['branch_id'],
                'organization_id' => $data['organization_id'] ?? null,
                'user_id' => $data['user_id'],
                'role_type' => $data['role_type'],
            ],
            [
                'notify_email' => (bool) ($data['notify_email'] ?? true),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]
        );
    }

    public function updatePic(SafeDivisionPic $pic, array $data): SafeDivisionPic
    {
        $pic->update([
            'role_type' => $data['role_type'] ?? $pic->role_type,
            'notify_email' => (bool) ($data['notify_email'] ?? false),
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);

        return $pic->fresh();
    }

    public function removePic(SafeDivisionPic $pic): void
    {
        $pic->delete();
    }

    public function getPublicVisibleOrganizations(?int $branchId = null): Collection
    {
        if ($branchId !== null && SafeDivisionSetting::where('branch_id', $branchId)->exists()) {
            return Organization::whereHas('safeDivisionSettings', function (Builder $q) use ($branchId) {
                $q->where('branch_id', $branchId)
                    ->where('is_visible_on_public_form', true);
            })
                ->orderBy('name')
                ->get();
        }

        return Organization::where(function (Builder $query) {
            $query->whereHas('safeDivisionSettings', fn (Builder $q) => $q->whereNull('branch_id')->where('is_visible_on_public_form', true))
                ->orWhereDoesntHave('safeDivisionSettings', fn (Builder $q) => $q->whereNull('branch_id'));
        })
            ->orderBy('name')
            ->get();
    }

    public function updatePublicDivisionVisibility(array $visibleOrganizationIds, ?int $branchId = null): void
    {
        $visibleSet = collect($visibleOrganizationIds)->map(fn ($id) => (int) $id)->unique()->all();
        $organizations = Organization::orderBy('id')->get();

        foreach ($organizations as $index => $org) {
            SafeDivisionSetting::updateOrCreate(
                [
                    'branch_id' => $branchId,
                    'organization_id' => $org->id,
                ],
                [
                    'is_visible_on_public_form' => in_array((int) $org->id, $visibleSet, true),
                    'sort_order' => $index + 1,
                ]
            );
        }
    }

    public function submitPublicReport(array $data, array $evidences = [], ?SafeQrChannel $channel = null): array
    {
        $plainPin = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $report = DB::transaction(function () use ($data, $evidences, $channel, $plainPin) {
            $branchId = $channel?->branch_id ?? (int) $data['branch_id'];
            $organizationIds = collect($data['organization_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->unique()
                ->values();

            if ($organizationIds->isEmpty() && !empty($data['organization_id'])) {
                $organizationIds = collect([(int) $data['organization_id']]);
            }
            if ($channel?->organization_id && !$organizationIds->contains((int) $channel->organization_id)) {
                $organizationIds->prepend((int) $channel->organization_id);
                $organizationIds = $organizationIds->unique()->values();
            }

            $primaryOrganizationId = $organizationIds->first();
            $branch = Branch::findOrFail($branchId);

            $isAnonymous = (bool) ($data['is_anonymous'] ?? false);
            $hasConflict = ($data['reported_type'] ?? '') === 'staff';
            if (!$hasConflict && !empty($data['reported_name'])) {
                $reportedLower = strtolower(trim((string) $data['reported_name']));
                $hasConflict = SafeDivisionPic::where('branch_id', $branchId)
                    ->where('is_active', true)
                    ->whereHas('user', fn (Builder $q) => $q->whereRaw('LOWER(name) = ?', [$reportedLower]))
                    ->exists();
            }

            $witnesses = collect($data['witnesses'] ?? [])
                ->map(fn ($item) => trim((string) $item))
                ->filter()
                ->values()
                ->all();

            $evidenceTypes = collect($data['evidence_types'] ?? [])
                ->filter()
                ->values()
                ->all();

            $report = SafeReport::create([
                'ticket_code' => $this->generateTicketCode($branch->name),
                'pin_hash' => Hash::make($plainPin),
                'qr_channel_id' => $channel?->id,
                'branch_id' => $branchId,
                'organization_id' => $primaryOrganizationId ?: null,
                'is_anonymous' => $isAnonymous,
                'reporter_status' => $data['reporter_status'],
                'reporter_status_other' => ($data['reporter_status'] === 'other') ? ($data['reporter_status_other'] ?? null) : null,
                // Strictly discard identity fields when anonymous mode is selected
                'reporter_name' => $isAnonymous ? null : ($data['reporter_name'] ?? null),
                'reporter_contact' => $isAnonymous ? null : ($data['reporter_contact'] ?? null),
                'incident_at' => $data['incident_at'],
                'location_type' => $data['location_type'],
                'location_detail' => $data['location_detail'] ?? null,
                'has_urgent_injury' => (bool) ($data['has_urgent_injury'] ?? false),
                'impacted_initial' => $data['impacted_initial'],
                'impacted_class' => $data['impacted_class'] ?? null,
                'reported_name' => $data['reported_name'],
                'reported_type' => $data['reported_type'],
                'reported_detail' => $data['reported_detail'] ?? null,
                'witnesses' => $witnesses ?: null,
                'has_conflict_of_interest' => $hasConflict,
                'chronology' => $data['chronology'],
                'evidence_types' => $evidenceTypes ?: null,
                'current_stage' => 1,
                'status' => 'submitted',
            ]);

            if ($organizationIds->isNotEmpty()) {
                $report->organizations()->sync($organizationIds->all());
            }

            $driveLinks = collect($evidences)
                ->merge($data['evidence_links'] ?? [])
                ->filter(fn ($item) => is_string($item) && trim($item) !== '')
                ->map(fn ($item) => trim((string) $item))
                ->unique()
                ->values();

            foreach ($driveLinks as $index => $driveUrl) {
                SafeReportEvidence::create([
                    'safe_report_id' => $report->id,
                    'disk' => 'external',
                    'evidence_url' => $driveUrl,
                    'file_path' => null,
                    'original_name' => 'Google Drive Evidence #' . ($index + 1),
                    'mime_type' => 'text/uri-list',
                    'file_size' => 0,
                ]);
            }

            foreach ($evidences as $file) {
                if (!$file instanceof UploadedFile || !$file->isValid()) {
                    continue;
                }

                $storedPath = $file->store('private/safe_evidence/' . $report->id, 'local');
                SafeReportEvidence::create([
                    'safe_report_id' => $report->id,
                    'disk' => 'local',
                    'evidence_url' => null,
                    'file_path' => $storedPath,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getClientMimeType(),
                    'file_size' => (int) $file->getSize(),
                ]);
            }

            // Note: user_id is always null on submit to preserve anonymity
            $this->recordCaseLog($report, null, 'report_submitted', 'Report submitted via public S.A.F.E. channel.');

            return $report->load(['branch', 'organization', 'organizations', 'evidences']);
        });

        $this->notifyAssignedPics($report);

        return [
            'report' => $report,
            'plain_pin' => $plainPin,
        ];
    }

    public function resolveNotificationRecipients(SafeReport $report): Collection
    {
        $baseQuery = SafeDivisionPic::with('user')
            ->where('is_active', true)
            ->where('notify_email', true)
            ->whereHas('user', fn (Builder $q) => $q->whereNotNull('email'));

        $organizationIds = $report->relationLoaded('organizations')
            ? $report->organizations->pluck('id')->filter()->values()
            : $report->organizations()->pluck('organizations.id')->filter()->values();

        if ($organizationIds->isEmpty() && $report->organization_id) {
            $organizationIds = collect([(int) $report->organization_id]);
        }

        // Exact Branch + All involved Division PICs (or branch-wide PICs when organization_id is null)
        $branchDivisionPics = (clone $baseQuery)
            ->where('branch_id', $report->branch_id)
            ->where(function (Builder $query) use ($organizationIds) {
                $query->whereNull('organization_id');
                if ($organizationIds->isNotEmpty()) {
                    $query->orWhereIn('organization_id', $organizationIds->all());
                }
            })
            ->whereIn('role_type', [
                SafeDivisionPic::ROLE_MAIN_PIC,
                SafeDivisionPic::ROLE_CASE_COORDINATOR,
            ])
            ->get();

        // Fallback: if no specific organization match was found, notify active branch PICs
        if ($branchDivisionPics->isEmpty()) {
            $branchDivisionPics = (clone $baseQuery)
                ->where('branch_id', $report->branch_id)
                ->whereIn('role_type', [
                    SafeDivisionPic::ROLE_MAIN_PIC,
                    SafeDivisionPic::ROLE_CASE_COORDINATOR,
                ])
                ->get();
        }

        // Conflict-of-interest or urgent injury automatically escalates to escalation PICs
        if ($report->has_conflict_of_interest || $report->has_urgent_injury) {
            $escalationPics = (clone $baseQuery)
                ->where('role_type', SafeDivisionPic::ROLE_ESCALATION)
                ->where(function (Builder $query) use ($report) {
                    $query->where('branch_id', $report->branch_id)
                        ->orWhereNull('organization_id');
                })
                ->get();

            $branchDivisionPics = $branchDivisionPics->merge($escalationPics);
        }

        return $branchDivisionPics->unique('user_id')->values();
    }

    public function visibleReportsQuery(User $user): Builder
    {
        $query = SafeReport::query();

        if ($user->isSafeAdministrator() || $user->isSafeEscalationPic()) {
            return $query;
        }

        $assignments = $user->safeDivisionPics()
            ->where('is_active', true)
            ->get(['branch_id', 'organization_id']);

        if ($assignments->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $outer) use ($assignments) {
            foreach ($assignments as $assignment) {
                $outer->orWhere(function (Builder $scope) use ($assignment) {
                    $scope->where('branch_id', $assignment->branch_id);
                    if ($assignment->organization_id !== null) {
                        $orgId = (int) $assignment->organization_id;
                        $scope->where(function (Builder $orgMatch) use ($orgId) {
                            $orgMatch->where('organization_id', $orgId)
                                ->orWhereHas('organizations', fn (Builder $piv) => $piv->where('organizations.id', $orgId));
                        });
                    }
                });
            }
        });
    }

    public function canViewReport(User $user, SafeReport $report): bool
    {
        if ($user->isSafeAdministrator() || $user->isSafeEscalationPic()) {
            return true;
        }

        $reportOrgIds = $report->relationLoaded('organizations')
            ? $report->organizations->pluck('id')->all()
            : $report->organizations()->pluck('organizations.id')->all();
        if ($report->organization_id && !in_array((int) $report->organization_id, $reportOrgIds, true)) {
            $reportOrgIds[] = (int) $report->organization_id;
        }

        return $user->safeDivisionPics()
            ->where('is_active', true)
            ->where('branch_id', $report->branch_id)
            ->where(function (Builder $query) use ($reportOrgIds) {
                $query->whereNull('organization_id');
                if (!empty($reportOrgIds)) {
                    $query->orWhereIn('organization_id', $reportOrgIds);
                }
            })
            ->exists();
    }

    public function canManagePicAssignment(User $user, int $branchId, ?int $organizationId, string $roleType): bool
    {
        if ($user->isSafeAdministrator()) {
            return true;
        }

        if ($roleType !== SafeDivisionPic::ROLE_CASE_COORDINATOR) {
            return false;
        }

        return $user->safeDivisionPics()
            ->where('is_active', true)
            ->where('role_type', SafeDivisionPic::ROLE_MAIN_PIC)
            ->where('branch_id', $branchId)
            ->where(function (Builder $query) use ($organizationId) {
                $query->whereNull('organization_id');
                if ($organizationId !== null) {
                    $query->orWhere('organization_id', $organizationId);
                }
            })
            ->exists();
    }

    public function canManageQrChannel(User $user, int $branchId, ?int $organizationId): bool
    {
        if ($user->isSafeAdministrator() || $user->isSafeEscalationPic()) {
            return true;
        }

        return $user->safeDivisionPics()
            ->where('is_active', true)
            ->where('branch_id', $branchId)
            ->where(function (Builder $query) use ($organizationId) {
                $query->whereNull('organization_id');
                if ($organizationId !== null) {
                    $query->orWhere('organization_id', $organizationId);
                }
            })
            ->exists();
    }

    public function recordCaseLog(SafeReport $report, ?User $user, string $action, ?string $notes = null): SafeCaseLog
    {
        return SafeCaseLog::create([
            'safe_report_id' => $report->id,
            'user_id' => $user?->id,
            'action' => $action,
            'notes' => $notes,
        ]);
    }

    protected function notifyAssignedPics(SafeReport $report): void
    {
        if (!class_exists(SafeReportSubmittedMail::class)) {
            return;
        }

        $recipients = $this->resolveNotificationRecipients($report);

        foreach ($recipients as $pic) {
            $email = $pic->user?->email;
            if (!$email) {
                continue;
            }

            try {
                Mail::to($email)->send(new SafeReportSubmittedMail($report, $pic));
            } catch (\Throwable $e) {
                Log::warning('Failed to send SAFE notification email', [
                    'report_id' => $report->id,
                    'pic_user_id' => $pic->user_id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    protected function generateTicketCode(string $branchName): string
    {
        $prefix = $this->branchPrefix($branchName);
        $ym = now()->format('ym');

        do {
            $suffix = strtoupper(Str::random(4));
            $code = sprintf('SAFE-%s-%s-%s', $prefix, $ym, $suffix);
        } while (SafeReport::where('ticket_code', $code)->exists());

        return $code;
    }

    protected function branchPrefix(string $branchName): string
    {
        $clean = strtoupper(preg_replace('/\bMHIS\b/i', '', $branchName) ?? $branchName);
        $letters = preg_replace('/[^A-Z]/', '', $clean) ?: 'MHIS';

        return substr($letters, 0, 3);
    }
}
