@extends('layouts.main-layout')

@section('content-class')
    @include('service-desk._styles')
    <link href="/plugins/datatables.net-bs/css/dataTables.bootstrap.min.css" rel="stylesheet">
    <style>
        .sd-wizard-tabs{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:18px}
        .sd-wizard-tabs .nav-link{height:100%;padding:14px;border:1px solid #e3eaf2;border-radius:12px;background:#fff;color:#40516a;font-weight:700}
        .sd-wizard-tabs .nav-link.active{border-color:#2463eb;background:#edf3ff;color:#174fc5}
        .sd-wizard-number{display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;margin-right:6px;border-radius:50%;background:#edf1f6}
        .sd-wizard-tabs .active .sd-wizard-number{background:#2463eb;color:#fff}
        .sd-wizard-actions{display:flex;justify-content:space-between;gap:12px;margin-bottom:18px}
        @media(max-width:767px){.sd-wizard-tabs{grid-template-columns:repeat(2,minmax(0,1fr))}}
    </style>
@endsection

@section('content-child')
<div class="col-md-12 sd-page">
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger"><strong>Please review the information:</strong><ul style="margin:6px 0 0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    @php
        $wizardSteps = ['departments' => 'Departments and staff', 'categories' => 'Categories', 'subcategories' => 'Subcategories', 'routing' => 'Routing rules'];
        $requestedStep = request()->query('step');
        $activeStep = is_string($requestedStep) && array_key_exists($requestedStep, $wizardSteps) ? $requestedStep : 'departments';
    @endphp
    <nav class="nav sd-wizard-tabs" id="settings-wizard-tabs" role="tablist" aria-label="Service Desk setup steps">
        @foreach ($wizardSteps as $step => $label)
            <a class="nav-link {{ $activeStep === $step ? 'active' : '' }}" id="settings-tab-{{ $step }}" href="{{ route('service-desk.settings', ['step' => $step]) }}" data-target="#settings-{{ $step }}" data-toggle="tab" data-wizard-step="{{ $step }}" role="tab" aria-controls="settings-{{ $step }}" aria-selected="{{ $activeStep === $step ? 'true' : 'false' }}"><span class="sd-wizard-number">{{ $loop->iteration }}</span> {{ $label }}</a>
        @endforeach
    </nav>
    <div class="tab-content">
    <section class="tab-pane {{ $activeStep === 'departments' ? 'active' : '' }}" id="settings-departments" role="tabpanel" aria-labelledby="settings-tab-departments">
    <div class="sd-card">
        <div class="sd-card-head">
            <div><h2><i class="fa fa-sitemap"></i> 1. Departments and staff</h2><span class="sd-muted">Teams that receive and handle requests.</span></div>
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
    <div class="sd-wizard-actions"><span></span><a class="btn sd-action js-wizard-navigation" href="{{ route('service-desk.settings', ['step' => 'categories']) }}" data-wizard-step="categories">Next: Categories</a></div>
    </section>

    <section class="tab-pane {{ $activeStep === 'categories' ? 'active' : '' }}" id="settings-categories" role="tabpanel" aria-labelledby="settings-tab-categories">
    <div class="sd-card">
        <div class="sd-card-head">
            @php($canCreateCategory = $departments->contains(fn ($department) => $department->is_active && $department->members->contains('is_active', true)))
            <div><h2><i class="fa fa-tags"></i> 2. Categories</h2><span class="sd-muted">{{ $canCreateCategory ? 'Create master categories before adding subcategories.' : 'First add an active department and assign staff.' }}</span></div>
            <button type="button" class="btn sd-action" data-toggle="modal" data-target="#service-category-modal" id="add-service-category" @disabled(! $canCreateCategory)><i class="fa fa-plus"></i> Add category</button>
        </div>
        <div class="sd-card-body">
            <div class="table-responsive">
                <table class="table sd-table">
                    <thead><tr><th>Category</th><th>Description</th><th>Settings</th></tr></thead>
                    <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td><strong>{{ $category->name }}</strong></td>
                            <td>{{ $category->description }}</td>
                            <td style="min-width:300px">
                                <form method="POST" action="{{ route('service-desk.settings.categories.update', $category) }}">
                                    @csrf @method('PUT')
                                    <div style="display:flex;align-items:end;flex-wrap:wrap;gap:10px;margin-top:8px">
                                        <div class="sd-field" style="width:82px"><label for="sort-{{ $category->id }}">Order</label><input class="form-control" id="sort-{{ $category->id }}" name="order" type="number" min="0" max="65535" value="{{ $category->order }}" required></div>
                                        <label style="font-weight:600"><input type="checkbox" name="allow_parent" value="1" @checked($category->audience?->allow_parent)> Parents</label>
                                        <label style="font-weight:600"><input type="checkbox" name="allow_employee" value="1" @checked($category->audience?->allow_employee)> Employees</label>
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
                        <h4 class="modal-title" id="service-category-modal-title" style="margin:0"><i class="fa fa-tags"></i> Add category</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="float:none;margin-left:16px"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body" style="padding:22px">
                        <h5 style="margin:0 0 14px;font-weight:700">Category details</h5>
                        <div class="sd-grid">
                            <div class="sd-field"><label for="category-name">Category name</label><input class="form-control" id="category-name" name="name" required maxlength="120" placeholder="Example: Email"></div>
                            <div class="sd-field"><label for="description">Short description</label><input class="form-control" id="description" name="description" maxlength="500" placeholder="Help with email issues"></div>
                            <div class="sd-field"><label for="sort_order">Display order</label><input class="form-control" id="sort_order" name="order" type="number" min="0" max="65535" value="0"></div>
                        </div>
                        <label style="display:block;margin:12px 0"><input type="checkbox" name="allow_parent" value="1"> Available to parents/guardians</label>
                        <input type="hidden" name="allow_employee" value="0">
                        <label style="display:block;margin:12px 0"><input type="checkbox" name="allow_employee" value="1" checked> Available to employees</label>

                    </div>
                    <div class="modal-footer" style="border-top:1px solid #edf1f6">
                        <button type="button" class="btn btn-default sd-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn sd-action"><i class="fa fa-plus"></i> Add category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="sd-wizard-actions"><a class="btn btn-default sd-secondary js-wizard-navigation" href="{{ route('service-desk.settings', ['step' => 'departments']) }}" data-wizard-step="departments">Previous</a><a class="btn sd-action js-wizard-navigation" href="{{ route('service-desk.settings', ['step' => 'subcategories']) }}" data-wizard-step="subcategories">Next: Subcategories</a></div>
    </section>

    <section class="tab-pane {{ $activeStep === 'subcategories' ? 'active' : '' }}" id="settings-subcategories" role="tabpanel" aria-labelledby="settings-tab-subcategories">
    <div class="sd-card">
        <div class="sd-card-head">
            <div><h2>3. Subcategories</h2><span class="sd-muted">Choose the master category for each subcategory.</span></div>
            <button type="button" class="btn sd-action" data-toggle="modal" data-target="#service-subcategory-modal">Add subcategory</button>
        </div>
        <div class="sd-card-body table-responsive">
            <table class="table sd-table">
                <thead><tr><th>Category</th><th>Subcategory</th><th>Order</th><th>Description</th></tr></thead>
                <tbody>
                    @forelse ($subcategories as $subcategory)
                        <tr><td>{{ $subcategory->category?->name }}</td><td>{{ $subcategory->name }}</td><td>{{ $subcategory->order }}</td><td>{{ $subcategory->description }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="text-center sd-muted">No subcategories yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="service-subcategory-modal" tabindex="-1" role="dialog" aria-labelledby="service-subcategory-modal-title">
        <div class="modal-dialog modal-lg" role="document"><div class="modal-content">
            <form method="POST" action="{{ route('service-desk.settings.subcategories.store') }}">
                @csrf
                <div class="modal-header"><h4 id="service-subcategory-modal-title">Add subcategory</h4></div>
                <div class="modal-body"><div class="sd-grid">
                    <div class="sd-field"><label for="subcategory-category">Category</label><select class="form-control" id="subcategory-category" name="service_category_id" required><option value="">Select a category</option>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></div>
                    <div class="sd-field"><label for="subcategory-name">Name</label><input class="form-control" id="subcategory-name" name="name" maxlength="120" required></div>
                    <div class="sd-field"><label for="subcategory-order">Order</label><input class="form-control" id="subcategory-order" name="order" type="number" min="0" max="65535" value="0"></div>
                    <div class="sd-field"><label for="subcategory-description">Description</label><input class="form-control" id="subcategory-description" name="description" maxlength="500"></div>
                </div></div>
                <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button><button type="submit" class="btn sd-action">Add subcategory</button></div>
            </form>
        </div></div>
    </div>
    <div class="sd-wizard-actions"><a class="btn btn-default sd-secondary js-wizard-navigation" href="{{ route('service-desk.settings', ['step' => 'categories']) }}" data-wizard-step="categories">Previous</a><a class="btn sd-action js-wizard-navigation" href="{{ route('service-desk.settings', ['step' => 'routing']) }}" data-wizard-step="routing">Next: Routing rules</a></div>
    </section>

    <section class="tab-pane {{ $activeStep === 'routing' ? 'active' : '' }}" id="settings-routing" role="tabpanel" aria-labelledby="settings-tab-routing">
    <div class="sd-card">
        <div class="sd-card-head">
            <div><h2>4. Routing rules</h2><span class="sd-muted">Set a destination department for one or more subcategories and a branch.</span></div>
            <button type="button" class="btn sd-action" data-toggle="modal" data-target="#service-routing-modal">Add rule</button>
        </div>
        <div class="sd-card-body">
            <div class="sd-grid" style="margin-bottom:16px">
                <div class="sd-field"><label for="routing-search">Search</label><input class="form-control" id="routing-search" type="search" placeholder="Search routing rules"></div>
                <div class="sd-field"><label for="routing-branch-filter">Branch</label><select class="form-control" id="routing-branch-filter"><option value="">All branches</option><option value="all">All-branch rules only</option>@foreach ($branches->merge($routingRules->pluck('branch')->filter())->unique('id')->sortBy('name') as $branch)<option value="{{ $branch->id }}">{{ $branch->name }}</option>@endforeach</select></div>
                <div class="sd-field"><label for="routing-department-filter">Department</label><select class="form-control" id="routing-department-filter"><option value="">All departments</option>@foreach ($departments as $department)<option value="{{ $department->id }}">{{ $department->name }}</option>@endforeach</select></div>
            </div>
            <div class="table-responsive">
            <table class="table sd-table" id="routing-rules-table">
                <thead><tr><th>Category / subcategory</th><th>Branch</th><th>Organization</th><th>Department</th><th></th></tr></thead>
                <tbody>
                    @foreach ($routingRules as $rule)
                        <tr data-branch-id="{{ $rule->branch_id ?? 'all' }}" data-department-id="{{ $rule->service_department_id }}">
                            <td>{{ $rule->subcategory?->category?->name }} / {{ $rule->subcategory?->name }}</td>
                            <td>{{ $rule->branch?->name ?? 'All branches' }}</td>
                            <td>{{ $rule->organization?->name ?? 'All organizations' }}</td>
                            <td>{{ $rule->department?->name }}</td>
                            <td><form method="POST" action="{{ route('service-desk.settings.routing.destroy', $rule) }}" onsubmit="return confirm('Delete this routing rule?')">@csrf @method('DELETE')<button class="btn btn-xs btn-danger" type="submit">Delete</button></form></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="service-routing-modal" tabindex="-1" role="dialog" aria-labelledby="service-routing-modal-title">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content" style="border:0;border-radius:16px;overflow:visible">
                <form method="POST" action="{{ route('service-desk.settings.routing.store') }}" id="service-routing-form">
                    @csrf
                    <div class="modal-header" style="display:flex;align-items:center;justify-content:space-between;background:#f7f9fc;border-radius:16px 16px 0 0">
                        <h4 class="modal-title" id="service-routing-modal-title" style="margin:0"><i class="fa fa-random"></i> Add routing rule</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="float:none;margin-left:16px"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body" style="padding:22px">
                        <div class="sd-grid">
                            <div class="sd-field"><label for="existing-route-subcategory">Subcategories</label><select class="form-control" id="existing-route-subcategory" name="service_subcategory_ids[]" multiple="multiple" required data-placeholder="Select one or more subcategories">@foreach ($subcategories as $subcategory)<option value="{{ $subcategory->id }}" @selected(is_array(old('service_subcategory_ids')) && in_array($subcategory->id, old('service_subcategory_ids')))>{{ $subcategory->category?->name }} / {{ $subcategory->name }}</option>@endforeach</select><small class="sd-muted">All selected subcategories use the same destination, branch, and organization. Matching existing rules will be updated.</small><small id="route-subcategory-error" class="text-danger" role="alert" hidden>Please select at least one subcategory.</small></div>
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
    <div class="sd-wizard-actions"><a class="btn btn-default sd-secondary js-wizard-navigation" href="{{ route('service-desk.settings', ['step' => 'subcategories']) }}" data-wizard-step="subcategories">Previous</a></div>
    </section>
    </div>
</div>
@endsection

@section('content-script')
    <script src="/plugins/datatables.net/js/jquery.dataTables.min.js"></script>
    <script src="/plugins/datatables.net-bs/js/dataTables.bootstrap.min.js"></script>
    <script>
        if (window.jQuery) {
            jQuery(function ($) {
                var $modal = $('#service-department-modal');
                var $form = $('#service-department-form');
                var createUrl = @json(route('service-desk.settings.departments.store'));
                var $memberSelect = $('#department-member-select');
                var $newDepartmentFields = $('#new-department-fields');
                var $routeSelect = $('#existing-route-subcategory');

                $.fn.dataTable.ext.search.push(function (settings, data, index) {
                    if (settings.nTable.id !== 'routing-rules-table') return true;
                    var row = settings.aoData[index].nTr;
                    var branch = $('#routing-branch-filter').val();
                    var department = $('#routing-department-filter').val();
                    return (!branch || row.getAttribute('data-branch-id') === branch)
                        && (!department || row.getAttribute('data-department-id') === department);
                });
                var routingTable = $('#routing-rules-table').DataTable({
                    dom: 'rtip',
                    pageLength: 10,
                    order: [],
                    columnDefs: [{ targets: 4, orderable: false, searchable: false }],
                    language: { emptyTable: 'No routing rules yet.' }
                });
                $('#settings-wizard-tabs a[data-toggle="tab"]').on('shown.bs.tab', function () {
                    var step = $(this).data('wizard-step');
                    var url = new URL(window.location.href);
                    url.searchParams.set('step', step);
                    window.history.replaceState(null, '', url.toString());
                    if (step === 'routing') routingTable.columns.adjust();
                });
                $('.js-wizard-navigation').on('click', function (event) {
                    event.preventDefault();
                    $('#settings-tab-' + $(this).data('wizard-step')).tab('show');
                });
                $('#routing-search').on('input', function () {
                    routingTable.search(this.value).draw();
                });
                $('#routing-branch-filter, #routing-department-filter').on('change', function () {
                    routingTable.draw();
                });

                if ($.fn.select2) {
                    $memberSelect.select2({
                        width: '100%',
                        placeholder: $memberSelect.data('placeholder'),
                        closeOnSelect: false,
                        dropdownParent: $modal
                    });
                    $routeSelect.select2({
                        width: '100%',
                        placeholder: $routeSelect.data('placeholder'),
                        closeOnSelect: false,
                        dropdownParent: $('#service-routing-modal')
                    }).prop('required', false);
                    $routeSelect.on('change', function () {
                        $('#route-subcategory-error').prop('hidden', true);
                    });
                    $('#service-routing-form').on('submit', function (event) {
                        var selectedSubcategories = $routeSelect.val();
                        if (!selectedSubcategories || !selectedSubcategories.length) {
                            event.preventDefault();
                            $('#route-subcategory-error').prop('hidden', false);
                            $routeSelect.select2('open');
                        }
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
