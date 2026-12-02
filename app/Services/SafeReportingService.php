<?php

namespace App\Services;

use App\Models\SafeCaseLog;
use App\Models\SafeDivisionPic;
use App\Models\SafeQrChannel;
use App\Models\SafeReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface SafeReportingService
{
    public function createQrChannel(array $data, ?User $actor = null): SafeQrChannel;

    public function regenerateQrToken(SafeQrChannel $channel): SafeQrChannel;

    public function toggleQrChannel(SafeQrChannel $channel): SafeQrChannel;

    public function assignPic(array $data): SafeDivisionPic;

    public function updatePic(SafeDivisionPic $pic, array $data): SafeDivisionPic;

    public function removePic(SafeDivisionPic $pic): void;

    /**
     * @param  array<int, string|\Illuminate\Http\UploadedFile>  $evidences
     * @return array{report: SafeReport, plain_pin: string}
     */
    public function submitPublicReport(array $data, array $evidences = [], ?SafeQrChannel $channel = null): array;

    public function resolveNotificationRecipients(SafeReport $report): Collection;

    public function visibleReportsQuery(User $user): Builder;

    public function canViewReport(User $user, SafeReport $report): bool;

    public function canManagePicAssignment(User $user, int $branchId, ?int $organizationId, string $roleType): bool;

    public function canManageQrChannel(User $user, int $branchId, ?int $organizationId): bool;

    public function getPublicVisibleOrganizations(?int $branchId = null): Collection;

    /**
     * @param  array<int, int>  $visibleOrganizationIds
     */
    public function updatePublicDivisionVisibility(array $visibleOrganizationIds, ?int $branchId = null): void;

    public function recordCaseLog(SafeReport $report, ?User $user, string $action, ?string $notes = null): SafeCaseLog;
}
