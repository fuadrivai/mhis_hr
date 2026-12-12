@extends('layouts.main-layout')

@section('content-class')
    @include('service-desk._styles')
@endsection

@section('content-child')
<div class="col-md-12 sd-page">
    @include('service-desk._navigation')
    <div class="sd-hero"><div><h1>Service Desk Settings</h1><p>Manage service categories, destination departments, and staff handling the inbox.</p></div></div>
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger"><strong>Please review the information:</strong><ul style="margin:6px 0 0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="sd-card">
        <div class="sd-card-head">
            <div><h2><i class="fa fa-sitemap"></i> Departments and staff</h2><span class="sd-muted">Teams that receive and handle requests.</span></div>
            <button type="button" class="btn sd-action" data-toggle="modal" data-target="#service-department-modal" id="add-service-department"><i class="fa fa-plus"></i> Add department</button>
        </div>
        <div class="sd-card-body">
            <div class="table-responsive">
                <table class="table sd-table">
                    <thead><tr><th>Department</th><th>Code</th><th>Staff</th><th>Count</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($departments as $department)
                        @php
                            $departmentMembers = $department->members->map(function ($member) {
                                $employee = $member->user?->employee;
                                $employment = $employee?->employment;

                                return [
                                    'user_id' => $member->user_id,
                                    'name' => $member->user?->name ?? 'Employee unavailable',
                                    'organization' => $employment?->organization?->name ?? 'Organization not set',
                                    'branch' => $employment?->branch?->name ?? 'Branch not set',
                                ];
                            })->values();
                        @endphp
                        <tr>
                            <td><strong>{{ $department->name }}</strong></td>
                            <td><span class="sd-pill">{{ $department->code }}</span></td>
                            <td>
                                @forelse ($departmentMembers as $member)
                                    <div>{{ $member['name'] }} <span class="sd-muted">- {{ $member['organization'] }} - {{ $member['branch'] }}</span></div>
                                @empty
                                    <span class="sd-muted">No staff assigned</span>
                                @endforelse
                            </td>
                            <td>{{ $departmentMembers->count() }}</td>
                            <td class="text-right">
                                <button
                                    type="button"
                                    class="btn btn-default sd-secondary js-manage-department-members"
                                    data-toggle="modal"
                                    data-target="#service-department-modal"
                                    data-name="{{ $department->name }}"
                                    data-url="{{ route('service-desk.settings.members.store', $department) }}"
                                    data-user-ids="{{ $departmentMembers->pluck('user_id')->implode(',') }}"
                                ><i class="fa fa-users"></i> Manage staff</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center sd-muted">No departments yet. Click “Add department” to create your first team.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="service-department-modal" tabindex="-1" role="dialog" aria-labelledby="service-department-modal-title">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content" style="border:0;border-radius:16px;overflow:visible">
                <form method="POST" action="{{ route('service-desk.settings.departments.store') }}" id="service-department-form">
                    @csrf
                    <div class="modal-header" style="display:flex;align-items:center;justify-content:space-between;background:#f7f9fc;border-radius:16px 16px 0 0">
                        <h4 class="modal-title" id="service-department-modal-title" style="margin:0"><i class="fa fa-building"></i> Add department and staff</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="float:none;margin-left:16px"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body" style="padding:22px">
                        <div class="sd-grid" id="new-department-fields">
                            <div class="sd-field"><label for="department-name">Department name</label><input class="form-control" id="department-name" name="name" maxlength="120" placeholder="Example: IT Support"></div>
                            <div class="sd-field"><label for="department-code">Unique code</label><input class="form-control" id="department-code" name="code" maxlength="40" pattern="[A-Za-z0-9_-]+" placeholder="Example: IT"></div>
                        </div>
                        <div class="sd-help" style="margin-top:16px">All staff in a department have equal access to handle requests and transfer them to another department.</div>
                        <div class="sd-field" style="margin-top:14px">
                            <label for="department-member-select">Select staff</label>
                            <select class="form-control sd-member-select" id="department-member-select" name="user_ids[]" multiple="multiple" data-placeholder="Search by name, organization, or branch">
                                @foreach ($employees as $employee)
                                    <option value="{{ $employee->user_id }}">{{ $employee->user->name }} - {{ $employee->employment?->organization?->name ?? 'Organization not set' }} - {{ $employee->employment?->branch?->name ?? 'Branch not set' }}</option>
                                @endforeach
                            </select>
                            <small class="sd-muted">Select multiple staff members if needed. You may leave this empty.</small>
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top:1px solid #edf1f6">
                        <button type="button" class="btn btn-default sd-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn sd-action" id="service-department-submit"><i class="fa fa-plus"></i> Add department</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="sd-card">
        <div class="sd-card-head">
            <div><h2><i class="fa fa-tags"></i> Categories and routing</h2><span class="sd-muted">Manage request categories and the departments that handle them.</span></div>
            <button type="button" class="btn sd-action" data-toggle="modal" data-target="#service-category-modal" id="add-service-category"><i class="fa fa-plus"></i> Add category</button>
        </div>
        <div class="sd-card-body">
            <div class="table-responsive">
                <table class="table sd-table">
                    <thead><tr><th>Category</th><th>Custom routing rules</th><th>Default department and settings</th></tr></thead>
                    <tbody>
                    @forelse ($categories as $category)
                        @php
                            $categoryRoutingRules = $routingRules->where('service_category_id', $category->id);
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $category->name }}</strong>
                                @if ($category->parent)<div class="sd-muted">Subcategory of {{ $category->parent->name }}</div>@endif
                            </td>
                            <td>
                                @forelse ($categoryRoutingRules as $rule)
                                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px">
                                        <span>{{ $rule->branch?->name ?? 'All branches' }} · {{ $rule->organization?->name ?? 'All organizations' }} → {{ $rule->department?->name }}</span>
                                        <form method="POST" action="{{ route('service-desk.settings.routing.destroy', $rule) }}" onsubmit="return confirm('Delete this routing rule?')">@csrf @method('DELETE')<button class="btn btn-xs btn-danger" type="submit">Delete</button></form>
                                    </div>
                                @empty
                                    <span class="sd-muted">No custom routing rules</span>
                                @endforelse
                                <div><button type="button" class="btn btn-xs btn-default sd-secondary js-add-routing-rule" data-toggle="modal" data-target="#service-routing-modal" data-category-id="{{ $category->id }}">Add rule</button></div>
                            </td>
                            <td style="min-width:300px">
                                <form method="POST" action="{{ route('service-desk.settings.categories.update', $category) }}">
                                    @csrf @method('PUT')
                                    <div class="sd-field"><label for="department-{{ $category->id }}">Default department</label><select class="form-control" id="department-{{ $category->id }}" name="default_department_id"><option value="">General Queue</option>@foreach ($departmentsForForm as $department)<option value="{{ $department->id }}" @selected($category->default_department_id === $department->id)>{{ $department->name }}</option>@endforeach</select></div>
                                    <div style="display:flex;align-items:end;flex-wrap:wrap;gap:10px;margin-top:8px">
                                        <div class="sd-field" style="width:82px"><label for="sort-{{ $category->id }}">Order</label><input class="form-control" id="sort-{{ $category->id }}" name="sort_order" type="number" min="0" max="65535" value="{{ $category->sort_order }}" required></div>
                                        <label style="font-weight:600"><input type="checkbox" name="allow_parent" value="1" @checked($category->allow_parent)> Parents</label>
                                        <label style="font-weight:600"><input type="checkbox" name="allow_employee" value="1" @checked($category->allow_employee)> Employees</label>
                                        <label style="font-weight:600"><input type="checkbox" name="is_active" value="1" @checked($category->is_active)> Active</label>
                                    </div>
                                    <button class="btn btn-default sd-secondary" type="submit" style="margin-top:8px">Save</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center sd-muted">No categories yet. Click “Add category” to create your first category.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="service-category-modal" tabindex="-1" role="dialog" aria-labelledby="service-category-modal-title">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content" style="border:0;border-radius:16px;overflow:visible">
                <form method="POST" action="{{ route('service-desk.settings.categories.store') }}">
                    @csrf
                    <div class="modal-header" style="display:flex;align-items:center;justify-content:space-between;background:#f7f9fc;border-radius:16px 16px 0 0">
                        <h4 class="modal-title" id="service-category-modal-title" style="margin:0"><i class="fa fa-tags"></i> Add category and routing</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="float:none;margin-left:16px"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body" style="padding:22px">
                        <h5 style="margin:0 0 14px;font-weight:700">Category details</h5>
                        <div class="sd-grid">
                            <div class="sd-field"><label for="category-name">Category name</label><input class="form-control" id="category-name" name="name" required maxlength="120" placeholder="Example: Email"></div>
                            <div class="sd-field"><label for="parent_id">Parent category (optional)</label><select class="form-control" id="parent_id" name="parent_id"><option value="">Make this a top-level category</option>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></div>
                            <div class="sd-field"><label for="default_department_id">Default destination department</label><select class="form-control" id="default_department_id" name="default_department_id"><option value="">General Queue</option>@foreach ($departmentsForForm as $department)<option value="{{ $department->id }}">{{ $department->name }}</option>@endforeach</select></div>
                            <div class="sd-field"><label for="description">Short description</label><input class="form-control" id="description" name="description" maxlength="500" placeholder="Help with email issues"></div>
                            <div class="sd-field"><label for="sort_order">Display order</label><input class="form-control" id="sort_order" name="sort_order" type="number" min="0" max="65535" value="0"></div>
                        </div>
                        <label style="display:block;margin:12px 0"><input type="checkbox" name="allow_parent" value="1"> Available to parents/guardians</label>
                        <input type="hidden" name="allow_employee" value="0">
                        <label style="display:block;margin:12px 0"><input type="checkbox" name="allow_employee" value="1" checked> Available to employees</label>

                        <div style="margin-top:22px;padding-top:18px;border-top:1px solid #edf1f6">
                            <h5 style="margin:0 0 6px;font-weight:700">Custom routing by branch (optional)</h5>
                            <p class="sd-muted">Choose a destination department to add a custom rule. If a branch or organization is selected, the rule applies only to that scope.</p>
                            <div class="sd-grid">
                                <div class="sd-field"><label for="route-branch">Branch</label><select class="form-control" id="route-branch" name="route_branch_id"><option value="">All branches</option>@foreach ($branches as $branch)<option value="{{ $branch->id }}">{{ $branch->name }}</option>@endforeach</select></div>
                                <div class="sd-field"><label for="route-organization">Organization</label><select class="form-control" id="route-organization" name="route_organization_id"><option value="">All organizations</option>@foreach ($organizations as $organization)<option value="{{ $organization->id }}">{{ $organization->name }}</option>@endforeach</select></div>
                                <div class="sd-field"><label for="route-department">Custom routing destination department</label><select class="form-control" id="route-department" name="route_department_id"><option value="">No custom routing</option>@foreach ($departmentsForForm as $department)<option value="{{ $department->id }}">{{ $department->name }}</option>@endforeach</select></div>
                            </div>
                        </div>

                    </div>
                    <div class="modal-footer" style="border-top:1px solid #edf1f6">
                        <button type="button" class="btn btn-default sd-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn sd-action"><i class="fa fa-plus"></i> Add category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="service-routing-modal" tabindex="-1" role="dialog" aria-labelledby="service-routing-modal-title">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content" style="border:0;border-radius:16px;overflow:visible">
                <form method="POST" action="{{ route('service-desk.settings.routing.store') }}">
                    @csrf
                    <div class="modal-header" style="display:flex;align-items:center;justify-content:space-between;background:#f7f9fc;border-radius:16px 16px 0 0">
                        <h4 class="modal-title" id="service-routing-modal-title" style="margin:0"><i class="fa fa-random"></i> Add routing rule</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="float:none;margin-left:16px"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body" style="padding:22px">
                        <div class="sd-grid">
                            <div class="sd-field"><label for="existing-route-category">Category</label><select class="form-control" id="existing-route-category" name="service_category_id" required><option value="">Select a category</option>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></div>
                            <div class="sd-field"><label for="existing-route-branch">Branch (optional)</label><select class="form-control" id="existing-route-branch" name="branch_id"><option value="">All branches</option>@foreach ($branches as $branch)<option value="{{ $branch->id }}">{{ $branch->name }}</option>@endforeach</select></div>
                            <div class="sd-field"><label for="existing-route-organization">Organization (optional)</label><select class="form-control" id="existing-route-organization" name="organization_id"><option value="">All organizations</option>@foreach ($organizations as $organization)<option value="{{ $organization->id }}">{{ $organization->name }}</option>@endforeach</select></div>
                            <div class="sd-field"><label for="existing-route-department">Destination department</label><select class="form-control" id="existing-route-department" name="service_department_id" required><option value="">Select a department</option>@foreach ($departmentsForForm as $department)<option value="{{ $department->id }}">{{ $department->name }}</option>@endforeach</select></div>
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top:1px solid #edf1f6">
                        <button type="button" class="btn btn-default sd-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn sd-action"><i class="fa fa-save"></i> Save rule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('content-script')
    <script>
        if (window.jQuery) {
            jQuery(function ($) {
                var $modal = $('#service-department-modal');
                var $form = $('#service-department-form');
                var createUrl = @json(route('service-desk.settings.departments.store'));
                var $memberSelect = $('#department-member-select');
                var $newDepartmentFields = $('#new-department-fields');

                $('.js-add-routing-rule').on('click', function () {
                    $('#existing-route-category').val($(this).data('category-id'));
                });

                if ($.fn.select2) {
                    $memberSelect.select2({
                        width: '100%',
                        placeholder: $memberSelect.data('placeholder'),
                        closeOnSelect: false,
                        dropdownParent: $modal
                    });
                }

                function resetDepartmentModal() {
                    $form.attr('action', createUrl);
                    $('#service-department-modal-title').html('<i class="fa fa-building"></i> Add department and staff');
                    $('#service-department-submit').html('<i class="fa fa-plus"></i> Add department');
                    $newDepartmentFields.show();
                    $('#department-name, #department-code').prop('required', true).prop('disabled', false);
                    $('#department-name, #department-code').val('');
                    $memberSelect.val([]).trigger('change');
                }

                $('#add-service-department').on('click', resetDepartmentModal);

                $('.js-manage-department-members').on('click', function () {
                    var $button = $(this);
                    var selectedIds = String($button.data('user-ids') || '').split(',').filter(Boolean);

                    $form.attr('action', $button.data('url'));
                    $('#service-department-modal-title').html('<i class="fa fa-users"></i> Manage staff — ' + $('<div>').text($button.data('name')).html());
                    $('#service-department-submit').html('<i class="fa fa-save"></i> Save staff');
                    $newDepartmentFields.hide();
                    $('#department-name, #department-code').prop('required', false).prop('disabled', true);
                    $memberSelect.val(selectedIds).trigger('change');
                });

                $modal.on('hidden.bs.modal', resetDepartmentModal);
            });
        }
    </script>
@endsection
