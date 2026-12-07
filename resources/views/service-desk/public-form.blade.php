@extends('service-desk.public-layout')

@section('title', 'Ajukan Bantuan | MHIS HUB Service Desk')

@section('content')
<header class="sd-public-hero"><h1>Ada yang bisa kami bantu?</h1><p>Kirim pertanyaan atau permintaan bantuan kepada tim sekolah.</p></header>
<div class="sd-public-body">
    <div class="sd-public-note"><strong>Untuk orang tua/wali murid.</strong> Isi informasi kontak dengan benar. Setelah mengirim, simpan tautan pelacakan yang diberikan agar Anda bisa melihat perkembangan dan membalas pesan tim.</div>
    @if ($errors->any())<div class="sd-public-alert"><strong>Periksa kembali formulir:</strong><ul style="margin:6px 0 0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ route('service-desk.parent.store') }}">
        @csrf
        <div class="sd-public-grid">
            <div class="sd-public-field"><label for="requester_name">Nama orang tua/wali *</label><input id="requester_name" name="requester_name" value="{{ old('requester_name') }}" maxlength="150" required autocomplete="name"></div>
            <div class="sd-public-field"><label for="branch_id">Sekolah / cabang *</label><select id="branch_id" name="branch_id" required><option value="">Pilih cabang</option>@foreach ($branches as $branch)<option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>{{ $branch->name }}</option>@endforeach</select></div>
            <div class="sd-public-field"><label for="requester_email">Email</label><input id="requester_email" name="requester_email" type="email" value="{{ old('requester_email') }}" maxlength="190" autocomplete="email" placeholder="nama@email.com"></div>
            <div class="sd-public-field"><label for="requester_phone">Nomor WhatsApp / telepon</label><input id="requester_phone" name="requester_phone" value="{{ old('requester_phone') }}" maxlength="50" autocomplete="tel" placeholder="+62..."></div>
            <div class="sd-public-field"><label for="student_name">Nama siswa (opsional)</label><input id="student_name" name="student_name" value="{{ old('student_name') }}" maxlength="150"></div>
            <div class="sd-public-field"><label for="student_class">Kelas (opsional)</label><input id="student_class" name="student_class" value="{{ old('student_class') }}" maxlength="100" placeholder="Contoh: Grade 4A"></div>
            <div class="sd-public-field full"><label for="service_category_id">Jenis bantuan *</label><select id="service_category_id" name="service_category_id" required><option value="">Pilih jenis bantuan</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('service_category_id') == $category->id)>{{ $category->name }}</option>@endforeach</select></div>
            <div class="sd-public-field full"><label for="subject">Ringkasan kebutuhan *</label><input id="subject" name="subject" value="{{ old('subject') }}" maxlength="180" required placeholder="Contoh: Pertanyaan tentang jadwal kegiatan sekolah"></div>
            <div class="sd-public-field full"><label for="description">Pesan / detail yang perlu kami ketahui *</label><textarea id="description" name="description" maxlength="10000" required placeholder="Tuliskan pertanyaan atau bantuan yang diperlukan...">{{ old('description') }}</textarea></div>
            <div class="sd-public-field full"><label for="location_label">Lokasi terkait (opsional)</label><input id="location_label" name="location_label" value="{{ old('location_label') }}" maxlength="180" placeholder="Contoh: Gedung atau ruang"></div>
        </div>
        <div class="sd-public-note">Jangan masukkan informasi sensitif yang tidak diperlukan. Informasi kontak dan detail siswa hanya digunakan untuk menindaklanjuti request ini.</div>
        <button type="submit" class="sd-public-btn">Kirim permintaan</button>
    </form>
</div>
@endsection
