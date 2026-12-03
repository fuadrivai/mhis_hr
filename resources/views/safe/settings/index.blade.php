@extends('layouts.main-layout')

@section('content-class')
    @include('safe._admin-styles')
@endsection

@section('content-child')
    <div class="col-md-12">
        <div class="safe-wrap">
            <div class="safe-topbar">
                <div class="safe-topbar-title">
                    <div class="safe-topbar-icon"><i class="fa fa-qrcode"></i></div>
                    <div>
                        <h1>MHIS S.A.F.E. Settings</h1>
                        <p>Manage printable QR Codes per branch and Safeguarding Team PIC matrix per division</p>
                    </div>
                </div>
                <div class="safe-nav-pills">
                    <a href="{{ route('safe.dashboard') }}" class="safe-pill-nav"><i class="fa fa-th-large"></i> Dashboard</a>
                    <a href="{{ route('safe.cases.index') }}" class="safe-pill-nav"><i class="fa fa-inbox"></i> Case Inbox</a>
                    <a href="{{ route('safe.settings.index') }}" class="safe-pill-nav active"><i class="fa fa-cog"></i> PIC &amp; QR Settings</a>
                </div>
            </div>

            @if (session('success'))
                <div class="safe-alert safe-alert-success">
                    <i class="fa fa-check-circle"></i> {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="safe-alert safe-alert-danger">
                    <ul class="mb-0" style="padding-left:18px; margin:0;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Card 1: QR Code Channels (Accessible by All Active PICs & Admins within scope) --}}
            <div class="safe-card">
                <div class="safe-card-header">
                    <h2><i class="fa fa-qrcode"></i> QR Channels per Branch &amp; S.A.F.E. Corner</h2>
                    <span class="safe-badge safe-badge-teal">{{ $qrChannels->count() }} QR Channels</span>
                </div>
                <div class="safe-card-body">
                    <form method="POST" action="{{ route('safe.settings.qr.store') }}" class="safe-form-box">
                        @csrf
                        <div class="row">
                            <div class="col-md-3 col-sm-6 form-group">
                                <label>MHIS Branch *</label>
                                <select name="branch_id" class="form-control" required>
                                    @if ($qrBranches->count() > 1)
                                        <option value="">-- Select Branch --</option>
                                    @endif
                                    @foreach ($qrBranches as $branch)
                                        <option value="{{ $branch->id }}" @selected($qrBranches->count() === 1)>{{ $branch->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 col-sm-6 form-group">
                                <label>Division / Unit {{ $allowCrossDivisionQr ? '(Optional)' : '*' }}</label>
                                <select name="organization_id" class="form-control" {{ $allowCrossDivisionQr ? '' : 'required' }}>
                                    @if ($allowCrossDivisionQr)
                                        <option value="">All Divisions (Reporter Selects)</option>
                                    @elseif ($qrOrganizations->count() > 1)
                                        <option value="">-- Select Division --</option>
                                    @endif
                                    @foreach ($qrOrganizations as $org)
                                        <option value="{{ $org->id }}" @selected(!$allowCrossDivisionQr && $qrOrganizations->count() === 1)>{{ $org->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 col-sm-6 form-group">
                                <label>Poster / Location Label *</label>
                                <input type="text" name="location_label" class="form-control" placeholder="e.g., S.A.F.E. Corner Lobby" required maxlength="150">
                            </div>
                            <div class="col-md-3 col-sm-6 form-group">
                                <label>Placement Notes &amp; Create</label>
                                <div style="display:flex; gap:8px;">
                                    <input type="text" name="description" class="form-control" placeholder="Optional" maxlength="500">
                                    <button type="submit" class="safe-btn safe-btn-primary" style="white-space:nowrap;">
                                        <i class="fa fa-plus"></i> Create QR
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="safe-table">
                            <thead>
                                <tr>
                                    <th>QR Code</th>
                                    <th>Branch &amp; Division</th>
                                    <th>Location Label</th>
                                    <th>Status</th>
                                    <th>Reports</th>
                                    <th>Public URL</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($qrChannels as $channel)
                                    <tr>
                                        <td><span class="safe-badge safe-badge-teal">{{ $channel->code }}</span></td>
                                        <td>
                                            <strong>{{ $channel->branch?->name ?? '-' }}</strong>
                                            <div class="text-muted small">{{ $channel->organization?->name ?? 'All Divisions' }}</div>
                                        </td>
                                        <td>
                                            <strong>{{ $channel->location_label }}</strong>
                                            @if ($channel->description)
                                                <div class="text-muted small">{{ $channel->description }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($channel->is_active)
                                                <span class="safe-badge safe-badge-success">Active</span>
                                            @else
                                                <span class="safe-badge safe-badge-muted">Inactive</span>
                                            @endif
                                        </td>
                                        <td><strong>{{ $channel->reports_count }}</strong></td>
                                        <td>
                                            <a href="{{ $channel->publicUrl() }}" target="_blank" rel="noopener" class="safe-btn safe-btn-soft safe-btn-sm">
                                                <i class="fa fa-external-link"></i> Open Form
                                            </a>
                                        </td>
                                        <td class="text-right">
                                            <div style="display:inline-flex; flex-wrap:wrap; gap:6px; justify-content:flex-end;">
                                                <a href="{{ route('safe.settings.qr.print', $channel) }}" target="_blank" rel="noopener" class="safe-btn safe-btn-maroon safe-btn-sm">
                                                    <i class="fa fa-image"></i> Poster PNG/JPG
                                                </a>
                                                <button type="button" class="safe-btn safe-btn-info safe-btn-sm js-preview-qr"
                                                    data-url="{{ $channel->publicUrl() }}"
                                                    data-code="{{ $channel->code }}"
                                                    data-title="{{ $channel->branch?->name }} — {{ $channel->location_label }}">
                                                    <i class="fa fa-qrcode"></i> Preview
                                                </button>
                                                <form method="POST" action="{{ route('safe.settings.qr.toggle', $channel) }}" style="display:inline-block;">
                                                    @csrf
                                                    <button type="submit" class="safe-btn safe-btn-sm {{ $channel->is_active ? 'safe-btn-warn' : 'safe-btn-primary' }}">
                                                        {{ $channel->is_active ? 'Deactivate' : 'Activate' }}
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('safe.settings.qr.regenerate', $channel) }}" style="display:inline-block;" onsubmit="return confirm('Regenerating the token will invalidate previously printed posters. Continue?')">
                                                    @csrf
                                                    <button type="submit" class="safe-btn safe-btn-soft safe-btn-sm" title="Regenerate Token">
                                                        <i class="fa fa-refresh"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7">
                                            <div class="safe-empty">
                                                <div class="safe-empty-icon"><i class="fa fa-qrcode"></i></div>
                                                <div><strong>No QR Channels yet</strong></div>
                                                <div class="small">Create a QR Channel per branch above to print posters.</div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Card 2: PIC Matrix (Admin or Main PIC only; Main PIC scoped to Case Coordinator in own branch/division) --}}
            @if ($canManagePics)
                <div class="safe-card">
                    <div class="safe-card-header">
                        <h2><i class="fa fa-users"></i> Safeguarding Team PIC Matrix (Branch × Division)</h2>
                        <span class="safe-badge safe-badge-info">{{ $pics->count() }} Assigned PICs</span>
                    </div>
                    <div class="safe-card-body">
                        <form method="POST" action="{{ route('safe.settings.pics.store') }}" class="safe-form-box">
                            @csrf
                            <div class="row">
                                <div class="col-md-2 col-sm-6 form-group">
                                    <label>Branch *</label>
                                    <select name="branch_id" class="form-control" required>
                                        @if ($branches->count() > 1)
                                            <option value="">-- Select Branch --</option>
                                        @endif
                                        @foreach ($branches as $branch)
                                            <option value="{{ $branch->id }}" @selected($branches->count() === 1)>{{ $branch->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2 col-sm-6 form-group">
                                    <label>Division / Unit {{ $allowCrossDivisionPic ? '' : '*' }}</label>
                                    <select name="organization_id" class="form-control" {{ $allowCrossDivisionPic ? '' : 'required' }}>
                                        @if ($allowCrossDivisionPic)
                                            <option value="">Cross-Division</option>
                                        @elseif ($organizations->count() > 1)
                                            <option value="">-- Select Division --</option>
                                        @endif
                                        @foreach ($organizations as $org)
                                            <option value="{{ $org->id }}" @selected(!$allowCrossDivisionPic && $organizations->count() === 1)>{{ $org->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3 col-sm-6 form-group">
                                    <label for="safe-pic-user-select">Staff / PIC User *</label>
                                    <select id="safe-pic-user-select" name="user_id" class="form-control select2" style="width: 100%;" required>
                                        <option value="">-- Select User --</option>
                                        @foreach ($users as $user)
                                            <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3 col-sm-6 form-group">
                                    <label>SOP Role *</label>
                                    <select name="role_type" class="form-control" required>
                                        @foreach ($roleTypes as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2 col-sm-12 form-group">
                                    <label>Options &amp; Save</label>
                                    <div style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
                                        <label style="font-weight:600; margin:0; cursor:pointer;">
                                            <input type="checkbox" name="notify_email" value="1" checked> Email
                                        </label>
                                        <input type="hidden" name="is_active" value="1">
                                        <button type="submit" class="safe-btn safe-btn-primary">
                                            <i class="fa fa-save"></i> Save
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="safe-table">
                                <thead>
                                    <tr>
                                        <th>Branch &amp; Division</th>
                                        <th>PIC Name</th>
                                        <th>Safeguarding Role</th>
                                        <th>Email Alert</th>
                                        <th>Status</th>
                                        <th class="text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($pics as $pic)
                                        @php
                                            $canEditRow = $isSafeAdmin || $pic->role_type === \App\Models\SafeDivisionPic::ROLE_CASE_COORDINATOR;
                                        @endphp
                                        <tr>
                                            <td>
                                                <strong>{{ $pic->branch?->name ?? '-' }}</strong>
                                                <div class="text-muted small">{{ $pic->organization?->name ?? 'Cross-Division' }}</div>
                                            </td>
                                            <td>
                                                <strong>{{ $pic->user?->name ?? '-' }}</strong>
                                                <div class="text-muted small">{{ $pic->user?->email }}</div>
                                            </td>
                                            @if ($canEditRow)
                                                <td>
                                                    <form method="POST" action="{{ route('safe.settings.pics.update', $pic) }}" id="pic-form-{{ $pic->id }}">
                                                        @csrf
                                                        @method('PUT')
                                                        <select name="role_type" class="form-control input-sm" style="max-width: 240px; height:34px;">
                                                            @foreach ($roleTypes as $key => $label)
                                                                <option value="{{ $key }}" @selected($pic->role_type === $key)>{{ $label }}</option>
                                                            @endforeach
                                                        </select>
                                                </td>
                                                <td>
                                                        <input type="hidden" name="notify_email" value="0">
                                                        <label style="margin:0; font-weight:600; cursor:pointer;">
                                                            <input type="checkbox" name="notify_email" value="1" @checked($pic->notify_email)> Active
                                                        </label>
                                                </td>
                                                <td>
                                                        <input type="hidden" name="is_active" value="0">
                                                        <label style="margin:0; font-weight:600; cursor:pointer;">
                                                            <input type="checkbox" name="is_active" value="1" @checked($pic->is_active)> Active
                                                        </label>
                                                    </form>
                                                </td>
                                                <td class="text-right">
                                                    <div style="display:inline-flex; gap:6px;">
                                                        <button type="submit" form="pic-form-{{ $pic->id }}" class="safe-btn safe-btn-primary safe-btn-sm">
                                                            <i class="fa fa-check"></i> Update
                                                        </button>
                                                        <form method="POST" action="{{ route('safe.settings.pics.destroy', $pic) }}" style="display:inline-block;" onsubmit="return confirm('Remove this PIC from the matrix?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="safe-btn safe-btn-danger safe-btn-sm"><i class="fa fa-trash"></i></button>
                                                        </form>
                                                    </div>
                                                </td>
                                            @else
                                                <td><span class="safe-badge safe-badge-teal">{{ $pic->roleLabel() }}</span></td>
                                                <td><span class="safe-badge {{ $pic->notify_email ? 'safe-badge-success' : 'safe-badge-muted' }}">{{ $pic->notify_email ? 'Active' : 'Off' }}</span></td>
                                                <td><span class="safe-badge {{ $pic->is_active ? 'safe-badge-success' : 'safe-badge-muted' }}">{{ $pic->is_active ? 'Active' : 'Inactive' }}</span></td>
                                                <td class="text-right"><span class="text-muted small">Managed by Admin</span></td>
                                            @endif
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6">
                                                <div class="safe-empty">
                                                    <div class="safe-empty-icon"><i class="fa fa-users"></i></div>
                                                    <div><strong>No Safeguarding PICs assigned yet</strong></div>
                                                    <div class="small">Assign Principals, Vice Principals, School Counselors, or Secretariat above.</div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Card 3: Public Form Division Visibility per Branch (Admin only) --}}
            @if ($isSafeAdmin)
                @php
                    $activeVisBranchId = session('active_visibility_branch_id') ?? $visibilityBranches->first()?->id;
                @endphp
                <div class="safe-card">
                    <div class="safe-card-header">
                        <h2><i class="fa fa-eye"></i> Public Form Division / Unit Visibility per Branch (Show / Hide)</h2>
                        <span class="safe-badge safe-badge-teal">Admin Control</span>
                    </div>
                    <div class="safe-card-body">
                        <p class="text-muted small" style="margin-bottom: 14px;">
                            Customize which Divisions / Units appear on the public S.A.F.E. reporting form for each branch (e.g., Semarang only Primary, Bintaro Preschool–Secondary).
                        </p>

                        <ul class="nav nav-pills" style="margin-bottom: 16px;">
                            @foreach ($visibilityBranches as $vb)
                                <li class="{{ (int) $activeVisBranchId === (int) $vb->id ? 'active' : '' }}">
                                    <a href="#vis-branch-{{ $vb->id }}" data-toggle="tab" style="border-radius:10px; font-weight:600;">
                                        <i class="fa fa-building-o"></i> {{ $vb->name }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>

                        <div class="tab-content">
                            @foreach ($visibilityBranches as $vb)
                                @php
                                    $branchVisibleIds = $branchDivisionVisibility[$vb->id] ?? [];
                                @endphp
                                <div class="tab-pane {{ (int) $activeVisBranchId === (int) $vb->id ? 'active' : '' }}" id="vis-branch-{{ $vb->id }}">
                                    <form method="POST" action="{{ route('safe.settings.divisions.update') }}">
                                        @csrf
                                        <input type="hidden" name="branch_id" value="{{ $vb->id }}">
                                        <div class="row">
                                            @foreach ($allDivisionSettings as $divOrg)
                                                @php
                                                    $isVisible = in_array((int) $divOrg->id, $branchVisibleIds, true);
                                                @endphp
                                                <div class="col-md-3 col-sm-4 col-xs-6" style="margin-bottom: 10px;">
                                                    <label style="display:flex; align-items:center; gap:8px; padding:10px 12px; border:1px solid #e2e8f0; border-radius:10px; background:#f8fafc; cursor:pointer; margin:0; font-weight:600;">
                                                        <input type="checkbox" name="visible_organization_ids[]" value="{{ $divOrg->id }}" @checked($isVisible)>
                                                        <span>{{ $divOrg->name }}</span>
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                        <div style="margin-top: 14px;">
                                            <button type="submit" class="safe-btn safe-btn-primary">
                                                <i class="fa fa-save"></i> Save Visibility for {{ $vb->name }}
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- QR Preview Modal --}}
    <div class="modal fade" id="safeQrPreviewModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" style="max-width: 400px;">
            <div class="modal-content" style="border-radius:16px; overflow:hidden;">
                <div class="modal-header" style="background:#f4fbf9; border-bottom:1px solid #dce7e4;">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title" id="safeQrModalTitle" style="font-weight:700; color:#0f766e;">QR Preview</h4>
                </div>
                <div class="modal-body text-center" style="padding:22px;">
                    <div id="safeQrModalContainer" style="display:inline-flex; padding:12px; border:1px solid #dce7e4; border-radius:14px; background:#fff;"></div>
                    <p id="safeQrModalUrl" class="text-muted small" style="margin-top:12px; word-break:break-all;"></p>
                    <div style="display:flex; justify-content:center; gap:10px; margin-top:16px;">
                        <button type="button" id="safeModalDownloadPng"
                            style="display:inline-flex; align-items:center; gap:6px; padding:8px 14px; border-radius:10px; border:0; background:#0f766e; color:#ffffff; font-size:13px; font-weight:700; cursor:pointer;">
                            <i class="fa fa-download"></i> Download PNG
                        </button>
                        <button type="button" id="safeModalDownloadJpg"
                            style="display:inline-flex; align-items:center; gap:6px; padding:8px 14px; border-radius:10px; border:0; background:#7d1935; color:#ffffff; font-size:13px; font-weight:700; cursor:pointer;">
                            <i class="fa fa-download"></i> Download JPG
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('content-script')
    <script src="{{ asset('plugins/html5-qrcode/html5-qrcode.min.js') }}"></script>
    <script>
        if (window.jQuery) {
            jQuery(function ($) {
                var $userSelect = $('#safe-pic-user-select');
                if ($userSelect.length && $.fn.select2 && !$userSelect.hasClass('select2-hidden-accessible')) {
                    $userSelect.select2({
                        width: '100%',
                        placeholder: '-- Select User --',
                        allowClear: true
                    });
                }
            });
        }

        var currentQrUrl = '';
        var currentQrCode = 'QR';

        document.querySelectorAll('.js-preview-qr').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var url = btn.getAttribute('data-url');
                var code = btn.getAttribute('data-code') || 'QR';
                var title = btn.getAttribute('data-title');
                currentQrUrl = url;
                currentQrCode = code;

                var container = document.getElementById('safeQrModalContainer');
                container.innerHTML = '';

                var lib = window.__Html5QrcodeLibrary__;
                var Writer = lib && lib.ZXing && lib.ZXing.BrowserQRCodeSvgWriter;
                if (Writer) {
                    var svg = new Writer().write(url, 220, 220);
                    svg.setAttribute('viewBox', '0 0 ' + svg.getAttribute('width') + ' ' + svg.getAttribute('height'));
                    svg.setAttribute('shape-rendering', 'crispEdges');
                    container.appendChild(svg);
                } else {
                    container.textContent = url;
                }

                document.getElementById('safeQrModalTitle').textContent = title;
                document.getElementById('safeQrModalUrl').textContent = url;
                $('#safeQrPreviewModal').modal('show');
            });
        });

        function downloadModalQr(mimeType, ext) {
            var lib = window.__Html5QrcodeLibrary__;
            var Writer = lib && lib.ZXing && lib.ZXing.BrowserQRCodeSvgWriter;
            if (!Writer || !currentQrUrl) {
                return;
            }

            var svg = new Writer().write(currentQrUrl, 720, 720);
            svg.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
            svg.setAttribute('viewBox', '0 0 ' + svg.getAttribute('width') + ' ' + svg.getAttribute('height'));
            var xml = new XMLSerializer().serializeToString(svg);
            var blob = new Blob([xml], { type: 'image/svg+xml;charset=utf-8' });
            var blobUrl = URL.createObjectURL(blob);

            var img = new Image();
            img.onload = function () {
                var size = 800;
                var padding = 40;
                var canvas = document.createElement('canvas');
                canvas.width = size;
                canvas.height = size;
                var ctx = canvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, size, size);
                ctx.imageSmoothingEnabled = false;
                ctx.drawImage(img, padding, padding, size - padding * 2, size - padding * 2);
                URL.revokeObjectURL(blobUrl);

                var link = document.createElement('a');
                link.download = 'MHIS-SAFE-' + currentQrCode + '.' + ext;
                link.href = canvas.toDataURL(mimeType, 0.95);
                link.click();
            };
            img.src = blobUrl;
        }

        document.getElementById('safeModalDownloadPng').addEventListener('click', function () {
            downloadModalQr('image/png', 'png');
        });
        document.getElementById('safeModalDownloadJpg').addEventListener('click', function () {
            downloadModalQr('image/jpeg', 'jpg');
        });
    </script>
@endsection
