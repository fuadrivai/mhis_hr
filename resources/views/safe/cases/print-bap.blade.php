<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Attachment 2 — Official Investigation Report ({{ $report->ticket_code }})</title>
    <style>
        body { font-family: Arial, sans-serif; color: #111; font-size: 12.5px; margin: 20px; line-height: 1.5; }
        .doc-box { border: 2px solid #222; padding: 18px; max-width: 820px; margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #7d1935; padding-bottom: 10px; margin-bottom: 12px; }
        .header img { height: 46px; }
        h2 { margin: 0; font-size: 15px; color: #7d1935; text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #444; padding: 7px 9px; vertical-align: top; text-align: left; }
        .sec { background: #f3f4f6; font-weight: bold; }
        .sig-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 28px; text-align: center; }
        .sig-space { height: 64px; }
        @media print { .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="no-print" style="max-width:820px; margin:0 auto 12px; text-align:right;">
        <button onclick="window.print()">Print / Save PDF</button>
    </div>
    <div class="doc-box">
        <div class="header">
            <img src="{{ asset('images/logo-mh.png') }}" alt="MHIS">
            <div>
                <h2>OFFICIAL INVESTIGATION REPORT (OIR / BAP)</h2>
                <div style="text-align:center; font-size:11px;">SOP-MHIS/SEC-X-001 • Attachment 2 • Case: <strong>{{ $report->ticket_code }}</strong></div>
            </div>
        </div>

        <p>
            On this day, <strong>{{ $bap->investigated_at?->format('l') }}</strong>,
            Date <strong>{{ $bap->investigated_at?->format('d F Y') }}</strong>,
            Time <strong>{{ $bap->investigated_at?->format('H:i') }}</strong>,
            located at Room: <strong>{{ $bap->room }}</strong>,
            MHIS Branch: <strong>{{ $report->branch?->name }}</strong>.
        </p>

        <p>We, the MHIS Safeguarding Team, undersigned here:<br>
            1. {{ $bap->investigator_1_name }}<br>
            @if ($bap->investigator_2_name) 2. {{ $bap->investigator_2_name }} @endif
        </p>

        <table>
            <tr class="sec"><td colspan="2">INVESTIGATED / INTERVIEWED PARTY</td></tr>
            <tr><td style="width:36%;">Name (Initial)</td><td>{{ $bap->subject_initial }}</td></tr>
            <tr><td>Status in the Case</td><td>{{ $bap->subjectRoleLabel() }}</td></tr>
            <tr><td>Class / Position</td><td>{{ $bap->subject_class_or_position ?? '-' }}</td></tr>
            <tr><td>Companion (if any)</td><td>{{ $bap->companion_name ?? '-' }} {{ $bap->companion_relation ? '(' . $bap->companion_relation . ')' : '' }}</td></tr>

            <tr class="sec"><td colspan="2">OUTCOME OF Q&amp;A / INFORMATION PROVIDED</td></tr>
            <tr><td>1. Whereabouts at the time the incident occurred</td><td style="white-space:pre-line;">{{ $bap->q1_whereabouts }}</td></tr>
            <tr><td>2. Actions observed / experienced / taken</td><td style="white-space:pre-line;">{{ $bap->q2_actions }}</td></tr>
            <tr><td>3. Other witnesses present</td><td style="white-space:pre-line;">{{ $bap->q3_witnesses ?? '-' }}</td></tr>
        </table>

        <p style="margin-top:14px; font-style:italic; font-size:11.5px;">
            This official investigation record has been prepared truthfully, without any coercion from any party, and its confidentiality shall be maintained.
        </p>

        <div class="sig-grid">
            <div>
                <div><strong>Investigator / Safeguarding Team</strong></div>
                <div class="sig-space"></div>
                <div>({{ $bap->investigator_1_name }})</div>
            </div>
            <div>
                <div><strong>Investigated Party / Companion</strong></div>
                <div class="sig-space"></div>
                <div>({{ $bap->subject_initial }})</div>
            </div>
        </div>
    </div>
</body>
</html>
