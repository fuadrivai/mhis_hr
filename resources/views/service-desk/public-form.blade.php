@extends('service-desk.public-layout')

@section('title', 'Request Support | MHIS HUB Service Desk')

@section('content')
<header class="sd-public-hero"><h1>How can we help?</h1><p>Send a question or support request to the school team.</p></header>
<div class="sd-public-body">
    <div class="sd-public-note"><strong>For parents and guardians.</strong> Enter your contact details accurately. After submitting, save the tracking link so you can follow progress and reply to the team.</div>
    @if ($errors->any())<div class="sd-public-alert"><strong>Please review the form:</strong><ul style="margin:6px 0 0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ route('service-desk.parent.store') }}">
        @csrf
        <div class="sd-public-grid">
            <div class="sd-public-field"><label for="requester_name">Parent/guardian name *</label><input id="requester_name" name="requester_name" value="{{ old('requester_name') }}" maxlength="150" required autocomplete="name"></div>
            <div class="sd-public-field"><label for="branch_id">School / branch *</label><select id="branch_id" name="branch_id" required><option value="">Select a branch</option>@foreach ($branches as $branch)<option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>{{ $branch->name }}</option>@endforeach</select></div>
            <div class="sd-public-field"><label for="requester_email">Email</label><input id="requester_email" name="requester_email" type="email" value="{{ old('requester_email') }}" maxlength="190" autocomplete="email" placeholder="name@email.com"></div>
            <div class="sd-public-field"><label for="requester_phone">WhatsApp / phone number</label><input id="requester_phone" name="requester_phone" value="{{ old('requester_phone') }}" maxlength="50" autocomplete="tel" placeholder="+62..."></div>
            <div class="sd-public-field"><label for="student_name">Student name (optional)</label><input id="student_name" name="student_name" value="{{ old('student_name') }}" maxlength="150"></div>
            <div class="sd-public-field"><label for="student_class">Class (optional)</label><input id="student_class" name="student_class" value="{{ old('student_class') }}" maxlength="100" placeholder="Example: Grade 4A"></div>
            <div class="sd-public-field full"><label for="service_category_id">Type of support *</label><select id="service_category_id" name="service_category_id" required><option value="">Select a support type</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('service_category_id') == $category->id)>{{ $category->name }}</option>@endforeach</select></div>
            <div class="sd-public-field full"><label for="service_subcategory_id">Support subcategory *</label><select id="service_subcategory_id" name="service_subcategory_id" required><option value="">Select a subcategory</option>@foreach ($categories as $category)@foreach ($category->subcategories as $subcategory)<option value="{{ $subcategory->id }}" data-category-id="{{ $category->id }}" @selected(old('service_subcategory_id') == $subcategory->id)>{{ $subcategory->name }} - {{ $category->name }}</option>@endforeach @endforeach</select></div>
            <div class="sd-public-field full"><label for="subject">Request summary *</label><input id="subject" name="subject" value="{{ old('subject') }}" maxlength="180" required placeholder="Example: A question about the school activities schedule"></div>
            <div class="sd-public-field full"><label for="description">Message / details we should know *</label><textarea id="description" name="description" maxlength="10000" required placeholder="Describe your question or the help you need...">{{ old('description') }}</textarea></div>
            <div class="sd-public-field full"><label for="location_label">Related location (optional)</label><input id="location_label" name="location_label" value="{{ old('location_label') }}" maxlength="180" placeholder="Example: Building or room"></div>
        </div>
        <div class="sd-public-note">Do not include unnecessary sensitive information. Contact and student details are used only to follow up on this request.</div>
        <button type="submit" class="sd-public-btn">Submit request</button>
    </form>
</div>
@include('service-desk._subcategory-script')
@endsection
