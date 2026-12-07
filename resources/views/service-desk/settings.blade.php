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

    <div class="sd-grid">
        <div class="sd-card">
            <div class="sd-card-head"><h2><i class="fa fa-building"></i> Tambah departemen</h2></div>
            <div class="sd-card-body">
                <form method="POST" action="{{ route('service-desk.settings.departments.store') }}">@csrf
                    <div class="sd-field"><label for="department-name">Nama departemen</label><input class="form-control" id="department-name" name="name" required maxlength="120" placeholder="Contoh: IT Support"></div>
                    <div class="sd-field" style="margin-top:12px"><label for="department-code">Kode unik</label><input class="form-control" id="department-code" name="code" required maxlength="40" pattern="[A-Za-z0-9_-]+" placeholder="Contoh: IT"></div>
                    <button class="btn sd-action" style="margin-top:14px" type="submit">Tambah departemen</button>
                </form>
            </div>
        </div>
        <div class="sd-card">
            <div class="sd-card-head"><h2><i class="fa fa-tags"></i> Tambah kategori</h2></div>
            <div class="sd-card-body">
                <form method="POST" action="{{ route('service-desk.settings.categories.store') }}">@csrf
                    <div class="sd-field"><label for="category-name">Nama kategori</label><input class="form-control" id="category-name" name="name" required maxlength="120" placeholder="Contoh: Email"></div>
                    <div class="sd-field" style="margin-top:12px"><label for="parent_id">Kategori utama (opsional)</label><select class="form-control" id="parent_id" name="parent_id"><option value="">Jadikan kategori utama</option>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></div>
                    <div class="sd-field" style="margin-top:12px"><label for="default_department_id">Departemen tujuan default</label><select class="form-control" id="default_department_id" name="default_department_id"><option value="">General Queue</option>@foreach ($departmentsForForm as $department)<option value="{{ $department->id }}">{{ $department->name }}</option>@endforeach</select></div>
                    <div class="sd-field" style="margin-top:12px"><label for="description">Keterangan singkat</label><input class="form-control" id="description" name="description" maxlength="500" placeholder="Bantuan untuk kendala email"></div>
                    <div class="sd-field" style="margin-top:12px"><label for="sort_order">Urutan tampilan</label><input class="form-control" id="sort_order" name="sort_order" type="number" min="0" max="65535" value="0"></div>
                    <label style="display:block;margin:12px 0"><input type="checkbox" name="allow_parent" value="1"> Tersedia untuk orang tua/wali</label>
                    <button class="btn sd-action" type="submit">Tambah kategori</button>
                </form>
            </div>
        </div>
    </div>

    <div class="sd-card">
        <div class="sd-card-head"><h2><i class="fa fa-sitemap"></i> Departemen dan petugas</h2><span class="sd-muted">Pilih karyawan yang dapat melihat dan menangani antrean.</span></div>
        <div class="sd-card-body">
            @forelse ($departments as $department)
                <div style="padding:0 0 18px;margin:0 0 18px;border-bottom:1px solid #edf1f6">
                    <h3 style="font-size:15px;font-weight:800;margin:0 0 4px">{{ $department->name }} <small class="sd-muted">{{ $department->code }}</small></h3>
                    <p class="sd-muted">{{ $department->members->count() }} petugas terdaftar</p>
                    <form method="POST" action="{{ route('service-desk.settings.members.store', $department) }}">@csrf
                        <div class="sd-grid">
                            <div class="sd-field"><label for="role-{{ $department->id }}">Peran anggota yang dipilih</label><select class="form-control" id="role-{{ $department->id }}" name="role"><option value="staff">Petugas</option><option value="supervisor">Supervisor</option></select></div>
                            <div class="sd-help"><strong>Catatan:</strong> pilih beberapa karyawan sekaligus. Saat disimpan, pilihan ini menggantikan daftar petugas departemen saat ini.</div>
                        </div>
                        <div class="sd-field" style="margin-top:14px">
                            <label for="department-members-{{ $department->id }}">Pilih petugas</label>
                            <select class="form-control sd-member-select" id="department-members-{{ $department->id }}" name="user_ids[]" multiple="multiple" data-placeholder="Cari dan pilih karyawan">
                            @foreach ($employees as $employee)
                                @php($currentMembership = $department->members->firstWhere('user_id', $employee->user_id))
                                <option value="{{ $employee->user_id }}" @selected($currentMembership)>{{ $employee->user->name }} - {{ $employee->employment?->organization?->name ?? 'Organisasi belum diatur' }} - {{ $employee->employment?->branch?->name ?? 'Cabang belum diatur' }}</option>
                            @endforeach
                            </select>
                            <small class="sd-muted">Cari berdasarkan nama, organisasi, atau cabang. Anggota saat ini sudah terpilih.</small>
                        </div>
                        <button class="btn btn-default sd-secondary" type="submit">Simpan petugas</button>
                    </form>
                </div>
            @empty
                <p class="sd-muted">Belum ada departemen.</p>
            @endforelse
        </div>
    </div>

    <div class="sd-card">
        <div class="sd-card-head"><h2><i class="fa fa-random"></i> Aturan routing per cabang</h2><span class="sd-muted">Aturan khusus mengalahkan departemen default kategori.</span></div>
        <div class="sd-card-body">
            <form method="POST" action="{{ route('service-desk.settings.routing.store') }}" class="sd-grid">
                @csrf
                <div class="sd-field"><label for="route-category">Kategori</label><select class="form-control" id="route-category" name="service_category_id" required><option value="">Pilih kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></div>
                <div class="sd-field"><label for="route-branch">Cabang (opsional)</label><select class="form-control" id="route-branch" name="branch_id"><option value="">Semua cabang</option>@foreach ($branches as $branch)<option value="{{ $branch->id }}">{{ $branch->name }}</option>@endforeach</select></div>
                <div class="sd-field"><label for="route-organization">Organisasi (opsional)</label><select class="form-control" id="route-organization" name="organization_id"><option value="">Semua organisasi</option>@foreach ($organizations as $organization)<option value="{{ $organization->id }}">{{ $organization->name }}</option>@endforeach</select></div>
                <div class="sd-field"><label for="route-department">Tujuan departemen</label><select class="form-control" id="route-department" name="service_department_id" required><option value="">Pilih departemen</option>@foreach ($departmentsForForm as $department)<option value="{{ $department->id }}">{{ $department->name }}</option>@endforeach</select></div>
                <div style="grid-column:1/-1"><button class="btn sd-action" type="submit">Simpan aturan routing</button></div>
            </form>
            <div class="table-responsive" style="margin-top:20px">
                <table class="table sd-table">
                    <thead><tr><th>Kategori</th><th>Cakupan</th><th>Departemen tujuan</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($routingRules as $rule)
                        <tr>
                            <td>{{ $rule->category?->name }}</td>
                            <td>{{ $rule->branch?->name ?? 'Semua cabang' }} · {{ $rule->organization?->name ?? 'Semua organisasi' }}</td>
                            <td>{{ $rule->department?->name }}</td>
                            <td class="text-right"><form method="POST" action="{{ route('service-desk.settings.routing.destroy', $rule) }}" onsubmit="return confirm('Hapus aturan routing ini?')">@csrf @method('DELETE')<button class="btn btn-xs btn-danger" type="submit">Hapus</button></form></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="sd-muted">Belum ada aturan khusus. Sistem menggunakan departemen default setiap kategori atau General Queue.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="sd-card">
        <div class="sd-card-head"><h2><i class="fa fa-list"></i> Kategori dan routing</h2></div>
        <div class="sd-card-body">
            @foreach ($categories as $category)
                <form method="POST" action="{{ route('service-desk.settings.categories.update', $category) }}" class="sd-grid" style="padding:12px 0;border-bottom:1px solid #edf1f6;align-items:end">
                    @csrf @method('PUT')
                    <div><strong>{{ $category->name }}</strong>@if ($category->parent)<div class="sd-muted">Subkategori dari {{ $category->parent->name }}</div>@endif</div>
                    <div class="sd-field"><label for="department-{{ $category->id }}">Rutekan ke departemen</label><select class="form-control" id="department-{{ $category->id }}" name="default_department_id"><option value="">General Queue</option>@foreach ($departmentsForForm as $department)<option value="{{ $department->id }}" @selected($category->default_department_id === $department->id)>{{ $department->name }}</option>@endforeach</select></div>
                    <div class="sd-field"><label for="sort-{{ $category->id }}">Urutan</label><input class="form-control" id="sort-{{ $category->id }}" name="sort_order" type="number" min="0" max="65535" value="{{ $category->sort_order }}" required></div>
                    <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
                        <label style="font-weight:600"><input type="checkbox" name="allow_parent" value="1" @checked($category->allow_parent)> Orang tua</label>
                        <label style="font-weight:600"><input type="checkbox" name="is_active" value="1" @checked($category->is_active)> Aktif</label>
                        <button class="btn btn-default sd-secondary" type="submit">Simpan</button>
                    </div>
                </form>
            @endforeach
        </div>
    </div>
</div>
@endsection

@section('content-script')
    <script>
        if (window.jQuery) {
            jQuery(function ($) {
                $('.sd-member-select').each(function () {
                    if ($.fn.select2 && !$(this).hasClass('select2-hidden-accessible')) {
                        $(this).select2({
                            width: '100%',
                            placeholder: $(this).data('placeholder'),
                            closeOnSelect: false
                        });
                    }
                });
            });
        }
    </script>
@endsection
