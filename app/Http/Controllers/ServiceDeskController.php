<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\ServiceCategory;
use App\Models\ServiceDepartment;
use App\Models\ServiceDepartmentMember;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestAttachment;
use App\Models\Employee;
use App\Models\ServiceRoutingRule;
use App\Services\ServiceDeskService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class ServiceDeskController extends Controller
{
    public function __construct(private readonly ServiceDeskService $serviceDesk)
    {
    }

    public function index()
    {
        return view('service-desk.index', [
            'title' => 'Service Desk - My Requests',
            'requests' => $this->serviceDesk->myRequestsQuery(request()->user())->paginate(15),
        ]);
    }

    public function apiDocumentation()
    {
        return response()->view('service-desk.api-docs')
            ->header('Cache-Control', 'private, no-store');
    }

    public function apiSpecification()
    {
        $specification = json_decode(
            file_get_contents(base_path('service-desk-mobile.openapi.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        $specification['servers'] = [['url' => url('/')]];

        return response()->json($specification)->header('Cache-Control', 'private, no-store');
    }

    public function create()
    {
        return view('service-desk.create', [
            'title' => 'Service Desk - New Request',
            'categories' => $this->serviceDesk->categories(),
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'defaultBranchId' => request()->user()?->employee?->employment?->branch_id,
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
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);
        $data['requested_priority'] = 'medium';

        $serviceRequest = $this->serviceDesk->createEmployeeRequest(
            $request->user(),
            $data,
            $request->file('attachments', [])
        );

        return redirect()->route('service-desk.requests.show', $serviceRequest)
            ->with('success', 'Request submitted successfully.');
    }

    public function show(ServiceRequest $serviceRequest)
    {
        $user = request()->user();
        abort_unless($this->serviceDesk->canView($user, $serviceRequest), 403);

        $isStaff = $this->serviceDesk->canManage($user, $serviceRequest);
        $serviceRequest->load([
            'category',
            'subcategory',
            'department',
            'assignedUser',
            'assignedUsers',
            'branch',
            'attachments',
            'comments' => fn ($query) => $isStaff ? $query->latest() : $query->where('is_internal', false)->latest(),
            'histories' => fn ($query) => $isStaff
                ? $query->latest()
                : $query->whereIn('event', ['request_created', 'status_changed', 'transferred', 'priority_changed'])->latest(),
            'assignments' => fn ($query) => $isStaff ? $query->latest() : $query->whereNotNull('to_department_id')->latest(),
        ]);

        return view('service-desk.show', [
            'title' => 'Service Desk - ' . $serviceRequest->ticket_number,
            'serviceRequest' => $serviceRequest,
            'isStaff' => $isStaff,
            'departments' => ServiceDepartment::query()->where('is_active', true)->orderBy('name')->get(),
            'departmentMembers' => ServiceDepartmentMember::query()
                ->with(['user:id,name', 'department:id,name'])
                ->where('is_active', true)
                ->get(),
        ]);
    }

    public function inbox()
    {
        return view('service-desk.inbox', [
            'title' => 'Service Desk - Staff Inbox',
            'requests' => $this->serviceDesk->inboxQuery(request()->user())->paginate(20),
        ]);
    }

    public function settings()
    {
        $data = $this->serviceDesk->settingsData(request()->user());
        $data['departmentsForForm'] = ServiceDepartment::query()->where('is_active', true)->orderBy('name')->get();
        $data['branches'] = Branch::query()->where('is_active', true)->orderBy('name')->get();
        $data['organizations'] = \App\Models\Organization::query()->orderBy('name')->get();
        $data['employees'] = Employee::query()
            ->where('is_active', true)
            ->whereHas('user')
            ->with([
                'user:id,name,email',
                'employment.organization:id,name',
                'employment.branch:id,name',
            ])
            ->get()
            ->filter(fn ($employee) => $employee->user)
            ->sortBy(fn ($employee) => $employee->user->name)
            ->values();

        return view('service-desk.settings', array_merge($data, [
            'title' => 'Service Desk - Settings',
        ]));
    }

    public function storeDepartment(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:40', 'alpha_dash', 'unique:service_departments,code'],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', 'distinct', Rule::exists('employees', 'user_id')->where('is_active', true)],
        ]);
        $members = collect($data['user_ids'] ?? [])
            ->map(fn ($userId) => ['user_id' => $userId])
            ->all();
        $this->serviceDesk->createDepartmentWithMembers($request->user(), $data, $members);

        return back()->with('success', 'Department and staff added successfully.');
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'allow_parent' => ['nullable', 'boolean'],
            'allow_employee' => ['nullable', 'boolean'],
        ]);
        $this->serviceDesk->createCategory($request->user(), $data);

        return back()->with('success', 'Category created successfully.');
    }

    public function updateCategory(Request $request, ServiceCategory $category)
    {
        $data = $request->validate([
            'order' => ['required', 'integer', 'min:0', 'max:65535'],
            'allow_parent' => ['nullable', 'boolean'],
            'allow_employee' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $this->serviceDesk->updateCategory($request->user(), $category, $data);

        return back()->with('success', 'Category settings updated.');
    }

    public function storeSubcategory(Request $request)
    {
        $data = $request->validate([
            'service_category_id' => ['required', 'integer', 'exists:service_categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ]);
        $this->serviceDesk->createSubcategory($request->user(), $data);

        return back()->with('success', 'Subcategory created successfully.');
    }

    public function storeRoutingRule(Request $request)
    {
        $data = $request->validate([
            'service_subcategory_ids' => ['required', 'array', 'min:1'],
            'service_subcategory_ids.*' => ['required', 'integer', 'distinct', 'exists:service_subcategories,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'organization_id' => ['nullable', 'integer', 'exists:organizations,id'],
            'service_department_id' => ['required', 'integer', 'exists:service_departments,id'],
        ]);
        $this->serviceDesk->saveRoutingRules($request->user(), $data);

        return back()->with('success', 'Routing rules saved successfully.');
    }

    public function deleteRoutingRule(Request $request, ServiceRoutingRule $rule)
    {
        $this->serviceDesk->deleteRoutingRule($request->user(), $rule);

        return back()->with('success', 'Routing rule deleted.');
    }

    public function saveDepartmentMembers(Request $request, ServiceDepartment $department)
    {
        $data = $request->validate([
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', 'distinct', Rule::exists('employees', 'user_id')->where('is_active', true)],
        ]);
        $this->serviceDesk->syncDepartmentMembers(
            $request->user(),
            $department,
            collect($data['user_ids'] ?? [])->map(fn ($id) => ['user_id' => $id])->all()
        );

        return back()->with('success', 'Department members updated successfully.');
    }

    public function updateStatus(Request $request, ServiceRequest $serviceRequest)
    {
        $data = $request->validate([
            'status' => ['required', 'in:' . implode(',', array_keys(ServiceRequest::STATUSES))],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->serviceDesk->changeStatus($serviceRequest, $request->user(), $data['status'], $data['note'] ?? null);

        return back()->with('success', 'Request status updated.');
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
            $serviceRequest = $this->serviceDesk->assign($serviceRequest, $request->user(), $departmentId, $userIds, $data['reason'] ?? null);
        } else {
            $request->validate(['reason' => ['required', 'string', 'max:2000']]);
            $serviceRequest = $this->serviceDesk->transfer($serviceRequest, $request->user(), $departmentId, $userIds, $data['reason']);
        }

        $destination = $this->serviceDesk->canView($request->user(), $serviceRequest)
            ? redirect()->route('service-desk.requests.show', $serviceRequest)
            : redirect()->route('service-desk.inbox');

        return $destination->with('success', 'Request assigned or transferred successfully.');
    }

    public function verifyPriority(Request $request, ServiceRequest $serviceRequest)
    {
        $data = $request->validate(['priority' => ['required', 'in:' . implode(',', array_keys(ServiceRequest::PRIORITIES))]]);
        $this->serviceDesk->verifyPriority($serviceRequest, $request->user(), $data['priority']);

        return back()->with('success', 'Request priority updated.');
    }

    public function comment(Request $request, ServiceRequest $serviceRequest)
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'is_internal' => ['nullable', 'boolean'],
        ]);

        abort_unless($this->serviceDesk->canManage($request->user(), $serviceRequest), 403);
        $this->serviceDesk->addStaffComment(
            $serviceRequest,
            $request->user(),
            $data['body'],
            (bool) ($data['is_internal'] ?? false)
        );

        return back()->with('success', 'Message added successfully.');
    }

    public function downloadAttachment(ServiceRequest $serviceRequest, ServiceRequestAttachment $attachment)
    {
        abort_unless($this->serviceDesk->canView(request()->user(), $serviceRequest), 403);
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

    public function parentForm()
    {
        return view('service-desk.public-form', [
            'categories' => $this->serviceDesk->categories('parent'),
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function parentStore(Request $request)
    {
        $data = $request->validate([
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

        return redirect()->route('service-desk.parent.submitted', ['token' => $result['tracking_token']]);
    }

    public function parentSubmitted(string $token)
    {
        $serviceRequest = $this->serviceDesk->publicTracking($token);
        abort_unless($serviceRequest, 404);

        return view('service-desk.public-submitted', compact('serviceRequest', 'token'));
    }

    public function parentTrackForm()
    {
        return view('service-desk.public-track-form');
    }

    public function parentTrack(Request $request)
    {
        $data = $request->validate(['tracking_token' => ['required', 'string', 'min:40', 'max:80']]);
        abort_unless($this->serviceDesk->publicTracking($data['tracking_token']), 404);

        return redirect()->route('service-desk.parent.track', ['token' => $data['tracking_token']]);
    }

    public function parentTrackShow(string $token)
    {
        $serviceRequest = $this->serviceDesk->publicTracking($token);
        abort_unless($serviceRequest, 404);

        return view('service-desk.public-track', compact('serviceRequest', 'token'));
    }

    public function parentComment(Request $request, string $token)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $this->serviceDesk->addParentComment($token, $data['body']);

        return redirect()->route('service-desk.parent.track', ['token' => $token])
            ->with('success', 'Message sent successfully.');
    }
}
