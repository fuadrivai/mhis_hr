<?php

namespace App\Services;

use App\Models\ServiceCategory;
use App\Models\ServiceDepartment;
use App\Models\ServiceRoutingRule;
use App\Models\ServiceRequest;
use App\Models\ServiceSubcategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface ServiceDeskService
{
    public function categories(string $requesterType = 'employee'): Collection;

    public function settingsData(User $actor): array;

    public function createDepartment(User $actor, array $data): ServiceDepartment;

    public function createDepartmentWithMembers(User $actor, array $data, array $members): ServiceDepartment;

    public function createCategory(User $actor, array $data): ServiceCategory;

    public function updateCategory(User $actor, ServiceCategory $category, array $data): ServiceCategory;

    public function createSubcategory(User $actor, array $data): ServiceSubcategory;

    public function saveRoutingRule(User $actor, array $data, ?ServiceRoutingRule $rule = null): ServiceRoutingRule;

    public function saveRoutingRules(User $actor, array $data): void;

    public function deleteRoutingRule(User $actor, ServiceRoutingRule $rule): void;

    public function syncDepartmentMembers(User $actor, ServiceDepartment $department, array $members): void;

    /** @param array<int, \Illuminate\Http\UploadedFile> $attachments */
    public function createEmployeeRequest(User $user, array $data, array $attachments = []): ServiceRequest;

    /** @return array{request: ServiceRequest, tracking_token: string} */
    public function createParentRequest(array $data): array;

    public function myRequestsQuery(User $user): Builder;

    public function inboxQuery(User $user): Builder;

    public function canView(User $user, ServiceRequest $serviceRequest): bool;

    public function canManage(User $user, ServiceRequest $serviceRequest): bool;

    public function assign(ServiceRequest $serviceRequest, User $actor, ?int $departmentId, array $userIds, ?string $reason = null): ServiceRequest;

    public function transfer(ServiceRequest $serviceRequest, User $actor, int $departmentId, array $userIds, string $reason): ServiceRequest;

    public function changeStatus(ServiceRequest $serviceRequest, User $actor, string $status, ?string $note = null): ServiceRequest;

    public function verifyPriority(ServiceRequest $serviceRequest, User $actor, string $priority): ServiceRequest;

    public function addStaffComment(ServiceRequest $serviceRequest, User $actor, string $body, bool $isInternal): void;

    public function addParentComment(string $trackingToken, string $body): ServiceRequest;

    public function publicTracking(string $trackingToken): ?ServiceRequest;

    public function parentRequestsByTokens(string $portalUsername, array $trackingTokens): Collection;
}
