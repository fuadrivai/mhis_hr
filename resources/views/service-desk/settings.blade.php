@extends('layouts.main-layout')

@section('content-class')
    @include('service-desk._styles')
@endsection

@section('content-child')
<div class="col-md-12 sd-page">
    @include('service-desk._navigation')
    <div class="sd-hero"><div><h1>Pengaturan Service Desk</h1><p>Atur kategori layanan, departemen tujuan, dan petugas yang menangani antrean.</p></div></div>
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger"><strong>Periksa kembali data:</strong><ul style="margin:6px 0 0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="sd-card">
        <div class="sd-card-head">
            <div><h2><i class="fa fa-sitemap"></i> Departemen dan petugas</h2><span class="sd-muted">Daftar tim yang menerima dan menangani request.</span></div>
            <button type="button" class="btn sd-action" data-toggle="modal" data-target="#service-department-modal" id="add-service-department"><i class="fa fa-plus"></i> Tambah departemen</button>
        </div>
        <div class="sd-card-body">
            <div class="table-responsive">
                <table class="table sd-table">
                    <thead><tr><th>Departemen</th><th>Kode</th><th>Petugas</th><th>Jumlah</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($departments as $department)
                        @php
                            $departmentMembers = $department->members->map(function ($member) {
                                $employee = $member->user?->employee;
                                $employment = $employee?->employment;

                                return [
                                    'user_id' => $member->user_id,
                                    'name' => $member->user?->name ?? 'Karyawan tidak tersedia',
                                    'organization' => $employment?->organization?->name ?? 'Organisasi belum diatur',
                                    'branch' => $employment?->branch?->name ?? 'Cabang belum diatur',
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
                                    <span class="sd-muted">Belum ada petugas</span>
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
                                ><i class="fa fa-users"></i> Kelola petugas</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center sd-muted">Belum ada departemen. Klik “Tambah departemen” untuk membuat tim pertama.</td></tr>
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
                        <h4 class="modal-title" id="service-department-modal-title" style="margin:0"><i class="fa fa-building"></i> Tambah departemen dan petugas</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup" style="float:none;margin-left:16px"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body" style="padding:22px">
                        <div class="sd-grid" id="new-department-fields">
                            <div class="sd-field"><label for="department-name">Nama departemen</label><input class="form-control" id="department-name" name="name" maxlength="120" placeholder="Contoh: IT Support"></div>
                            <div class="sd-field"><label for="department-code">Kode unik</label><input class="form-control" id="department-code" name="code" maxlength="40" pattern="[A-Za-z0-9_-]+" placeholder="Contoh: IT"></div>
                        </div>
                        <div class="sd-help" style="margin-top:16px">Semua petugas dalam departemen memiliki akses yang sama untuk menangani request dan mengalihkannya ke departemen lain.</div>
                        <div class="sd-field" style="margin-top:14px">
                            <label for="department-member-select">Pilih petugas</label>
                            <select class="form-control sd-member-select" id="department-member-select" name="user_ids[]" multiple="multiple" data-placeholder="Cari nama, organisasi, atau cabang">
                                @foreach ($employees as $employee)
                                    <option value="{{ $employee->user_id }}">{{ $employee->user->name }} - {{ $employee->employment?->organization?->name ?? 'Organisasi belum diatur' }} - {{ $employee->employment?->branch?->name ?? 'Cabang belum diatur' }}</option>
                                @endforeach
                            </select>
                            <small class="sd-muted">Pilih lebih dari satu petugas jika diperlukan. Pilihan kosong diperbolehkan.</small>
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top:1px solid #edf1f6">
                        <button type="button" class="btn btn-default sd-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn sd-action" id="service-department-submit"><i class="fa fa-plus"></i> Tambah departemen</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="sd-card">
        <div class="sd-card-head">
            <div><h2><i class="fa fa-tags"></i> Kategori dan routing</h2><span class="sd-muted">Atur jenis request dan departemen yang menanganinya.</span></div>
            <button type="button" class="btn sd-action" data-toggle="modal" data-target="#service-category-modal" id="add-service-category"><i class="fa fa-plus"></i> Tambah kategori</button>
        </div>
        <div class="sd-card-body">
            <div class="table-responsive">
                <table class="table sd-table">
                    <thead><tr><th>Kategori</th><th>Aturan routing khusus</th><th>Departemen default dan pengaturan</th></tr></thead>
                    <tbody>
                    @forelse ($categories as $category)
                        @php
                            $categoryRoutingRules = $routingRules->where('service_category_id', $category->id);
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $category->name }}</strong>
                                @if ($category->parent)<div class="sd-muted">Subkategori dari {{ $category->parent->name }}</div>@endif
                            </td>
                            <td>
                                @forelse ($categoryRoutingRules as $rule)
                                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px">
                                        <span>{{ $rule->branch?->name ?? 'Semua cabang' }} · {{ $rule->organization?->name ?? 'Semua organisasi' }} → {{ $rule->department?->name }}</span>
                                        <form method="POST" action="{{ route('service-desk.settings.routing.destroy', $rule) }}" onsubmit="return confirm('Hapus aturan routing ini?')">@csrf @method('DELETE')<button class="btn btn-xs btn-danger" type="submit">Hapus</button></form>
                                    </div>
                                @empty
                                    <span class="sd-muted">Tidak ada aturan khusus</span>
                                @endforelse
                                <div><button type="button" class="btn btn-xs btn-default sd-secondary js-add-routing-rule" data-toggle="modal" data-target="#service-routing-modal" data-category-id="{{ $category->id }}">Tambah aturan</button></div>
                            </td>
                            <td style="min-width:300px">
                                <form method="POST" action="{{ route('service-desk.settings.categories.update', $category) }}">
                                    @csrf @method('PUT')
                                    <div class="sd-field"><label for="department-{{ $category->id }}">Departemen default</label><select class="form-control" id="department-{{ $category->id }}" name="default_department_id"><option value="">General Queue</option>@foreach ($departmentsForForm as $department)<option value="{{ $department->id }}" @selected($category->default_department_id === $department->id)>{{ $department->name }}</option>@endforeach</select></div>
                                    <div style="display:flex;align-items:end;gap:10px;margin-top:8px">
                                        <div class="sd-field" style="width:82px"><label for="sort-{{ $category->id }}">Urutan</label><input class="form-control" id="sort-{{ $category->id }}" name="sort_order" type="number" min="0" max="65535" value="{{ $category->sort_order }}" required></div>
                                        <label style="font-weight:600"><input type="checkbox" name="allow_parent" value="1" @checked($category->allow_parent)> Orang tua</label>
                                        <label style="font-weight:600"><input type="checkbox" name="is_active" value="1" @checked($category->is_active)> Aktif</label>
                                    </div>
                                    <button class="btn btn-default sd-secondary" type="submit" style="margin-top:8px">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center sd-muted">Belum ada kategori. Klik “Tambah kategori” untuk membuat kategori pertama.</td></tr>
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
                        <h4 class="modal-title" id="service-category-modal-title" style="margin:0"><i class="fa fa-tags"></i> Tambah kategori dan routing</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup" style="float:none;margin-left:16px"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body" style="padding:22px">
                        <h5 style="margin:0 0 14px;font-weight:700">Informasi kategori</h5>
                        <div class="sd-grid">
                            <div class="sd-field"><label for="category-name">Nama kategori</label><input class="form-control" id="category-name" name="name" required maxlength="120" placeholder="Contoh: Email"></div>
                            <div class="sd-field"><label for="parent_id">Kategori utama (opsional)</label><select class="form-control" id="parent_id" name="parent_id"><option value="">Jadikan kategori utama</option>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></div>
                            <div class="sd-field"><label for="default_department_id">Departemen tujuan default</label><select class="form-control" id="default_department_id" name="default_department_id"><option value="">General Queue</option>@foreach ($departmentsForForm as $department)<option value="{{ $department->id }}">{{ $department->name }}</option>@endforeach</select></div>
                            <div class="sd-field"><label for="description">Keterangan singkat</label><input class="form-control" id="description" name="description" maxlength="500" placeholder="Bantuan untuk kendala email"></div>
                            <div class="sd-field"><label for="sort_order">Urutan tampilan</label><input class="form-control" id="sort_order" name="sort_order" type="number" min="0" max="65535" value="0"></div>
                        </div>
                        <label style="display:block;margin:12px 0"><input type="checkbox" name="allow_parent" value="1"> Tersedia untuk orang tua/wali</label>

                        <div style="margin-top:22px;padding-top:18px;border-top:1px solid #edf1f6">
                            <h5 style="margin:0 0 6px;font-weight:700">Routing khusus per cabang (opsional)</h5>
                            <p class="sd-muted">Pilih departemen tujuan untuk menambahkan aturan khusus. Jika cabang atau organisasi dipilih, aturan tersebut hanya berlaku untuk cakupan itu.</p>
                            <div class="sd-grid">
                                <div class="sd-field"><label for="route-branch">Cabang</label><select class="form-control" id="route-branch" name="route_branch_id"><option value="">Semua cabang</option>@foreach ($branches as $branch)<option value="{{ $branch->id }}">{{ $branch->name }}</option>@endforeach</select></div>
                                <div class="sd-field"><label for="route-organization">Organisasi</label><select class="form-control" id="route-organization" name="route_organization_id"><option value="">Semua organisasi</option>@foreach ($organizations as $organization)<option value="{{ $organization->id }}">{{ $organization->name }}</option>@endforeach</select></div>
                                <div class="sd-field"><label for="route-department">Departemen tujuan routing khusus</label><select class="form-control" id="route-department" name="route_department_id"><option value="">Tidak ada routing khusus</option>@foreach ($departmentsForForm as $department)<option value="{{ $department->id }}">{{ $department->name }}</option>@endforeach</select></div>
                            </div>
                        </div>

                    </div>
                    <div class="modal-footer" style="border-top:1px solid #edf1f6">
                        <button type="button" class="btn btn-default sd-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn sd-action"><i class="fa fa-plus"></i> Tambah kategori</button>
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
                        <h4 class="modal-title" id="service-routing-modal-title" style="margin:0"><i class="fa fa-random"></i> Tambah aturan routing</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup" style="float:none;margin-left:16px"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body" style="padding:22px">
                        <div class="sd-grid">
                            <div class="sd-field"><label for="existing-route-category">Kategori</label><select class="form-control" id="existing-route-category" name="service_category_id" required><option value="">Pilih kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></div>
                            <div class="sd-field"><label for="existing-route-branch">Cabang (opsional)</label><select class="form-control" id="existing-route-branch" name="branch_id"><option value="">Semua cabang</option>@foreach ($branches as $branch)<option value="{{ $branch->id }}">{{ $branch->name }}</option>@endforeach</select></div>
                            <div class="sd-field"><label for="existing-route-organization">Organisasi (opsional)</label><select class="form-control" id="existing-route-organization" name="organization_id"><option value="">Semua organisasi</option>@foreach ($organizations as $organization)<option value="{{ $organization->id }}">{{ $organization->name }}</option>@endforeach</select></div>
                            <div class="sd-field"><label for="existing-route-department">Tujuan departemen</label><select class="form-control" id="existing-route-department" name="service_department_id" required><option value="">Pilih departemen</option>@foreach ($departmentsForForm as $department)<option value="{{ $department->id }}">{{ $department->name }}</option>@endforeach</select></div>
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top:1px solid #edf1f6">
                        <button type="button" class="btn btn-default sd-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn sd-action"><i class="fa fa-save"></i> Simpan aturan</button>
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
                    $('#service-department-modal-title').html('<i class="fa fa-building"></i> Tambah departemen dan petugas');
                    $('#service-department-submit').html('<i class="fa fa-plus"></i> Tambah departemen');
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
                    $('#service-department-modal-title').html('<i class="fa fa-users"></i> Kelola petugas — ' + $('<div>').text($button.data('name')).html());
                    $('#service-department-submit').html('<i class="fa fa-save"></i> Simpan petugas');
                    $newDepartmentFields.hide();
                    $('#department-name, #department-code').prop('required', false).prop('disabled', true);
                    $memberSelect.val(selectedIds).trigger('change');
                });

                $modal.on('hidden.bs.modal', resetDepartmentModal);
            });
        }
    </script>
@endsection
