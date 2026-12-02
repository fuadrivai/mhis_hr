@extends('safe.public._layout')

@section('page_title', 'MHIS S.A.F.E. | Safe Reporting Form')

@push('styles')
<style>
    .hero {
        padding: 28px 32px 24px;
        background: linear-gradient(135deg, #effaf7 0%, #fffdf9 65%, #fdf2f5 100%);
        border-bottom: 1px solid var(--border);
    }

    .hero-badges {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 12px;
    }

    .badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
    }

    .badge-sage { background: var(--sage-soft); color: var(--sage-dark); }
    .badge-maroon { background: var(--maroon-soft); color: var(--maroon); }

    .hero h1 {
        margin: 0 0 8px;
        color: var(--maroon);
        font-size: clamp(23px, 4vw, 31px);
        line-height: 1.2;
    }

    .hero p {
        margin: 0;
        color: var(--muted);
        font-size: 14.5px;
    }

    .reassure-strip {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
        margin-top: 18px;
    }

    .reassure-item {
        padding: 10px 12px;
        border-radius: 14px;
        background: rgba(255, 255, 255, 0.85);
        border: 1px solid var(--border);
        font-size: 12px;
        color: var(--ink);
    }

    .reassure-item strong {
        display: block;
        color: var(--sage-dark);
        font-size: 12.5px;
    }

    .form-body {
        padding: 26px 32px 34px;
    }

    .alert-danger {
        margin-bottom: 20px;
        padding: 14px 18px;
        border-radius: 14px;
        background: #fff5f5;
        border: 1px solid #fecaca;
        color: #991b1b;
        font-size: 13.5px;
    }

    .alert-danger ul { margin: 6px 0 0; padding-left: 18px; }

    .urgent-banner {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 14px 16px;
        margin-bottom: 24px;
        border-radius: 16px;
        background: var(--amber-soft);
        border: 1px solid #f7d3a8;
        cursor: pointer;
    }

    .urgent-banner input {
        width: 20px;
        height: 20px;
        margin-top: 2px;
        accent-color: var(--amber);
        flex-shrink: 0;
    }

    .urgent-banner strong {
        display: block;
        color: #9a3412;
        font-size: 14px;
    }

    .urgent-banner span {
        font-size: 12.5px;
        color: #7c2d12;
    }

    .section-block {
        margin-bottom: 26px;
        padding: 22px;
        border-radius: 18px;
        background: #fbfdfc;
        border: 1px solid var(--border);
    }

    .section-head {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 16px;
    }

    .section-step {
        width: 30px;
        height: 30px;
        border-radius: 10px;
        background: var(--sage);
        color: #fff;
        font-weight: 800;
        font-size: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .section-head h2 {
        margin: 0;
        font-size: 17px;
        color: var(--ink);
    }

    .section-head p {
        margin: 2px 0 0;
        font-size: 12.5px;
        color: var(--muted);
    }

    .anon-toggle-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
        margin-bottom: 16px;
    }

    .choice-card {
        position: relative;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 14px;
        border-radius: 14px;
        border: 2px solid var(--border);
        background: #ffffff;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .choice-card input {
        margin-top: 3px;
        accent-color: var(--sage);
    }

    .choice-card.selected {
        border-color: var(--sage);
        background: var(--surface-soft);
        box-shadow: 0 6px 16px rgba(20, 125, 111, 0.08);
    }

    .choice-card strong {
        display: block;
        font-size: 14px;
        color: var(--ink);
    }

    .choice-card small {
        display: block;
        font-size: 12px;
        color: var(--muted);
    }

    .chip-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .chip-option {
        position: relative;
    }

    .chip-option input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .chip-label {
        display: inline-flex;
        align-items: center;
        padding: 9px 14px;
        border-radius: 999px;
        border: 1.5px solid var(--border);
        background: #ffffff;
        color: var(--ink);
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .chip-option input:checked + .chip-label {
        border-color: var(--sage);
        background: var(--sage-soft);
        color: var(--sage-dark);
    }

    .grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .field {
        margin-bottom: 14px;
    }

    .field.full {
        grid-column: 1 / -1;
    }

    label.field-label {
        display: block;
        margin-bottom: 6px;
        font-size: 13px;
        font-weight: 700;
        color: #334155;
    }

    .req { color: var(--maroon); }

    .input, select.input, textarea.input {
        width: 100%;
        min-height: 44px;
        padding: 10px 13px;
        border-radius: 12px;
        border: 1.5px solid #d5e0dd;
        background: #ffffff;
        color: var(--ink);
        font: inherit;
        font-size: 14px;
        outline: none;
        transition: border-color 0.15s, box-shadow 0.15s;
    }

    .input:focus, select.input:focus, textarea.input:focus {
        border-color: var(--sage);
        box-shadow: 0 0 0 4px rgba(20, 125, 111, 0.12);
    }

    textarea.input {
        min-height: 120px;
        resize: vertical;
    }

    .locked-box {
        padding: 10px 14px;
        border-radius: 12px;
        background: var(--sage-soft);
        border: 1px solid #b8dfd7;
        color: var(--sage-dark);
        font-weight: 700;
        font-size: 14px;
    }

    .witness-row {
        display: flex;
        gap: 8px;
        margin-bottom: 8px;
    }

    .btn-soft {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 10px;
        border: 1px solid var(--border);
        background: #ffffff;
        color: var(--sage-dark);
        font-weight: 700;
        font-size: 13px;
        cursor: pointer;
    }

    .btn-soft:hover {
        border-color: var(--sage);
        background: var(--sage-soft);
    }

    .upload-zone {
        padding: 18px;
        border-radius: 14px;
        border: 2px dashed #b4d5ce;
        background: #ffffff;
        text-align: center;
    }

    .upload-zone input[type="file"] {
        display: block;
        margin: 10px auto 0;
        max-width: 100%;
        font-size: 13px;
    }

    .submit-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        margin-top: 22px;
    }

    .submit-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 52px;
        padding: 0 28px;
        border: 0;
        border-radius: 14px;
        background: linear-gradient(135deg, var(--sage) 0%, var(--sage-dark) 100%);
        color: #ffffff;
        font: inherit;
        font-size: 15px;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 0 10px 24px rgba(20, 125, 111, 0.24);
        transition: transform 0.15s ease;
    }

    .submit-btn:hover { transform: translateY(-1px); }

    @media (max-width: 640px) {
        .hero { padding: 22px 18px 18px; }
        .form-body { padding: 20px 16px 26px; }
        .section-block { padding: 16px; }
        .reassure-strip, .anon-toggle-grid, .grid-2 { grid-template-columns: 1fr; }
        .submit-btn { width: 100%; }
    }
</style>
@endpush

@section('content')
<section class="card">
    <header class="hero">
        <div class="hero-badges">
            <span class="badge badge-sage">Official MHIS S.A.F.E. Channel</span>
            @if ($channel)
                <span class="badge badge-maroon">{{ $channel->branch?->name }} &bull; {{ $channel->location_label }}</span>
            @endif
        </div>
        <h1>You Are Safe Here. Talk to Us.</h1>
        <p>
            This form empowers students, parents, and our school community to report child protection concerns safely, openly, or 100% anonymously.
        </p>

        <div class="reassure-strip">
            <div class="reassure-item">
                <strong>Protected Privacy</strong>
                <span>Anonymous mode stores no name, contact, or IP address.</span>
            </div>
            <div class="reassure-item">
                <strong>Routed to Division PIC</strong>
                <span>Delivered directly to your branch &amp; division Safeguarding Team.</span>
            </div>
            <div class="reassure-item">
                <strong>Track with Ticket &amp; PIN</strong>
                <span>Receive a Ticket Code to follow progress without revealing identity.</span>
            </div>
        </div>
    </header>

    <div class="form-body">
        @if ($errors->any())
            <div class="alert-danger" role="alert">
                <strong>Please review the following fields:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST"
              action="{{ $channel ? route('safe.public.qr-report.store', $channel->token) : route('safe.public.report.store') }}">
            @csrf

            <label class="urgent-banner">
                <input type="checkbox" name="has_urgent_injury" value="1" @checked(old('has_urgent_injury'))>
                <div>
                    <strong>Is there any physical injury or emergency requiring immediate help?</strong>
                    <span>
                        Check this so the Safeguarding Team prioritizes immediate physical/medical intervention. If urgent, please also alert the nearest teacher, school clinic, or security.
                    </span>
                </div>
            </label>

            {{-- Section A: Reporter Info --}}
            <section class="section-block">
                <div class="section-head">
                    <span class="section-step">A</span>
                    <div>
                        <h2>Reporter Information</h2>
                        <p>Choose whether to submit anonymously or include your contact details.</p>
                    </div>
                </div>

                @php $oldAnon = old('is_anonymous', '1'); @endphp
                <div class="anon-toggle-grid">
                    <label class="choice-card {{ $oldAnon == '1' ? 'selected' : '' }}" data-anon-card="1">
                        <input type="radio" name="is_anonymous" value="1" @checked($oldAnon == '1')>
                        <div>
                            <strong>Submit Anonymously (Recommended)</strong>
                            <small>Name and contact are not stored. You will still receive a Ticket Code &amp; PIN.</small>
                        </div>
                    </label>
                    <label class="choice-card {{ $oldAnon == '0' ? 'selected' : '' }}" data-anon-card="0">
                        <input type="radio" name="is_anonymous" value="0" @checked($oldAnon == '0')>
                        <div>
                            <strong>Include My Identity</strong>
                            <small>Allows the Safeguarding Team to reach out to you directly.</small>
                        </div>
                    </label>
                </div>

                <div class="field">
                    <label class="field-label">Reporter's Status <span class="req">*</span></label>
                    <div class="chip-grid">
                        @foreach ($reporterStatuses as $key => $label)
                            <div class="chip-option">
                                <input type="radio" id="rep_status_{{ $key }}" name="reporter_status" value="{{ $key }}" @checked(old('reporter_status', 'student') === $key) required>
                                <label class="chip-label" for="rep_status_{{ $key }}">{{ $label }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="field" id="reporterStatusOtherWrap" style="{{ old('reporter_status') === 'other' ? '' : 'display:none;' }}">
                    <label class="field-label">Specify Other Status</label>
                    <input type="text" name="reporter_status_other" class="input" value="{{ old('reporter_status_other') }}" placeholder="e.g., Alumni / Visitor / Partner">
                </div>

                <div id="identityFields" class="grid-2" style="{{ $oldAnon == '1' ? 'display:none;' : '' }}">
                    <div class="field">
                        <label class="field-label">Reporter's Name <span class="req">*</span></label>
                        <input type="text" name="reporter_name" id="reporter_name" class="input" value="{{ old('reporter_name') }}" placeholder="Full name">
                    </div>
                    <div class="field">
                        <label class="field-label">Phone / Email <span class="req">*</span></label>
                        <input type="text" name="reporter_contact" id="reporter_contact" class="input" value="{{ old('reporter_contact') }}" placeholder="Active WhatsApp or email">
                    </div>
                </div>
            </section>

            {{-- Section B: Incident Info & Division Routing --}}
            <section class="section-block">
                <div class="section-head">
                    <span class="section-step">B</span>
                    <div>
                        <h2>Incident Information &amp; Division</h2>
                        <p>Your report will be routed automatically to the relevant branch and division Safeguarding PIC.</p>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="field">
                        <label class="field-label">MHIS Branch <span class="req">*</span></label>
                        @if ($channel)
                            <div class="locked-box">{{ $channel->branch?->name }}</div>
                        @else
                            <select name="branch_id" id="safeBranchSelect" class="input" required>
                                <option value="">-- Select Branch --</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected((int) old('branch_id', $initialBranchId) === (int) $branch->id)>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>

                    <div class="field full">
                        <label class="field-label">
                            Division / Unit Involved (Select one or more if cross-division) <span class="req">*</span>
                        </label>
                        @php
                            $oldOrgIds = collect(old('organization_ids', []))->map(fn ($id) => (int) $id)->all();
                            $lockedOrgId = ($channel && $channel->organization_id) ? (int) $channel->organization_id : null;
                        @endphp
                        @if ($lockedOrgId)
                            <input type="hidden" name="organization_ids[]" value="{{ $lockedOrgId }}">
                        @endif
                        <div class="chip-grid" id="divisionChipGrid">
                            @foreach ($organizations as $org)
                                @php
                                    $isLocked = $lockedOrgId === (int) $org->id;
                                    $isChecked = $isLocked || in_array((int) $org->id, $oldOrgIds, true);
                                @endphp
                                <div class="chip-option">
                                    <input type="checkbox"
                                           id="org_{{ $org->id }}"
                                           name="organization_ids[]"
                                           value="{{ $org->id }}"
                                           @checked($isChecked)
                                           @disabled($isLocked)>
                                    <label class="chip-label" for="org_{{ $org->id }}">
                                        {{ $org->name }}@if ($isLocked) (QR)@endif
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <small style="display:block; margin-top:6px; color:var(--muted); font-size:12px;">
                            Available divisions adjust per branch. Select more than one if the incident involves multiple divisions.
                        </small>
                    </div>

                    <div class="field">
                        <label class="field-label">Date &amp; Time of Incident <span class="req">*</span></label>
                        <input type="datetime-local" name="incident_at" class="input" value="{{ old('incident_at', now()->format('Y-m-d\TH:i')) }}" required>
                    </div>

                    <div class="field">
                        <label class="field-label">Location Detail (Room / Platform)</label>
                        <input type="text" name="location_detail" class="input" value="{{ old('location_detail') }}" placeholder="e.g., Grade 5B / 2nd Floor Hallway / WhatsApp">
                    </div>

                    <div class="field full">
                        <label class="field-label">Location of Incident <span class="req">*</span></label>
                        <div class="chip-grid">
                            @foreach ($locationTypes as $key => $label)
                                <div class="chip-option">
                                    <input type="radio" id="loc_{{ $key }}" name="location_type" value="{{ $key }}" @checked(old('location_type', 'classroom') === $key) required>
                                    <label class="chip-label" for="loc_{{ $key }}">{{ $label }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>

            {{-- Section C: Involved Parties --}}
            <section class="section-block">
                <div class="section-head">
                    <span class="section-step">C</span>
                    <div>
                        <h2>Involved Parties</h2>
                        <p>You may use initials for the impacted person to protect privacy.</p>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="field">
                        <label class="field-label">Name of Impacted Person (Initial) <span class="req">*</span></label>
                        <input type="text" name="impacted_initial" class="input" value="{{ old('impacted_initial') }}" required placeholder="e.g., A.R. or myself">
                    </div>
                    <div class="field">
                        <label class="field-label">Class (if Student)</label>
                        <input type="text" name="impacted_class" class="input" value="{{ old('impacted_class') }}" placeholder="e.g., Grade 7A">
                    </div>

                    <div class="field full">
                        <label class="field-label">Category of Reported Party <span class="req">*</span></label>
                        <div class="chip-grid">
                            @foreach ($reportedTypes as $key => $label)
                                <div class="chip-option">
                                    <input type="radio" id="rep_type_{{ $key }}" name="reported_type" value="{{ $key }}" @checked(old('reported_type', 'student') === $key) required>
                                    <label class="chip-label" for="rep_type_{{ $key }}">{{ $label }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="field">
                        <label class="field-label">Name of Reported Party <span class="req">*</span></label>
                        <input type="text" name="reported_name" class="input" value="{{ old('reported_name') }}" required placeholder="Known name or identifier">
                    </div>
                    <div class="field">
                        <label class="field-label">Class / Position / Partner Info</label>
                        <input type="text" name="reported_detail" class="input" value="{{ old('reported_detail') }}" placeholder="e.g., Grade 8B / Teacher / Bus Driver">
                    </div>
                </div>

                <div class="field" style="margin-top: 16px;">
                    <label class="field-label">Witnesses (if any)</label>
                    <div id="witnessContainer">
                        @php $oldWitnesses = old('witnesses', ['']); @endphp
                        @foreach ($oldWitnesses as $w)
                            <div class="witness-row">
                                <input type="text" name="witnesses[]" class="input" value="{{ $w }}" placeholder="Witness name / initial">
                                <button type="button" class="btn-soft js-remove-witness">&times;</button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" id="addWitnessBtn" class="btn-soft">+ Add Witness</button>
                </div>
            </section>

            {{-- Section D & E: Chronology & Supporting Evidence --}}
            <section class="section-block">
                <div class="section-head">
                    <span class="section-step">D</span>
                    <div>
                        <h2>Incident Chronology &amp; Supporting Evidence</h2>
                        <p>Briefly explain what happened, how it occurred, and the impact.</p>
                    </div>
                </div>

                <div class="field">
                    <label class="field-label">Incident Chronology <span class="req">*</span></label>
                    <textarea name="chronology" class="input" required minlength="10" placeholder="Describe what happened calmly and clearly...">{{ old('chronology') }}</textarea>
                </div>

                <div class="field">
                    <label class="field-label">Supporting Evidence Type (if any)</label>
                    @php
                        $evidenceOpts = [
                            'photo_video' => 'Photo / Video',
                            'chat_screenshot' => 'Screenshot of Chat / Social Media',
                            'email_screenshot' => 'Screenshot of Email',
                            'document_notes' => 'Document / Notes',
                            'no_physical_evidence' => 'No Physical Evidence',
                        ];
                        $oldEvTypes = old('evidence_types', []);
                    @endphp
                    <div class="chip-grid">
                        @foreach ($evidenceOpts as $key => $label)
                            <div class="chip-option">
                                <input type="checkbox" id="ev_type_{{ $key }}" name="evidence_types[]" value="{{ $key }}" @checked(in_array($key, $oldEvTypes))>
                                <label class="chip-label" for="ev_type_{{ $key }}">{{ $label }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="field">
                    <label class="field-label">Google Drive Evidence Link (Optional, max 5 links)</label>
                    <div id="evidenceLinkContainer">
                        @php $oldEvidenceLinks = old('evidence_links', ['']); @endphp
                        @foreach ($oldEvidenceLinks as $evLink)
                            <div class="witness-row">
                                <input type="url" name="evidence_links[]" class="input" value="{{ $evLink }}" placeholder="https://drive.google.com/file/d/...">
                                <button type="button" class="btn-soft js-remove-evidence-link">&times;</button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" id="addEvidenceLinkBtn" class="btn-soft">+ Add Google Drive Link</button>
                    <small style="display:block; margin-top:6px; color:var(--muted); font-size:12px;">
                        Upload photos, videos, or screenshots to Google Drive, set sharing access so the Safeguarding Team can view it, and paste the link here.
                    </small>
                </div>
            </section>

            <div class="submit-row">
                <div style="font-size:12.5px; color:var(--muted); max-width:460px;">
                    By submitting this form, your report will be promptly handled by the MHIS Safeguarding Team under our Child Protection SOP.
                </div>
                <button type="submit" class="submit-btn">
                    Submit Report Safely &rarr;
                </button>
            </div>
        </form>
    </div>
</section>
@endsection

@push('scripts')
<script>
    (function () {
        var anonRadios = document.querySelectorAll('input[name="is_anonymous"]');
        var identityFields = document.getElementById('identityFields');
        var nameInput = document.getElementById('reporter_name');
        var contactInput = document.getElementById('reporter_contact');

        function syncAnonState() {
            var selected = document.querySelector('input[name="is_anonymous"]:checked');
            var isAnon = selected && selected.value === '1';

            document.querySelectorAll('[data-anon-card]').forEach(function (card) {
                card.classList.toggle('selected', card.getAttribute('data-anon-card') === (isAnon ? '1' : '0'));
            });

            identityFields.style.display = isAnon ? 'none' : 'grid';
            nameInput.required = !isAnon;
            contactInput.required = !isAnon;
            if (isAnon) {
                nameInput.value = '';
                contactInput.value = '';
            }
        }

        anonRadios.forEach(function (radio) {
            radio.addEventListener('change', syncAnonState);
        });
        syncAnonState();

        var otherWrap = document.getElementById('reporterStatusOtherWrap');
        document.querySelectorAll('input[name="reporter_status"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                otherWrap.style.display = (radio.value === 'other' && radio.checked) ? 'block' : 'none';
            });
        });

        var witnessContainer = document.getElementById('witnessContainer');
        document.getElementById('addWitnessBtn').addEventListener('click', function () {
            var row = document.createElement('div');
            row.className = 'witness-row';
            row.innerHTML = '<input type="text" name="witnesses[]" class="input" placeholder="Witness name / initial">' +
                            '<button type="button" class="btn-soft js-remove-witness">&times;</button>';
            witnessContainer.appendChild(row);
        });

        witnessContainer.addEventListener('click', function (e) {
            if (e.target.classList.contains('js-remove-witness')) {
                var rows = witnessContainer.querySelectorAll('.witness-row');
                if (rows.length > 1) {
                    e.target.closest('.witness-row').remove();
                } else {
                    e.target.closest('.witness-row').querySelector('input').value = '';
                }
            }
        });

        var evidenceLinkContainer = document.getElementById('evidenceLinkContainer');
        document.getElementById('addEvidenceLinkBtn').addEventListener('click', function () {
            var rows = evidenceLinkContainer.querySelectorAll('.witness-row');
            if (rows.length >= 5) {
                return;
            }
            var row = document.createElement('div');
            row.className = 'witness-row';
            row.innerHTML = '<input type="url" name="evidence_links[]" class="input" placeholder="https://drive.google.com/file/d/...">' +
                            '<button type="button" class="btn-soft js-remove-evidence-link">&times;</button>';
            evidenceLinkContainer.appendChild(row);
        });

        evidenceLinkContainer.addEventListener('click', function (e) {
            if (e.target.classList.contains('js-remove-evidence-link')) {
                var rows = evidenceLinkContainer.querySelectorAll('.witness-row');
                if (rows.length > 1) {
                    e.target.closest('.witness-row').remove();
                } else {
                    e.target.closest('.witness-row').querySelector('input').value = '';
                }
            }
        });

        var branchSelect = document.getElementById('safeBranchSelect');
        var divisionGrid = document.getElementById('divisionChipGrid');
        var branchDivisionMap = @json($branchDivisionMap);

        if (branchSelect && divisionGrid) {
            branchSelect.addEventListener('change', function () {
                var branchId = branchSelect.value;
                var list = branchDivisionMap[branchId] || [];
                var currentlyChecked = Array.prototype.slice.call(
                    divisionGrid.querySelectorAll('input[type="checkbox"]:checked')
                ).map(function (el) { return String(el.value); });

                divisionGrid.innerHTML = '';
                if (!list.length) {
                    divisionGrid.innerHTML = '<span style="font-size:13px; color:var(--muted);">Please select a branch first to load available divisions.</span>';
                    return;
                }

                list.forEach(function (org) {
                    var wrap = document.createElement('div');
                    wrap.className = 'chip-option';

                    var input = document.createElement('input');
                    input.type = 'checkbox';
                    input.id = 'org_' + org.id;
                    input.name = 'organization_ids[]';
                    input.value = org.id;
                    if (currentlyChecked.indexOf(String(org.id)) !== -1) {
                        input.checked = true;
                    }

                    var label = document.createElement('label');
                    label.className = 'chip-label';
                    label.setAttribute('for', 'org_' + org.id);
                    label.textContent = org.name;

                    wrap.appendChild(input);
                    wrap.appendChild(label);
                    divisionGrid.appendChild(wrap);
                });
            });
        }
    })();
</script>
@endpush
