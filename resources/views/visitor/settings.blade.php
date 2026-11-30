@extends('layouts.main-layout')

@section('content-class')
    <style>
        .visitor-settings {
            --vs-ink: #292524;
            --vs-muted: #716b67;
            --vs-maroon: #800000;
            --vs-gold: #d4af37;
            --vs-teal: #168b85;
            --vs-line: #e8e1da;
            --vs-paper: #f7f4f0;
            padding-bottom: 30px;
            color: var(--vs-ink);
        }

        .visitor-settings * { box-sizing: border-box; }

        .vs-hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            margin: 8px 0 20px;
            padding: 27px 30px;
            border-radius: 14px;
            background: linear-gradient(120deg, #5f0000, #800000 68%, #9a3930);
            color: #fff;
            box-shadow: 0 10px 28px rgba(95, 0, 0, .13);
        }

        .vs-hero-copy { max-width: 720px; }
        .vs-eyebrow { margin: 0 0 7px; color: #e7c96c; font-size: 10px; font-weight: 700; letter-spacing: 1.4px; text-transform: uppercase; }
        .vs-hero h1 { margin: 0; color: #fff; font-size: 27px; font-weight: 700; }
        .vs-hero p:last-child { margin: 8px 0 0; color: rgba(255,255,255,.82); font-size: 13px; }
        .vs-hero-icon { display: grid; width: 62px; height: 62px; flex: 0 0 62px; place-items: center; border: 1px solid rgba(255,255,255,.25); border-radius: 16px; background: rgba(255,255,255,.1); color: #f1d77d; font-size: 26px; }

        .vs-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin: 0 0 20px;
        }

        .vs-summary-card { display: flex; align-items: center; gap: 13px; min-height: 76px; padding: 13px 16px; border: 1px solid var(--vs-line); border-radius: 10px; background: #fff; }
        .vs-summary-icon { display: grid; width: 38px; height: 38px; flex: 0 0 38px; place-items: center; border-radius: 10px; background: #f8eeee; color: var(--vs-maroon); font-size: 16px; }
        .vs-summary-card:nth-child(2) .vs-summary-icon { background: #f8f2df; color: #967318; }
        .vs-summary-card:nth-child(3) .vs-summary-icon { background: #e9f4f2; color: var(--vs-teal); }
        .vs-summary-label { display: block; color: var(--vs-muted); font-size: 11px; }
        .vs-summary-value { display: block; margin-top: 1px; color: var(--vs-ink); font-size: 19px; font-weight: 700; line-height: 1.2; }

        .vs-nav { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 18px; padding: 9px; border: 1px solid var(--vs-line); border-radius: 10px; background: #fff; }
        .vs-nav a { display: inline-flex; align-items: center; gap: 7px; padding: 8px 12px; border-radius: 7px; color: #625a55; font-size: 12px; font-weight: 600; text-decoration: none; }
        .vs-nav a:hover, .vs-nav a:focus { background: #f8eeee; color: var(--vs-maroon); text-decoration: none; }

        .vs-alert { margin-bottom: 16px; padding: 12px 15px; border: 1px solid; border-radius: 9px; }
        .vs-alert-success { border-color: #b7ddd2; background: #f1faf6; color: #17684f; }
        .vs-alert-error { border-color: #eccaca; background: #fff5f5; color: #8b2424; }
        .vs-alert ul { margin: 6px 0 0; padding-left: 20px; }

        .vs-section { margin-bottom: 18px; overflow: hidden; border: 1px solid var(--vs-line); border-radius: 12px; background: #fff; box-shadow: 0 5px 16px rgba(41,37,36,.035); }
        .vs-section-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; padding: 19px 21px; border-bottom: 1px solid #f0ece8; }
        .vs-section-title-wrap { display: flex; align-items: flex-start; gap: 12px; }
        .vs-section-icon { display: grid; width: 39px; height: 39px; flex: 0 0 39px; place-items: center; border-radius: 10px; background: #f8eeee; color: var(--vs-maroon); font-size: 16px; }
        .vs-section:nth-of-type(3) .vs-section-icon { background: #f8f2df; color: #967318; }
        .vs-section:nth-of-type(4) .vs-section-icon { background: #e9f4f2; color: var(--vs-teal); }
        .vs-section-heading h2 { margin: 1px 0 4px; color: var(--vs-ink); font-size: 17px; font-weight: 700; }
        .vs-section-heading p { max-width: 720px; margin: 0; color: var(--vs-muted); font-size: 12px; line-height: 1.5; }
        .vs-count { flex: 0 0 auto; padding: 5px 9px; border-radius: 20px; background: #f3f0ed; color: #655d57; font-size: 10px; font-weight: 700; }
        .vs-section-body { padding: 18px 21px 21px; }

        .vs-create { margin-bottom: 14px; padding: 15px; border: 1px solid #eee8e2; border-radius: 9px; background: #fcfaf8; }
        .vs-create-title { margin: 0 0 11px; color: #665c55; font-size: 11px; font-weight: 700; letter-spacing: .45px; text-transform: uppercase; }
        .vs-create-fields { display: grid; grid-template-columns: minmax(180px, 1fr) auto; gap: 10px; align-items: center; }
        .vs-create .form-control, .vs-item .form-control, .vs-pic-card .form-control { height: 38px; border-color: #ddd5ce; border-radius: 7px; box-shadow: none; }
        .vs-create .form-control:focus, .vs-item .form-control:focus, .vs-pic-card .form-control:focus { border-color: var(--vs-maroon); box-shadow: 0 0 0 2px rgba(128,0,0,.08); }
        .vs-checks { display: flex; flex-wrap: wrap; gap: 8px 14px; margin-top: 11px; }
        .vs-check { display: inline-flex; align-items: center; gap: 6px; margin: 0; color: #5b544e; font-size: 11px; font-weight: 500; }
        .vs-check input { accent-color: var(--vs-maroon); }
        .vs-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-height: 35px; padding: 7px 12px; border: 0; border-radius: 7px; font-size: 11px; font-weight: 700; }
        .vs-btn-primary { background: var(--vs-maroon); color: #fff; }
        .vs-btn-primary:hover, .vs-btn-primary:focus { background: #650000; color: #fff; }
        .vs-btn-save { min-height: 31px; padding: 6px 10px; background: #e8f4f2; color: #14736c; }
        .vs-btn-save:hover, .vs-btn-save:focus { background: #d6ece8; color: #0c5d57; }
        .vs-btn-clear { min-height: 31px; padding: 6px 10px; border: 1px solid #e6d7d2; background: #fff; color: #8c4239; }
        .vs-btn-clear:hover, .vs-btn-clear:focus { background: #fff6f4; color: #70251e; }

        .vs-list { display: grid; gap: 9px; }
        .vs-item { overflow: hidden; border: 1px solid #eee9e4; border-radius: 9px; background: #fff; }
        .vs-item summary { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 14px; cursor: pointer; list-style: none; }
        .vs-item summary::-webkit-details-marker { display: none; }
        .vs-item summary:after { content: "\\f107"; font-family: FontAwesome; color: #968b82; font-size: 14px; }
        .vs-item[open] summary { border-bottom: 1px solid #f0ece8; background: #fdfcfb; }
        .vs-item[open] summary:after { content: "\\f106"; }
        .vs-item-name { min-width: 0; color: var(--vs-ink); font-size: 12px; font-weight: 700; overflow-wrap: anywhere; }
        .vs-item-meta { display: inline-flex; align-items: center; flex-wrap: wrap; justify-content: flex-end; gap: 6px; }
        .vs-badge { display: inline-block; padding: 4px 7px; border-radius: 20px; background: #f1efed; color: #6b625b; font-size: 9px; font-weight: 700; white-space: nowrap; }
        .vs-badge-active { background: #e8f4ef; color: #23734f; }
        .vs-badge-off { background: #f4ece9; color: #8b4b3b; }
        .vs-badge-approval { background: #fff2d5; color: #846519; }
        .vs-edit { display: grid; grid-template-columns: minmax(150px, 1fr) minmax(230px, 1.35fr) auto; gap: 10px 14px; align-items: end; padding: 13px 14px 14px; }
        .vs-edit-purpose { grid-template-columns: minmax(180px, 1fr) auto; }
        .vs-field label { display: block; margin: 0 0 5px; color: #6f655e; font-size: 10px; font-weight: 700; }
        .vs-edit-flags { display: flex; flex-wrap: wrap; gap: 8px 12px; align-items: center; }
        .vs-edit-visits { grid-column: 1 / -1; color: #92877f; font-size: 10px; }
        .vs-empty { padding: 15px; border: 1px dashed #ded5ce; border-radius: 8px; color: var(--vs-muted); font-size: 12px; text-align: center; }

        .vs-pic-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 13px; }
        .vs-pic-card { min-width: 0; padding: 16px; border: 1px solid #eee8e2; border-radius: 10px; background: #fff; }
        .vs-pic-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
        .vs-pic-branch { display: flex; align-items: center; gap: 9px; min-width: 0; }
        .vs-branch-icon { display: grid; width: 34px; height: 34px; flex: 0 0 34px; place-items: center; border-radius: 9px; background: #f6f0dc; color: #8c6b16; }
        .vs-pic-branch strong { display: block; color: var(--vs-ink); font-size: 13px; }
        .vs-pic-branch small { display: block; margin-top: 2px; color: var(--vs-muted); font-size: 10px; }
        .vs-pic-status { flex: 0 0 auto; padding: 5px 8px; border-radius: 20px; font-size: 9px; font-weight: 700; }
        .vs-pic-status-ready { background: #e8f4ef; color: #23734f; }
        .vs-pic-status-empty { background: #f4efeb; color: #786c62; }
        .vs-pic-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .vs-pic-field { min-width: 0; }
        .vs-pic-field label { display: block; margin-bottom: 5px; color: #625951; font-size: 10px; font-weight: 700; }
        .vs-pic-field .form-control { width: 100%; font-size: 11px; }
        .vs-pic-actions { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 12px; }
        .vs-pic-clear-form { display: flex; justify-content: flex-end; margin-top: 8px; }
        .vs-no-employees { margin-top: 12px; padding: 9px 10px; border-radius: 7px; background: #fff6e8; color: #80621f; font-size: 10px; }

        @media (max-width: 991px) {
            .vs-pic-grid { grid-template-columns: 1fr; }
            .vs-edit { grid-template-columns: 1fr 1fr; }
            .vs-edit > .vs-btn { justify-self: start; }
        }

        @media (max-width: 767px) {
            .vs-hero { padding: 21px; }
            .vs-hero h1 { font-size: 23px; }
            .vs-hero-icon { width: 48px; height: 48px; flex-basis: 48px; font-size: 20px; }
            .vs-summary { grid-template-columns: 1fr; gap: 8px; }
            .vs-summary-card { min-height: 62px; }
            .vs-nav { display: grid; grid-template-columns: 1fr 1fr; }
            .vs-section-heading, .vs-section-body { padding-right: 14px; padding-left: 14px; }
            .vs-section-heading h2 { font-size: 15px; }
            .vs-create-fields { grid-template-columns: 1fr; }
            .vs-create-fields .vs-btn { justify-self: start; }
            .vs-item summary { align-items: flex-start; }
            .vs-item-meta { justify-content: flex-start; }
            .vs-edit, .vs-edit-purpose { grid-template-columns: 1fr; }
            .vs-edit-visits { grid-column: auto; }
            .vs-pic-fields { grid-template-columns: 1fr; }
        }

        @media (max-width: 420px) {
            .vs-hero { align-items: flex-start; }
            .vs-hero-icon { display: none; }
            .vs-nav { grid-template-columns: 1fr; }
            .vs-item summary { flex-direction: column; }
            .vs-pic-top { flex-direction: column; }
        }
    </style>
@endsection

@section('content-child')
    <div class="col-md-12 visitor-settings">
        <header class="vs-hero">
            <div class="vs-hero-copy">
                <p class="vs-eyebrow">Visitor Management · Administration</p>
                <h1>Visitor Settings</h1>
                <p>Manage visitor categories, visit purposes, and the School Visit contacts responsible for each branch.</p>
            </div>
            <div class="vs-hero-icon" aria-hidden="true"><i class="fa fa-sliders"></i></div>
        </header>

        <div class="vs-summary" aria-label="Settings summary">
            <div class="vs-summary-card">
                <span class="vs-summary-icon"><i class="fa fa-tags"></i></span>
                <span><span class="vs-summary-label">Visitor categories</span><strong class="vs-summary-value">{{ $categories->count() }}</strong></span>
            </div>
            <div class="vs-summary-card">
                <span class="vs-summary-icon"><i class="fa fa-list-alt"></i></span>
                <span><span class="vs-summary-label">Visit purposes</span><strong class="vs-summary-value">{{ $purposes->count() }}</strong></span>
            </div>
            <div class="vs-summary-card">
                <span class="vs-summary-icon"><i class="fa fa-map-marker"></i></span>
                <span><span class="vs-summary-label">Branches with PIC assigned</span><strong class="vs-summary-value">{{ $schoolVisitAssignments->count() }} / {{ $schoolVisitBranches->count() }}</strong></span>
            </div>
        </div>

        <nav class="vs-nav" aria-label="Visitor settings sections">
            <a href="#visitor-categories"><i class="fa fa-tags"></i> Categories</a>
            <a href="#visit-purposes"><i class="fa fa-list-alt"></i> Visit purposes</a>
            <a href="#school-visit-pics"><i class="fa fa-users"></i> School Visit PICs</a>
        </nav>

        @if (session('success'))
            <div class="vs-alert vs-alert-success" role="status"><i class="fa fa-check-circle"></i> {{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="vs-alert vs-alert-error" role="alert">
                <strong><i class="fa fa-exclamation-circle"></i> Please review the following:</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="vs-section" id="visitor-categories">
            <div class="vs-section-heading">
                <div class="vs-section-title-wrap">
                    <span class="vs-section-icon"><i class="fa fa-tags"></i></span>
                    <div>
                        <h2>Visitor categories</h2>
                        <p>Set the type of visitor and any approval or note requirements for that category.</p>
                    </div>
                </div>
                <span class="vs-count">{{ $categories->count() }} total</span>
            </div>
            <div class="vs-section-body">
                <form method="POST" action="{{ route('visitor.settings.categories.store') }}" class="vs-create">
                    @csrf
                    <p class="vs-create-title">Add a category</p>
                    <div class="vs-create-fields">
                        <input name="name" class="form-control" placeholder="e.g. Parent, Vendor, Guest" required maxlength="255">
                        <button class="vs-btn vs-btn-primary" type="submit"><i class="fa fa-plus"></i> Add category</button>
                    </div>
                    <div class="vs-checks">
                        <label class="vs-check"><input type="checkbox" name="requires_approval" value="1"> Approval required</label>
                        <label class="vs-check"><input type="checkbox" name="requires_additional_info" value="1"> Notes required</label>
                    </div>
                </form>

                <div class="vs-list">
                    @forelse ($categories as $category)
                        <details class="vs-item">
                            <summary>
                                <span class="vs-item-name">{{ $category->name }}</span>
                                <span class="vs-item-meta">
                                    <span class="vs-badge {{ $category->is_active ? 'vs-badge-active' : 'vs-badge-off' }}">{{ $category->is_active ? 'Active' : 'Inactive' }}</span>
                                    @if ($category->requires_approval)<span class="vs-badge vs-badge-approval">Approval</span>@endif
                                    @if ($category->requires_additional_info)<span class="vs-badge">Notes required</span>@endif
                                </span>
                            </summary>
                            <form method="POST" action="{{ route('visitor.settings.categories.update', $category) }}" class="vs-edit">
                                @csrf
                                @method('PUT')
                                <div class="vs-field">
                                    <label for="category-name-{{ $category->id }}">Category name</label>
                                    <input id="category-name-{{ $category->id }}" name="name" class="form-control" value="{{ $category->name }}" required maxlength="255">
                                </div>
                                <div class="vs-edit-flags">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="hidden" name="requires_approval" value="0">
                                    <input type="hidden" name="requires_additional_info" value="0">
                                    <label class="vs-check"><input type="checkbox" name="is_active" value="1" @checked($category->is_active)> Active</label>
                                    <label class="vs-check"><input type="checkbox" name="requires_approval" value="1" @checked($category->requires_approval)> Approval</label>
                                    <label class="vs-check"><input type="checkbox" name="requires_additional_info" value="1" @checked($category->requires_additional_info)> Notes required</label>
                                </div>
                                <button class="vs-btn vs-btn-save" type="submit"><i class="fa fa-save"></i> Save</button>
                                <span class="vs-edit-visits">{{ $category->visits_count }} linked visit(s)</span>
                            </form>
                        </details>
                    @empty
                        <div class="vs-empty">No visitor categories yet. Add the first one above.</div>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="vs-section" id="visit-purposes">
            <div class="vs-section-heading">
                <div class="vs-section-title-wrap">
                    <span class="vs-section-icon"><i class="fa fa-list-alt"></i></span>
                    <div>
                        <h2>Visit purposes</h2>
                        <p>Describe why visitors are coming and whether the purpose requires approval.</p>
                    </div>
                </div>
                <span class="vs-count">{{ $purposes->count() }} total</span>
            </div>
            <div class="vs-section-body">
                <form method="POST" action="{{ route('visitor.settings.purposes.store') }}" class="vs-create">
                    @csrf
                    <p class="vs-create-title">Add a visit purpose</p>
                    <div class="vs-create-fields">
                        <input name="name" class="form-control" placeholder="e.g. Meeting, School Tour, Delivery" required maxlength="255">
                        <button class="vs-btn vs-btn-primary" type="submit"><i class="fa fa-plus"></i> Add purpose</button>
                    </div>
                    <div class="vs-checks">
                        <label class="vs-check"><input type="checkbox" name="requires_approval" value="1"> Approval required</label>
                    </div>
                </form>

                <div class="vs-list">
                    @forelse ($purposes as $purpose)
                        <details class="vs-item">
                            <summary>
                                <span class="vs-item-name">{{ $purpose->name }}</span>
                                <span class="vs-item-meta">
                                    <span class="vs-badge {{ $purpose->is_active ? 'vs-badge-active' : 'vs-badge-off' }}">{{ $purpose->is_active ? 'Active' : 'Inactive' }}</span>
                                    @if ($purpose->requires_approval)<span class="vs-badge vs-badge-approval">Approval required</span>@endif
                                </span>
                            </summary>
                            <form method="POST" action="{{ route('visitor.settings.purposes.update', $purpose) }}" class="vs-edit vs-edit-purpose">
                                @csrf
                                @method('PUT')
                                <div class="vs-field">
                                    <label for="purpose-name-{{ $purpose->id }}">Purpose name</label>
                                    <input id="purpose-name-{{ $purpose->id }}" name="name" class="form-control" value="{{ $purpose->name }}" required maxlength="255">
                                </div>
                                <div class="vs-edit-flags">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="hidden" name="requires_approval" value="0">
                                    <label class="vs-check"><input type="checkbox" name="is_active" value="1" @checked($purpose->is_active)> Active</label>
                                    <label class="vs-check"><input type="checkbox" name="requires_approval" value="1" @checked($purpose->requires_approval)> Approval required</label>
                                </div>
                                <button class="vs-btn vs-btn-save" type="submit"><i class="fa fa-save"></i> Save</button>
                                <span class="vs-edit-visits">{{ $purpose->visits_count }} linked visit(s)</span>
                            </form>
                        </details>
                    @empty
                        <div class="vs-empty">No visit purposes yet. Add the first one above.</div>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="vs-section" id="school-visit-pics">
            <div class="vs-section-heading">
                <div class="vs-section-title-wrap">
                    <span class="vs-section-icon"><i class="fa fa-users"></i></span>
                    <div>
                        <h2>School Visit PICs</h2>
                        <p>Assign a primary contact and optional backup for each branch. Employee position and level help identify the correct Admission team members.</p>
                    </div>
                </div>
                <span class="vs-count">{{ $schoolVisitAssignments->count() }} / {{ $schoolVisitBranches->count() }} assigned</span>
            </div>
            <div class="vs-section-body">
                <div class="vs-pic-grid">
                    @forelse ($schoolVisitBranches as $branch)
                        @php
                            $assignment = $schoolVisitAssignments->get($branch->id);
                            $branchEmployees = $schoolVisitEmployees->get($branch->id, collect());
                        @endphp
                        <article class="vs-pic-card">
                            <div class="vs-pic-top">
                                <div class="vs-pic-branch">
                                    <span class="vs-branch-icon"><i class="fa fa-map-marker"></i></span>
                                    <span>
                                        <strong>{{ $branch->name }}</strong>
                                        <small>{{ $branchEmployees->count() }} eligible employee(s)</small>
                                    </span>
                                </div>
                                <span class="vs-pic-status {{ $assignment ? 'vs-pic-status-ready' : 'vs-pic-status-empty' }}">
                                    {{ $assignment ? 'PIC assigned' : 'Setup needed' }}
                                </span>
                            </div>
                            @if ($branchEmployees->isNotEmpty())
                                <form method="POST" action="{{ route('visitor.settings.school-visit-pics.update', $branch) }}">
                                    @csrf
                                    @method('PUT')
                                    <div class="vs-pic-fields">
                                        <div class="vs-pic-field">
                                            <label for="school-visit-primary-{{ $branch->id }}">Primary PIC <span class="text-danger">*</span></label>
                                            <select id="school-visit-primary-{{ $branch->id }}" name="primary_employee_id" class="form-control select2" style="width: 100%" required>
                                                <option value="">Select primary PIC</option>
                                                @if ($assignment?->primaryEmployee && !$assignment->primaryEmployee->is_active)
                                                    <option value="{{ $assignment->primary_employee_id }}" selected disabled>
                                                        {{ $assignment->primaryEmployee->personal?->fullname ?? $assignment->primaryEmployee->user?->name ?? 'Employee #' . $assignment->primary_employee_id }} (Inactive — select a replacement)
                                                    </option>
                                                @endif
                                                @foreach ($branchEmployees as $employee)
                                                    <option value="{{ $employee->id }}" @selected($assignment?->primary_employee_id === $employee->id)>
                                                        {{ $employee->personal?->fullname ?? $employee->user?->name ?? 'Employee #' . $employee->id }}
                                                        — {{ $employee->employment?->job_position?->name ?? $employee->employment?->job_position_name ?? 'No position' }}
                                                        / {{ $employee->employment?->job_level?->name ?? $employee->employment?->job_level_name ?? 'No level' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="vs-pic-field">
                                            <label for="school-visit-backup-{{ $branch->id }}">Backup PIC <span class="text-muted">(optional)</span></label>
                                            <select id="school-visit-backup-{{ $branch->id }}" name="backup_employee_id" class="form-control select2" style="width: 100%">
                                                <option value="">No backup</option>
                                                @if ($assignment?->backupEmployee && !$assignment->backupEmployee->is_active)
                                                    <option value="{{ $assignment->backup_employee_id }}" selected disabled>
                                                        {{ $assignment->backupEmployee->personal?->fullname ?? $assignment->backupEmployee->user?->name ?? 'Employee #' . $assignment->backup_employee_id }} (Inactive — select a replacement)
                                                    </option>
                                                @endif
                                                @foreach ($branchEmployees as $employee)
                                                    <option value="{{ $employee->id }}" @selected($assignment?->backup_employee_id === $employee->id)>
                                                        {{ $employee->personal?->fullname ?? $employee->user?->name ?? 'Employee #' . $employee->id }}
                                                        — {{ $employee->employment?->job_position?->name ?? $employee->employment?->job_position_name ?? 'No position' }}
                                                        / {{ $employee->employment?->job_level?->name ?? $employee->employment?->job_level_name ?? 'No level' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="vs-pic-actions">
                                        <button class="vs-btn vs-btn-save" type="submit"><i class="fa fa-save"></i> Save PIC assignment</button>
                                    </div>
                                </form>
                                @if ($assignment)
                                    <form method="POST" action="{{ route('visitor.settings.school-visit-pics.delete', $branch) }}"
                                        class="vs-pic-clear-form"
                                        onsubmit="return confirm('Remove School Visit PIC assignment for this branch?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="vs-btn vs-btn-clear" type="submit"><i class="fa fa-times"></i> Clear assignment</button>
                                    </form>
                                @endif
                            @else
                                <div class="vs-no-employees">No active employees with user accounts are assigned to this branch.</div>
                            @endif
                        </article>
                    @empty
                        <div class="vs-empty">No active branches are available.</div>
                    @endforelse
                </div>
            </div>
        </section>
    </div>
@endsection
