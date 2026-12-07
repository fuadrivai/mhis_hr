@extends('layouts.main-layout')

@section('content-class')
    @include('service-desk._styles')
@endsection

@section('content-child')
<div class="col-md-12 sd-page">
    @include('service-desk._navigation')
    <div class="sd-hero"><div><h1>Butuh bantuan?</h1><p>Ceritakan kendalanya. Tim yang tepat akan menerima request Anda.</p></div></div>
    <div class="sd-card">
        <div class="sd-card-head"><h2><i class="fa fa-edit"></i> Form request baru</h2><span class="sd-muted">Biasanya hanya perlu 2 menit</span></div>
        <div class="sd-card-body">
            @if ($errors->any())<div class="alert alert-danger"><strong>Periksa kembali isian berikut:</strong><ul style="margin:8px 0 0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <div class="sd-help" style="margin-bottom:18px"><i class="fa fa-info-circle"></i> Pilih kategori yang paling mendekati masalah Anda. Request akan diarahkan ke antrean tim terkait dan dapat dialihkan jika perlu.</div>
            <form method="POST" action="{{ route('service-desk.requests.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="sd-grid">
                    <div class="sd-field">
                        <label for="service_category_id">Kategori bantuan <span class="text-danger">*</span></label>
                        <select class="form-control" id="service_category_id" name="service_category_id" required>
                            <option value="">Pilih kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('service_category_id') == $category->id)>{{ $category->name }}{{ $category->parent ? ' · ' . $category->parent->name : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sd-field">
                        <label for="requested_priority">Seberapa mendesak? <span class="text-danger">*</span></label>
                        <select class="form-control" id="requested_priority" name="requested_priority" required>
                            <option value="low" @selected(old('requested_priority') === 'low')>Rendah — masih bisa menunggu</option>
                            <option value="medium" @selected(old('requested_priority', 'medium') === 'medium')>Normal — menghambat pekerjaan</option>
                            <option value="high" @selected(old('requested_priority') === 'high')>Tinggi — menghambat banyak orang</option>
                            <option value="critical" @selected(old('requested_priority') === 'critical')>Kritis — operasional berhenti</option>
                        </select>
                        <small class="sd-muted">Petugas akan meninjau dan mengonfirmasi prioritas.</small>
                    </div>
                    <div class="sd-field" style="grid-column:1/-1">
                        <label for="subject">Ringkasan masalah <span class="text-danger">*</span></label>
                        <input class="form-control" id="subject" name="subject" maxlength="180" required value="{{ old('subject') }}" placeholder="Contoh: Wi-Fi di ruang guru tidak tersambung">
                    </div>
                    <div class="sd-field" style="grid-column:1/-1">
                        <label for="description">Ceritakan detailnya <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="description" name="description" required maxlength="10000" placeholder="Apa yang terjadi? Sejak kapan? Apa yang sudah dicoba?">{{ old('description') }}</textarea>
                    </div>
                    <div class="sd-field" style="grid-column:1/-1">
                        <label for="location_label">Lokasi (opsional)</label>
                        <input class="form-control" id="location_label" name="location_label" maxlength="180" value="{{ old('location_label') }}" placeholder="Contoh: Gedung Secondary, lantai 2, ruang 201">
                    </div>
                    <div class="sd-field" style="grid-column:1/-1">
                        <label for="attachments">Foto pendukung (opsional)</label>
                        <input class="form-control" style="padding:8px 10px" type="file" id="attachments" name="attachments[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
                        <small class="sd-muted">Pilih satu atau beberapa gambar. Maksimal 5 MB untuk setiap gambar. Format: JPG, PNG, WEBP, atau GIF.</small>
                        <div id="attachment-preview" class="sd-attachment-previews" aria-live="polite"></div>
                    </div>
                </div>
                <div class="text-right" style="margin-top:20px"><a class="btn btn-default sd-secondary" href="{{ route('service-desk.index') }}">Batal</a> <button type="submit" class="btn sd-action"><i class="fa fa-paper-plane"></i> Kirim request</button></div>
            </form>
        </div>
    </div>
</div>
<script>
    const attachmentInput = document.getElementById('attachments');
    const attachmentPreview = document.getElementById('attachment-preview');
    let attachmentPreviewUrls = [];
    let selectedAttachments = [];

    function renderAttachmentPreviews() {
        attachmentPreviewUrls.forEach(url => URL.revokeObjectURL(url));
        attachmentPreviewUrls = [];
        while (attachmentPreview.firstChild) {
            attachmentPreview.removeChild(attachmentPreview.firstChild);
        }

        selectedAttachments.forEach((file, index) => {
            const card = document.createElement('div');
            card.className = 'sd-attachment-preview';

            if (file.type.startsWith('image/')) {
                const image = document.createElement('img');
                image.src = URL.createObjectURL(file);
                image.alt = `Pratinjau ${file.name}`;
                attachmentPreviewUrls.push(image.src);
                card.appendChild(image);
            }

            const name = document.createElement('div');
            name.className = 'sd-attachment-name';
            name.textContent = file.name;
            card.appendChild(name);

            const size = document.createElement('div');
            size.className = 'sd-attachment-size';
            size.textContent = `${(file.size / 1024 / 1024).toFixed(2)} MB`;
            card.appendChild(size);

            if (file.size > 5 * 1024 * 1024) {
                const warning = document.createElement('div');
                warning.className = 'sd-attachment-size sd-attachment-invalid';
                warning.textContent = 'Melebihi batas 5 MB';
                card.appendChild(warning);
            }

            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.className = 'sd-attachment-remove';
            removeButton.textContent = 'Hapus gambar';
            removeButton.setAttribute('aria-label', `Hapus ${file.name} dari lampiran`);
            removeButton.addEventListener('click', () => {
                selectedAttachments.splice(index, 1);
                const transfer = new DataTransfer();
                selectedAttachments.forEach(selectedFile => transfer.items.add(selectedFile));
                attachmentInput.files = transfer.files;
                renderAttachmentPreviews();
            });
            card.appendChild(removeButton);

            attachmentPreview.appendChild(card);
        });
    }

    attachmentInput.addEventListener('change', function () {
        selectedAttachments = Array.from(this.files || []);
        renderAttachmentPreviews();
    });
</script>
@endsection
