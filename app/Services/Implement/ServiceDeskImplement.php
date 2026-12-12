<?php

namespace App\Services\Implement;

use App\Models\ServiceCategory;
use App\Models\ServiceDepartment;
use App\Models\ServiceDepartmentMember;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestAssignment;
use App\Models\ServiceRequestComment;
use App\Models\ServiceRequestHistory;
use App\Models\ServiceRoutingRule;
use App\Models\User;
use App\Services\ServiceDeskService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ServiceDeskImplement implements ServiceDeskService
{
    public function categories(string $requesterType = 'employee'): Collection
    {
        $query = ServiceCategory::query()
            ->where('is_active', true)
            ->with('parent')
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($requesterType === 'parent') {
            $query->where('allow_parent', true);
        } elseif ($requesterType === 'employee') {
            $query->where('allow_employee', true);
        }

        return $query->get();
    }

    public function settingsData(User $actor): array
    {
        abort_unless($this->isAdministrator($actor), 403);

        return [
            'departments' => ServiceDepartment::query()
                ->with([
                    'members.user:id,name,email',
                    'members.user.employee.employment.organization:id,name',
                    'members.user.employee.employment.branch:id,name',
                ])
                ->orderBy('name')
                ->get(),
            'categories' => ServiceCategory::query()->with(['parent', 'defaultDepartment'])->orderBy('sort_order')->orderBy('name')->get(),
            'routingRules' => ServiceRoutingRule::query()
                ->with(['category:id,name', 'department:id,name', 'branch:id,name', 'organization:id,name'])
                ->latest()
                ->get(),
        ];
    }

    public function createDepartment(User $actor, array $data): ServiceDepartment
    {
        abort_unless($this->isAdministrator($actor), 403);

        return ServiceDepartment::create([
            'name' => $data['name'],
            'code' => Str::upper($data['code']),
            'is_active' => true,
        ]);
    }

    public function createDepartmentWithMembers(User $actor, array $data, array $members): ServiceDepartment
    {
        abort_unless($this->isAdministrator($actor), 403);

        return DB::transaction(function () use ($data, $members) {
            $department = ServiceDepartment::create([
                'name' => $data['name'],
                'code' => Str::upper($data['code']),
                'is_active' => true,
            ]);

            foreach ($members as $member) {
                $department->members()->create([
                    'user_id' => (int) $member['user_id'],
                    'role' => 'staff',
                    'is_active' => true,
                ]);
            }

            return $department->load('members.user');
        });
    }

    public function createCategory(User $actor, array $data): ServiceCategory
    {
        abort_unless($this->isAdministrator($actor), 403);

        return DB::transaction(function () use ($actor, $data) {
            $category = ServiceCategory::create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'default_department_id' => $data['default_department_id'] ?? null,
                'parent_id' => $data['parent_id'] ?? null,
                'allow_parent' => (bool) ($data['allow_parent'] ?? false),
                'allow_employee' => (bool) ($data['allow_employee'] ?? true),
                'is_active' => true,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            if (!empty($data['route_department_id'])) {
                $this->saveRoutingRule($actor, [
                    'service_category_id' => $category->id,
                    'branch_id' => $data['route_branch_id'] ?? null,
                    'organization_id' => $data['route_organization_id'] ?? null,
                    'service_department_id' => $data['route_department_id'],
                ]);
            }

            return $category->load(['parent', 'defaultDepartment']);
        });
    }

    public function updateCategory(User $actor, ServiceCategory $category, array $data): ServiceCategory
    {
        abort_unless($this->isAdministrator($actor), 403);
        $category->update([
            'default_department_id' => $data['default_department_id'] ?? null,
            'allow_parent' => (bool) ($data['allow_parent'] ?? false),
            'allow_employee' => (bool) ($data['allow_employee'] ?? false),
            'is_active' => (bool) ($data['is_active'] ?? false),
            'sort_order' => (int) ($data['sort_order'] ?? $category->sort_order),
        ]);

        return $category->fresh();
    }

    public function saveRoutingRule(User $actor, array $data, ?ServiceRoutingRule $rule = null): ServiceRoutingRule
    {
        abort_unless($this->isAdministrator($actor), 403);
        $attributes = [
            'service_category_id' => (int) $data['service_category_id'],
            'branch_id' => $data['branch_id'] ?? null,
            'organization_id' => $data['organization_id'] ?? null,
        ];
        $values = ['service_department_id' => (int) $data['service_department_id']];

        if ($rule) {
            $rule->update(array_merge($attributes, $values));

            return $rule->fresh(['category', 'department', 'branch', 'organization']);
        }

        return ServiceRoutingRule::updateOrCreate($attributes, $values);
    }

    public function deleteRoutingRule(User $actor, ServiceRoutingRule $rule): void
    {
        abort_unless($this->isAdministrator($actor), 403);
        $rule->delete();
    }

    public function syncDepartmentMembers(User $actor, ServiceDepartment $department, array $members): void
    {
        abort_unless($this->isAdministrator($actor), 403);

        DB::transaction(function () use ($department, $members) {
            $department->members()->delete();
            foreach ($members as $member) {
                ServiceDepartmentMember::create([
                    'service_department_id' => $department->id,
                    'user_id' => (int) $member['user_id'],
                    'role' => 'staff',
                    'is_active' => true,
                ]);
            }
        });
    }

    public function createEmployeeRequest(User $user, array $data, array $attachments = []): ServiceRequest
    {
        $employee = $user->employee;
        abort_unless($employee && (bool) $employee->is_active, 403, 'An active employee profile is required.');

        $category = ServiceCategory::query()
            ->where('is_active', true)
            ->where('allow_employee', true)
            ->findOrFail((int) $data['service_category_id']);

        $branchId = $employee->employment?->branch_id;
        $organizationId = $employee->employment?->organization_id;

        $storedPaths = [];

        try {
            return DB::transaction(function () use ($user, $employee, $category, $branchId, $organizationId, $data, $attachments, &$storedPaths) {
                $serviceRequest = $this->createRequest([
                    'requester_type' => 'employee',
                    'requester_user_id' => $user->id,
                    'requester_employee_id' => $employee->id,
                    'requester_name' => $user->name,
                    'requester_email' => $user->email,
                    'branch_id' => $branchId,
                    'organization_id' => $organizationId,
                    'service_category_id' => $category->id,
                    'subject' => $data['subject'],
                    'description' => $data['description'],
                    'location_label' => $data['location_label'] ?? null,
                    'requested_priority' => $data['requested_priority'],
                    'priority' => $data['requested_priority'],
                ], $user);

                $this->storeAttachments($serviceRequest, $attachments, $storedPaths);

                return $serviceRequest->load('attachments');
            });
        } catch (\Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }
    }

    public function createParentRequest(array $data): array
    {
        $category = ServiceCategory::query()
            ->where('is_active', true)
            ->where('allow_parent', true)
            ->findOrFail((int) $data['service_category_id']);
        $trackingToken = Str::random(48);

        $request = $this->createRequest([
            'requester_type' => 'parent',
            'portal_username' => $data['portal_username'] ?? null,
            'requester_name' => $data['requester_name'],
            'requester_email' => $data['requester_email'] ?? null,
            'requester_phone' => $data['requester_phone'] ?? null,
            'student_name' => $data['student_name'] ?? null,
            'student_class' => $data['student_class'] ?? null,
            'branch_id' => (int) $data['branch_id'],
            'service_category_id' => $category->id,
            'subject' => $data['subject'],
            'description' => $data['description'],
            'location_label' => $data['location_label'] ?? null,
            'requested_priority' => 'medium',
            'priority' => 'medium',
            'tracking_token_hash' => hash('sha256', $trackingToken),
        ]);

        return ['request' => $request, 'tracking_token' => $trackingToken];
    }

    public function myRequestsQuery(User $user): Builder
    {
        return ServiceRequest::query()
            ->with(['category', 'department'])
            ->where('requester_user_id', $user->id)
            ->latest();
    }

    public function inboxQuery(User $user): Builder
    {
        $query = ServiceRequest::query()
            ->with(['category', 'department', 'assignedUser', 'assignedUsers', 'requester'])
            ->whereIn('status', ['open', 'in_progress', 'on_hold', 'reopened'])
            ->orderByRaw("CASE priority WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")
            ->orderBy('created_at');

        if ($this->isAdministrator($user)) {
            return $query;
        }

        $departmentIds = ServiceDepartmentMember::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->pluck('service_department_id');

        abort_if($departmentIds->isEmpty(), 403, 'You are not assigned to a Service Desk department.');

        return $query->whereIn('service_department_id', $departmentIds);
    }

    public function canView(User $user, ServiceRequest $serviceRequest): bool
    {
        return (int) $serviceRequest->requester_user_id === (int) $user->id
            || $this->canManage($user, $serviceRequest);
    }

    public function canManage(User $user, ServiceRequest $serviceRequest): bool
    {
        if ($this->isAdministrator($user)) {
            return true;
        }

        return $serviceRequest->service_department_id !== null
            && ServiceDepartmentMember::query()
                ->where('user_id', $user->id)
                ->where('service_department_id', $serviceRequest->service_department_id)
                ->where('is_active', true)
                ->exists();
    }

    public function assign(ServiceRequest $serviceRequest, User $actor, ?int $departmentId, array $userIds, ?string $reason = null): ServiceRequest
    {
        abort_unless($this->canManage($actor, $serviceRequest), 403);
        $userIds = array_values(array_unique(array_map('intval', $userIds)));
        $this->validateAssignment($departmentId, $userIds);

        return DB::transaction(function () use ($serviceRequest, $actor, $departmentId, $userIds, $reason) {
            $oldDepartmentId = $serviceRequest->service_department_id;
            $oldUserId = $serviceRequest->assigned_user_id;

            $serviceRequest->update([
                'service_department_id' => $departmentId,
                'assigned_user_id' => $userIds[0] ?? null,
            ]);
            $serviceRequest->assignedUsers()->sync($userIds);

            ServiceRequestAssignment::create([
                'service_request_id' => $serviceRequest->id,
                'from_department_id' => $oldDepartmentId,
                'to_department_id' => $departmentId,
                'from_user_id' => $oldUserId,
                'to_user_id' => $userIds[0] ?? null,
                'assigned_by' => $actor->id,
                'reason' => $reason,
            ]);

            $this->recordHistory(
                $serviceRequest,
                $actor,
                'assigned',
                $this->departmentName($oldDepartmentId),
                $this->departmentName($departmentId),
                $reason
            );

            return $serviceRequest->fresh(['category', 'department', 'assignedUser', 'assignedUsers']);
        });
    }

    public function transfer(ServiceRequest $serviceRequest, User $actor, int $departmentId, array $userIds, string $reason): ServiceRequest
    {
        abort_unless($this->canManage($actor, $serviceRequest), 403);
        abort_if((int) $serviceRequest->service_department_id === $departmentId, 422, 'Choose a different destination department.');
        $userIds = array_values(array_unique(array_map('intval', $userIds)));
        $this->validateAssignment($departmentId, $userIds);

        return DB::transaction(function () use ($serviceRequest, $actor, $departmentId, $userIds, $reason) {
            $oldDepartmentId = $serviceRequest->service_department_id;
            $oldUserId = $serviceRequest->assigned_user_id;
            $serviceRequest->update([
                'service_department_id' => $departmentId,
                'assigned_user_id' => $userIds[0] ?? null,
            ]);
            $serviceRequest->assignedUsers()->sync($userIds);

            ServiceRequestAssignment::create([
                'service_request_id' => $serviceRequest->id,
                'from_department_id' => $oldDepartmentId,
                'to_department_id' => $departmentId,
                'from_user_id' => $oldUserId,
                'to_user_id' => $userIds[0] ?? null,
                'assigned_by' => $actor->id,
                'reason' => $reason,
            ]);
            $this->recordHistory(
                $serviceRequest,
                $actor,
                'transferred',
                $this->departmentName($oldDepartmentId),
                $this->departmentName($departmentId),
                $reason
            );

            return $serviceRequest->fresh(['category', 'department', 'assignedUser', 'assignedUsers']);
        });
    }

    public function changeStatus(ServiceRequest $serviceRequest, User $actor, string $status, ?string $note = null): ServiceRequest
    {
        abort_unless($this->canManage($actor, $serviceRequest), 403);
        abort_unless(array_key_exists($status, ServiceRequest::STATUSES), 422, 'Invalid request status.');

        return DB::transaction(function () use ($serviceRequest, $actor, $status, $note) {
            $previous = $serviceRequest->status;
            $serviceRequest->update([
                'status' => $status,
                'resolved_at' => $status === 'resolved' ? now() : ($status === 'reopened' ? null : $serviceRequest->resolved_at),
                'closed_at' => $status === 'closed' ? now() : ($status === 'reopened' ? null : $serviceRequest->closed_at),
            ]);
            $this->recordHistory($serviceRequest, $actor, 'status_changed', $previous, $status, $note);

            return $serviceRequest->fresh(['category', 'department', 'assignedUser', 'assignedUsers']);
        });
    }

    public function verifyPriority(ServiceRequest $serviceRequest, User $actor, string $priority): ServiceRequest
    {
        abort_unless($this->canManage($actor, $serviceRequest), 403);
        abort_unless(array_key_exists($priority, ServiceRequest::PRIORITIES), 422, 'Invalid priority.');

        $previous = $serviceRequest->priority;
        $serviceRequest->update(['priority' => $priority, 'priority_verified' => true]);
        $this->recordHistory($serviceRequest, $actor, 'priority_changed', $previous, $priority);

        return $serviceRequest->fresh(['category', 'department', 'assignedUser', 'assignedUsers']);
    }

    public function addStaffComment(ServiceRequest $serviceRequest, User $actor, string $body, bool $isInternal): void
    {
        abort_unless($this->canManage($actor, $serviceRequest), 403);

        ServiceRequestComment::create([
            'service_request_id' => $serviceRequest->id,
            'user_id' => $actor->id,
            'author_type' => 'employee',
            'author_name' => $actor->name,
            'is_internal' => $isInternal,
            'body' => $body,
        ]);
        $this->recordHistory($serviceRequest, $actor, $isInternal ? 'internal_note_added' : 'reply_added');
    }

    public function addParentComment(string $trackingToken, string $body): ServiceRequest
    {
        $serviceRequest = $this->findByTrackingToken($trackingToken);
        abort_unless($serviceRequest, 404);
        abort_if(in_array($serviceRequest->status, ['closed', 'cancelled'], true), 422, 'This request is no longer accepting replies.');

        ServiceRequestComment::create([
            'service_request_id' => $serviceRequest->id,
            'author_type' => 'parent',
            'author_name' => $serviceRequest->requester_name,
            'is_internal' => false,
            'body' => $body,
        ]);
        $this->recordHistory($serviceRequest, null, 'reply_added');

        return $this->publicTracking($trackingToken);
    }

    public function publicTracking(string $trackingToken): ?ServiceRequest
    {
        $request = $this->findByTrackingToken($trackingToken);
        if (!$request) {
            return null;
        }

        return $request->load([
            'category:id,name',
            'department:id,name',
            'comments' => fn ($query) => $query->select('id', 'service_request_id', 'author_type', 'author_name', 'body', 'created_at')
                ->where('is_internal', false)
                ->latest(),
            'histories' => fn ($query) => $query->select('id', 'service_request_id', 'event', 'from_value', 'to_value', 'created_at')
                ->whereIn('event', ['status_changed', 'transferred', 'priority_changed'])
                ->latest(),
        ])->makeHidden(['requester_name', 'requester_email', 'requester_phone', 'student_name', 'student_class']);
    }

    public function parentRequestsByTokens(string $portalUsername, array $trackingTokens): Collection
    {
        return ServiceRequest::query()
            ->where('requester_type', 'parent')
            ->where('portal_username', $portalUsername)
            ->whereIn('tracking_token_hash', array_map(fn ($token) => hash('sha256', $token), $trackingTokens))
            ->with(['category:id,name', 'department:id,name'])
            ->latest()
            ->get(['id', 'ticket_number', 'status', 'priority', 'subject', 'service_category_id', 'service_department_id', 'created_at', 'updated_at']);
    }

    private function createRequest(array $data, ?User $actor = null): ServiceRequest
    {
        return DB::transaction(function () use ($data, $actor) {
            $category = ServiceCategory::findOrFail($data['service_category_id']);
            $departmentId = $this->resolveDepartment($category, $data['branch_id'] ?? null, $data['organization_id'] ?? null);
            $request = ServiceRequest::create(array_merge($data, [
                'service_department_id' => $departmentId,
                'status' => 'open',
            ]));

            $request->update(['ticket_number' => sprintf('SD-%s-%06d', now()->format('Y'), $request->id)]);

            ServiceRequestAssignment::create([
                'service_request_id' => $request->id,
                'to_department_id' => $departmentId,
                'assigned_by' => $actor?->id,
                'reason' => 'Initial routing',
            ]);
            $this->recordHistory($request, $actor, 'request_created', null, $request->ticket_number);

            return $request->fresh(['category', 'department']);
        });
    }

    private function resolveDepartment(ServiceCategory $category, ?int $branchId, ?int $organizationId): ?int
    {
        $rule = DB::table('service_routing_rules')
            ->where('service_category_id', $category->id)
            ->where(function ($query) use ($branchId) {
                $query->whereNull('branch_id');
                if ($branchId) {
                    $query->orWhere('branch_id', $branchId);
                }
            })
            ->where(function ($query) use ($organizationId) {
                $query->whereNull('organization_id');
                if ($organizationId) {
                    $query->orWhere('organization_id', $organizationId);
                }
            })
            ->orderByRaw('(branch_id IS NOT NULL) DESC')
            ->orderByRaw('(organization_id IS NOT NULL) DESC')
            ->first();

        return $rule?->service_department_id
            ?? $category->default_department_id
            ?? ServiceDepartment::query()->where('code', 'GENERAL')->value('id');
    }

    private function validateAssignment(?int $departmentId, array $userIds): void
    {
        if ($departmentId !== null) {
            abort_unless(ServiceDepartment::query()->whereKey($departmentId)->where('is_active', true)->exists(), 422, 'Choose an active department.');
        }

        if ($userIds !== []) {
            $memberCount = $departmentId === null ? 0 : ServiceDepartmentMember::query()
                ->where('service_department_id', $departmentId)
                ->whereIn('user_id', $userIds)
                ->where('is_active', true)
                ->count();

            abort_unless($memberCount === count($userIds), 422, 'Selected people must be active members of this department.');
        }
    }

    private function findByTrackingToken(string $token): ?ServiceRequest
    {
        if (strlen($token) < 40 || strlen($token) > 80) {
            return null;
        }

        return ServiceRequest::query()
            ->where('requester_type', 'parent')
            ->where('tracking_token_hash', hash('sha256', $token))
            ->first();
    }

    private function recordHistory(
        ServiceRequest $request,
        ?User $actor,
        string $event,
        ?string $from = null,
        ?string $to = null,
        ?string $note = null
    ): void {
        ServiceRequestHistory::create([
            'service_request_id' => $request->id,
            'user_id' => $actor?->id,
            'event' => $event,
            'from_value' => $from,
            'to_value' => $to,
            'note' => $note,
        ]);
    }

    /**
     * @param array<int, UploadedFile> $attachments
     * @param array<int, string> $storedPaths
     */
    private function storeAttachments(ServiceRequest $serviceRequest, array $attachments, array &$storedPaths): void
    {
        foreach ($attachments as $file) {
            $path = $file->store('service-desk/requests/' . $serviceRequest->id, 'local');
            if ($path === false) {
                throw new \RuntimeException('Unable to store a Service Desk attachment.');
            }

            $storedPaths[] = $path;
            $serviceRequest->attachments()->create([
                'disk' => 'local',
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'file_size' => $file->getSize(),
            ]);
        }
    }

    private function departmentName(?int $departmentId): ?string
    {
        return $departmentId ? ServiceDepartment::query()->whereKey($departmentId)->value('name') : null;
    }

    private function isAdministrator(User $user): bool
    {
        return $user->hasRole('admin') || $user->roles()->where('roles.id', 1)->exists();
    }
}
