<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Attachment 1 — Reporting Form ({{ $report->ticket_code }})</title>
    <style>
        body { font-family: Arial, sans-serif; color: #111; font-size: 12.5px; margin: 20px; }
        .no-print { margin-bottom: 14px; }
        .doc-box { border: 2px solid #222; padding: 16px; max-width: 820px; margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #7d1935; padding-bottom: 10px; margin-bottom: 12px; }
        .header img { height: 46px; }
        h2 { margin: 0; font-size: 15px; color: #7d1935; text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #444; padding: 7px 9px; vertical-align: top; text-align: left; }
        .sec { background: #f3f4f6; font-weight: bold; }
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
                <h2>REPORTING FORM OF ALLEGED CHILD PROTECTION VIOLATION (CONFIDENTIAL)</h2>
                <div style="text-align:center; font-size:11px;">SOP-MHIS/SEC-X-001 • Attachment 1 • Ticket Code: <strong>{{ $report->ticket_code }}</strong></div>
            </div>
        </div>

        <table>
            <tr class="sec"><td colspan="2">A. REPORTER INFORMATION</td></tr>
            <tr><td style="width:32%;">Submission Mode</td><td>{{ $report->is_anonymous ? 'Anonymous (Identity Not Recorded)' : 'Open' }}</td></tr>
            <tr><td>Reporter's Name</td><td>{{ $report->is_anonymous ? '-' : $report->reporter_name }}</td></tr>
            <tr><td>Reporter's Status</td><td>{{ \App\Models\SafeReport::REPORTER_STATUSES[$report->reporter_status] ?? $report->reporter_status }}</td></tr>
            <tr><td>Contact No / Email</td><td>{{ $report->is_anonymous ? '-' : $report->reporter_contact }}</td></tr>

            <tr class="sec"><td colspan="2">B. INCIDENT INFORMATION</td></tr>
            <tr><td>Date &amp; Time</td><td>{{ $report->incident_at?->format('d M Y H:i') }}</td></tr>
            <tr><td>Location of Incident</td><td>{{ \App\Models\SafeReport::LOCATION_TYPES[$report->location_type] ?? $report->location_type }} {{ $report->location_detail ? '(' . $report->location_detail . ')' : '' }}</td></tr>
            <tr><td>MHIS Branch / Division</td><td>{{ $report->branch?->name }} / {{ $report->divisionLabels() }}</td></tr>

            <tr class="sec"><td colspan="2">C. INVOLVED PARTIES</td></tr>
            <tr><td>Name of Impacted Person (Initial)</td><td>{{ $report->impacted_initial }} {{ $report->impacted_class ? '(Class: ' . $report->impacted_class . ')' : '' }}</td></tr>
            <tr><td>The Reported Party</td><td>{{ $report->reported_name }} ({{ \App\Models\SafeReport::REPORTED_TYPES[$report->reported_type] ?? $report->reported_type }}) {{ $report->reported_detail ? '- ' . $report->reported_detail : '' }}</td></tr>
            <tr><td>Witnesses</td><td>{{ $report->witnesses ? implode(', ', $report->witnesses) : '-' }}</td></tr>

            <tr class="sec"><td colspan="2">D. INCIDENT CHRONOLOGY</td></tr>
            <tr><td colspan="2" style="white-space:pre-line;">{{ $report->chronology }}</td></tr>

            <tr class="sec"><td colspan="2">E. SUPPORTING EVIDENCE &amp; RECEIPT</td></tr>
            <tr><td>Evidence Types</td><td>{{ $report->evidence_types ? implode(', ', $report->evidence_types) : '-' }}</td></tr>
            <tr>
                <td>Google Drive Evidence Links</td>
                <td>
                    @forelse ($report->evidences as $ev)
                        <div>{{ $ev->evidence_url ?? $ev->original_name }}</div>
                    @empty
                        -
                    @endforelse
                </td>
            </tr>
            <tr><td>Received by Safeguarding Team</td><td>{{ $report->acknowledger?->name ?? 'Pending Acknowledgement' }} {{ $report->acknowledged_at ? 'on ' . $report->acknowledged_at->format('d M Y H:i') : '' }}</td></tr>
        </table>
    </div>
</body>
</html>
