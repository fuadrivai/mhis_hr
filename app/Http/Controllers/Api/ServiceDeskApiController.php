<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\ServiceRequest;
use App\Models\ServiceDepartment;
use App\Models\ServiceDepartmentMember;
use App\Models\ServiceRequestAttachment;
use App\Services\ServiceDeskService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ServiceDeskApiController extends Controller
{
    public function __construct(private readonly ServiceDeskService $serviceDesk)
    {
    }

    public function categories()
    {
        return response()->json(['data' => $this->serviceDesk->categories()]);
    }

    public function formOptions(Request $request)
    {
        $user = $request->user();
        $employee = $user->employee;
        abort_unless($employee && (bool) $employee->is_active, 403, 'An active employee profile is required.');

        return response()->json(['data' => [
            'categories' => $this->serviceDesk->categories(),
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'default_branch_id' => $employee->employment?->branch_id,
            'can_access_inbox' => $user->canAccessServiceDeskInbox(),
        ]]);
    }

    public function publicCategories()
    {
        return response()->json(['data' => $this->serviceDesk->categories('parent')]);
    }

    public function publicBranches()
    {
        return response()->json([
            'data' => Branch::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function publicStore(Request $request)
    {
        $data = $request->validate([
            'portal_username' => ['nullable', 'string', 'max:150'],
            'requester_name' => ['required', 'string', 'max:150'],
            'requester_email' => ['nullable', 'email', 'max:190', 'required_without:requester_phone'],
            'requester_phone' => ['nullable', 'string', 'max:50', 'required_without:requester_email'],
            'student_name' => ['nullable', 'string', 'max:150'],
            'student_class' => ['nullable', 'string', 'max:100'],
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('is_active', true)],
            'service_category_id' => ['required', 'integer', 'exists:service_categories,id'],
            'service_subcategory_id' => ['required', 'integer', Rule::exists('service_subcategories', 'id')->where('service_category_id', $request->input('service_category_id'))],
            'subject' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:10000'],
            'location_label' => ['nullable', 'string', 'max:180'],
        ]);
        $result = $this->serviceDesk->createParentRequest($data);

        return response()->json([
            'message' => 'Request created. Keep the tracking token safe; it will not be shown again.',
            'data' => [
                'ticket_number' => $result['request']->ticket_number,
                'status' => $result['request']->status,
                'tracking_token' => $result['tracking_token'],
            ],
        ], 201);
    }

    public function publicTrack(string $token)
    {
        $request = $this->serviceDesk->publicTracking($token);
        abort_unless($request, 404);

        return response()->json(['data' => $this->publicData($request)]);
    }

    public function publicLookup(Request $request)
    {
        $data = $request->validate([
            'portal_username' => ['required', 'string', 'max:150'],
            'tracking_tokens' => ['required', 'array', 'min:1', 'max:100'],
            'tracking_tokens.*' => ['required', 'string', 'min:40', 'max:80', 'distinct'],
        ]);

        return response()->json(['data' => $this->serviceDesk->parentRequestsByTokens(
            $data['portal_username'],
            $data['tracking_tokens']
        )]);
    }

    public function publicComment(Request $request, string $token)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $serviceRequest = $this->serviceDesk->addParentComment($token, $data['body']);

        return response()->json(['data' => $this->publicData($serviceRequest)]);
    }

    public function index(Request $request)
    {
        return response()->json($this->serviceDesk->myRequestsQuery($request->user())->paginate(20));
    }

    public function inbox(Request $request)
    {
        return response()->json($this->serviceDesk->inboxQuery($request->user())->paginate(20));
    }

    public function departments(Request $request)
    {
        abort_unless($request->user()->canAccessServiceDeskInbox(), 403);

        return response()->json([
            'data' => ServiceDepartment::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }

    public function departmentMembers(Request $request, ServiceDepartment $department)
    {
        abort_unless($request->user()->canAccessServiceDeskInbox(), 403);

        return response()->json([
            'data' => ServiceDepartmentMember::query()
                ->with('user:id,name')
                ->where('service_department_id', $department->id)
                ->where('is_active', true)
                ->get()
                ->map(fn ($member) => [
                    'user_id' => $member->user_id,
                    'name' => $member->user?->name,
                ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'service_category_id' => ['required', 'integer', 'exists:service_categories,id'],
            'service_subcategory_id' => ['required', 'integer', Rule::exists('service_subcategories', 'id')->where('service_category_id', $request->input('service_category_id'))],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('is_active', true)],
            'subject' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:10000'],
            'location_label' => ['nullable', 'string', 'max:180'],
            'requested_priority' => ['required', 'in:low,medium,high,critical'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);
        $serviceRequest = $this->serviceDesk->createEmployeeRequest(
            $request->user(),
            $data,
            $request->file('attachments', [])
        );

        return response()->json(['data' => $serviceRequest], 201);
    }

    public function show(Request $request, ServiceRequest $serviceRequest)
    {
        abort_unless($this->serviceDesk->canView($request->user(), $serviceRequest), 403);
        $isStaff = $this->serviceDesk->canManage($request->user(), $serviceRequest);
        $serviceRequest->load([
            'category',
            'subcategory',
            'department',
            'assignedUser',
            'assignedUsers',
            'comments' => fn ($query) => $isStaff ? $query->latest() : $query->where('is_internal', false)->latest(),
            'attachments',
            'histories' => fn ($query) => $isStaff
                ? $query->latest()
                : $query->whereIn('event', ['request_created', 'status_changed', 'transferred', 'priority_changed'])->latest(),
        ]);

        if (!$isStaff) {
            $serviceRequest->makeHidden(['tracking_token_hash', 'requester_email', 'requester_phone', 'student_name', 'student_class']);
            $serviceRequest->histories->each(function ($history) {
                $history->makeHidden(['note', 'user_id']);
            });
        } else {
            $serviceRequest->makeHidden(['tracking_token_hash']);
        }

        return response()->json(['data' => $serviceRequest]);
    }

    public function attachment(Request $request, ServiceRequest $serviceRequest, ServiceRequestAttachment $attachment)
    {
        abort_unless($this->serviceDesk->canView($request->user(), $serviceRequest), 403);
        abort_unless((int) $attachment->service_request_id === (int) $serviceRequest->id, 404);

        $storage = Storage::disk($attachment->disk);
        abort_unless($storage->exists($attachment->file_path), 404);

        $headers = [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ];

        return $attachment->mime_type === 'application/pdf'
            ? response()->download($storage->path($attachment->file_path), $attachment->original_name, $headers)
            : response()->file($storage->path($attachment->file_path), $headers);
    }

    public function status(Request $request, ServiceRequest $serviceRequest)
    {
        $data = $request->validate([
            'status' => ['required', 'in:' . implode(',', array_keys(ServiceRequest::STATUSES))],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
        $updated = $this->serviceDesk->changeStatus($serviceRequest, $request->user(), $data['status'], $data['note'] ?? null);

        return response()->json(['data' => $updated]);
    }

    public function priority(Request $request, ServiceRequest $serviceRequest)
    {
        $data = $request->validate(['priority' => ['required', 'in:' . implode(',', array_keys(ServiceRequest::PRIORITIES))]]);
        $updated = $this->serviceDesk->verifyPriority($serviceRequest, $request->user(), $data['priority']);

        return response()->json(['data' => $updated]);
    }

    public function transfer(Request $request, ServiceRequest $serviceRequest)
    {
        $data = $request->validate([
            'service_department_id' => ['required', 'integer', 'exists:service_departments,id'],
            'assigned_user_ids' => ['nullable', 'array'],
            'assigned_user_ids.*' => ['integer', 'distinct', 'exists:users,id'],
            'assigned_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);
        $departmentId = (int) $data['service_department_id'];
        $userIds = isset($data['assigned_user_ids'])
            ? array_map('intval', $data['assigned_user_ids'] ?? [])
            : (isset($data['assigned_user_id']) ? [(int) $data['assigned_user_id']] : []);
        if ((int) $serviceRequest->service_department_id === $departmentId) {
            $updated = $this->serviceDesk->assign($serviceRequest, $request->user(), $departmentId, $userIds, $data['reason'] ?? null);
        } else {
            $request->validate(['reason' => ['required', 'string', 'max:2000']]);
            $updated = $this->serviceDesk->transfer($serviceRequest, $request->user(), $departmentId, $userIds, $data['reason']);
        }

        return response()->json(['data' => $updated]);
    }

    public function comment(Request $request, ServiceRequest $serviceRequest)
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'is_internal' => ['nullable', 'boolean'],
        ]);
        $this->serviceDesk->addStaffComment($serviceRequest, $request->user(), $data['body'], (bool) ($data['is_internal'] ?? false));

        return response()->json(['message' => 'Comment added.']);
    }

    private function publicData(ServiceRequest $request): array
    {
        return [
            'ticket_number' => $request->ticket_number,
            'status' => $request->status,
            'priority' => $request->priority,
            'subject' => $request->subject,
            'description' => $request->description,
            'category' => $request->category?->name,
            'subcategory' => $request->subcategory?->name,
            'department' => $request->department?->name,
            'created_at' => $request->created_at,
            'updated_at' => $request->updated_at,
            'comments' => $request->comments->map(fn ($comment) => [
                'author' => $comment->author_name,
                'message' => $comment->body,
                'created_at' => $comment->created_at,
            ]),
            'history' => $request->histories->map(fn ($history) => [
                'event' => $history->event,
                'from' => $history->from_value,
                'to' => $history->to_value,
                'created_at' => $history->created_at,
            ]),
        ];
    }
}
