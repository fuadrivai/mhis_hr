@extends('layouts.main-layout')

@section('content-class')
    @include('service-desk._styles')
@endsection

@section('content-child')
<div class="col-md-12 sd-page">
    @include('service-desk._navigation')
    <div class="sd-hero"><div><h1>Need help?</h1><p>Describe your issue and the right team will receive your request.</p></div></div>
    <div class="sd-card">
        <div class="sd-card-head"><h2><i class="fa fa-edit"></i> New request form</h2><span class="sd-muted">Usually takes just 2 minutes</span></div>
        <div class="sd-card-body">
            @if ($errors->any())<div class="alert alert-danger"><strong>Please review the following fields:</strong><ul style="margin:8px 0 0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <div class="sd-help" style="margin-bottom:18px"><i class="fa fa-info-circle"></i> Choose the category that best matches your issue. Your request will be sent to the appropriate team and transferred if needed.</div>
            <form method="POST" action="{{ route('service-desk.requests.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="sd-grid">
                    <div class="sd-field">
                        <label for="service_category_id">Support category <span class="text-danger">*</span></label>
                        <select class="form-control" id="service_category_id" name="service_category_id" required>
                            <option value="">Select a category</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('service_category_id') == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sd-field">
                        <label for="service_subcategory_id">Support subcategory <span class="text-danger">*</span></label>
                        <select class="form-control" id="service_subcategory_id" name="service_subcategory_id" required>
                            <option value="">Select a subcategory</option>
                            @foreach ($categories as $category)
                                @foreach ($category->subcategories as $subcategory)
                                    <option value="{{ $subcategory->id }}" data-category-id="{{ $category->id }}" @selected(old('service_subcategory_id') == $subcategory->id)>{{ $subcategory->name }} - {{ $category->name }}</option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>
                    <div class="sd-field">
                        <label for="branch_id">Destination branch <span class="text-danger">*</span></label>
                        <select class="form-control" id="branch_id" name="branch_id" required>
                            <option value="">Select a branch</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected(old('branch_id', $defaultBranchId) == $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                        <small class="sd-muted">Defaults to your employment branch. Select another branch if needed.</small>
                    </div>
                    <div class="sd-field" style="grid-column:1/-1">
                        <label for="subject">Issue summary <span class="text-danger">*</span></label>
                        <input class="form-control" id="subject" name="subject" maxlength="180" required value="{{ old('subject') }}" placeholder="Example: Wi-Fi in the staff room is not connecting">
                    </div>
                    <div class="sd-field" style="grid-column:1/-1">
                        <label for="description">Describe the issue <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="description" name="description" required maxlength="10000" placeholder="What happened? When did it start? What have you tried?">{{ old('description') }}</textarea>
                    </div>
                    <div class="sd-field" style="grid-column:1/-1">
                        <label for="location_label">Location (optional)</label>
                        <input class="form-control" id="location_label" name="location_label" maxlength="180" value="{{ old('location_label') }}" placeholder="Example: Secondary building, floor 2, room 201">
                    </div>
                    <div class="sd-field" style="grid-column:1/-1">
                        <label for="attachments">Supporting files (optional)</label>
                        <input class="form-control" style="padding:8px 10px" type="file" id="attachments" name="attachments[]" accept="application/pdf,image/jpeg,image/png,image/webp,image/gif" multiple>
                        <small class="sd-muted">Choose one or more files. Maximum 5 MB per file. Formats: PDF, JPG, JPEG, PNG, WEBP, or GIF.</small>
                        <div id="attachment-preview" class="sd-attachment-previews" aria-live="polite"></div>
                    </div>
                </div>
                <div class="text-right" style="margin-top:20px"><a class="btn btn-default sd-secondary" href="{{ route('service-desk.index') }}">Cancel</a> <button type="submit" class="btn sd-action"><i class="fa fa-paper-plane"></i> Submit request</button></div>
            </form>
        </div>
    </div>
</div>
@include('service-desk._subcategory-script')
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
                image.alt = `Preview ${file.name}`;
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
                warning.textContent = 'Exceeds the 5 MB limit';
                card.appendChild(warning);
            }

            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.className = 'sd-attachment-remove';
            removeButton.textContent = 'Remove file';
            removeButton.setAttribute('aria-label', `Remove ${file.name} from attachments`);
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
