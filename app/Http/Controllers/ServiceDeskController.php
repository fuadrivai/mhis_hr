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
            'title' => 'Service Desk - Request Saya',
            'requests' => $this->serviceDesk->myRequestsQuery(request()->user())->paginate(15),
        ]);
    }

    public function create()
    {
        return view('service-desk.create', [
            'title' => 'Service Desk - Buat Request',
            'categories' => $this->serviceDesk->categories(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'service_category_id' => ['required', 'integer', 'exists:service_categories,id'],
            'subject' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:10000'],
            'location_label' => ['nullable', 'string', 'max:180'],
            'requested_priority' => ['required', 'in:low,medium,high,critical'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        $serviceRequest = $this->serviceDesk->createEmployeeRequest(
            $request->user(),
            $data,
            $request->file('attachments', [])
        );

        return redirect()->route('service-desk.requests.show', $serviceRequest)
            ->with('success', 'Request berhasil dikirim.');
    }

    public function show(ServiceRequest $serviceRequest)
    {
        $user = request()->user();
        abort_unless($this->serviceDesk->canView($user, $serviceRequest), 403);

        $isStaff = $this->serviceDesk->canManage($user, $serviceRequest);
        $serviceRequest->load([
            'category',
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
            'title' => 'Service Desk - Antrean Petugas',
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
            'title' => 'Service Desk - Pengaturan',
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

        return back()->with('success', 'Departemen dan petugas berhasil ditambahkan.');
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'default_department_id' => ['nullable', 'integer', 'exists:service_departments,id'],
            'parent_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'allow_parent' => ['nullable', 'boolean'],
            'route_branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'route_organization_id' => ['nullable', 'integer', 'exists:organizations,id'],
            'route_department_id' => ['nullable', 'integer', 'exists:service_departments,id', 'required_with:route_branch_id,route_organization_id'],
        ]);
        $this->serviceDesk->createCategory($request->user(), $data);

        return back()->with('success', 'Kategori berhasil dibuat.');
    }

    public function updateCategory(Request $request, ServiceCategory $category)
    {
        $data = $request->validate([
            'default_department_id' => ['nullable', 'integer', 'exists:service_departments,id'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'allow_parent' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $this->serviceDesk->updateCategory($request->user(), $category, $data);

        return back()->with('success', 'Pengaturan kategori diperbarui.');
    }

    public function storeRoutingRule(Request $request)
    {
        $data = $request->validate([
            'service_category_id' => ['required', 'integer', 'exists:service_categories,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'organization_id' => ['nullable', 'integer', 'exists:organizations,id'],
            'service_department_id' => ['required', 'integer', 'exists:service_departments,id'],
        ]);
        $this->serviceDesk->saveRoutingRule($request->user(), $data);

        return back()->with('success', 'Aturan routing berhasil disimpan.');
    }

    public function deleteRoutingRule(Request $request, ServiceRoutingRule $rule)
    {
        $this->serviceDesk->deleteRoutingRule($request->user(), $rule);

        return back()->with('success', 'Aturan routing dihapus.');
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

        return back()->with('success', 'Anggota departemen berhasil diperbarui.');
    }

    public function updateStatus(Request $request, ServiceRequest $serviceRequest)
    {
        $data = $request->validate([
            'status' => ['required', 'in:' . implode(',', array_keys(ServiceRequest::STATUSES))],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->serviceDesk->changeStatus($serviceRequest, $request->user(), $data['status'], $data['note'] ?? null);

        return back()->with('success', 'Status request diperbarui.');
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

        return $destination->with('success', 'Request berhasil dialihkan.');
    }

    public function verifyPriority(Request $request, ServiceRequest $serviceRequest)
    {
        $data = $request->validate(['priority' => ['required', 'in:' . implode(',', array_keys(ServiceRequest::PRIORITIES))]]);
        $this->serviceDesk->verifyPriority($serviceRequest, $request->user(), $data['priority']);

        return back()->with('success', 'Prioritas request diperbarui.');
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

        return back()->with('success', 'Pesan berhasil ditambahkan.');
    }

    public function downloadAttachment(ServiceRequest $serviceRequest, ServiceRequestAttachment $attachment)
    {
        abort_unless($this->serviceDesk->canView(request()->user(), $serviceRequest), 403);
        abort_unless((int) $attachment->service_request_id === (int) $serviceRequest->id, 404);

        $storage = Storage::disk($attachment->disk);
        abort_unless($storage->exists($attachment->file_path), 404);

        return response()->file($storage->path($attachment->file_path), [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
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
            ->with('success', 'Pesan berhasil dikirim.');
    }
}
