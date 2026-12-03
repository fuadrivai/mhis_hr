<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>MHIS S.A.F.E. Notification</title>
</head>
<body style="font-family: Arial, sans-serif; background:#f5f7f6; padding:24px; color:#1f2933;">
    <div style="max-width:580px; margin:0 auto; background:#ffffff; border:1px solid #dce5e2; border-radius:12px; overflow:hidden;">
        <div style="background:#147d6f; color:#ffffff; padding:18px 24px;">
            <div style="font-size:12px; letter-spacing:0.08em; text-transform:uppercase; opacity:0.9;">MHIS S.A.F.E. Safeguarding Alert</div>
            <h2 style="margin:6px 0 0; font-size:20px;">New Report Requires Initial Response</h2>
        </div>
        <div style="padding:22px 24px; line-height:1.6; font-size:14px;">
            <p style="margin-top:0;">Dear <strong>{{ $recipientPic->user?->name ?? 'Safeguarding Team' }}</strong> ({{ $recipientPic->roleLabel() }}),</p>
            <p>A new report has been submitted through the <strong>MHIS S.A.F.E.</strong> channel with the following routing summary:</p>

            <table style="width:100%; border-collapse:collapse; margin:16px 0; font-size:13px;">
                <tr>
                    <td style="padding:8px 10px; border:1px solid #e5ece9; background:#f8faf9; width:40%;"><strong>Ticket Code</strong></td>
                    <td style="padding:8px 10px; border:1px solid #e5ece9;"><strong>{{ $report->ticket_code }}</strong></td>
                </tr>
                <tr>
                    <td style="padding:8px 10px; border:1px solid #e5ece9; background:#f8faf9;"><strong>Branch</strong></td>
                    <td style="padding:8px 10px; border:1px solid #e5ece9;">{{ $report->branch?->name ?? '-' }}</td>
                </tr>
                <tr>
                    <td style="padding:8px 10px; border:1px solid #e5ece9; background:#f8faf9;"><strong>Division / Unit</strong></td>
                    <td style="padding:8px 10px; border:1px solid #e5ece9;">{{ $report->divisionLabels() }}</td>
                </tr>
                <tr>
                    <td style="padding:8px 10px; border:1px solid #e5ece9; background:#f8faf9;"><strong>Urgency Status</strong></td>
                    <td style="padding:8px 10px; border:1px solid #e5ece9;">
                        {{ $report->has_urgent_injury ? 'URGENT (Immediate Physical/Medical Intervention Required)' : 'Standard (Phase 1 Initial Response SLA <= 24 Hours)' }}
                    </td>
                </tr>
                @if ($report->has_conflict_of_interest)
                <tr>
                    <td style="padding:8px 10px; border:1px solid #e5ece9; background:#fff7ed;"><strong>Escalation Notice</strong></td>
                    <td style="padding:8px 10px; border:1px solid #e5ece9; color:#9a3412;">Involves internal staff or potential conflict of interest (escalated to Secretariat/Foundation).</td>
                </tr>
                @endif
            </table>

            <p style="background:#f8faf9; border-left:4px solid #147d6f; padding:10px 14px; font-size:12.5px; color:#52606d;">
                To maintain strict confidentiality under <strong>SOP-MHIS/SEC-X-001</strong>, incident chronology and party identities are not included in this email. Please sign in to MHIS HUB to view case details and acknowledge receipt.
            </p>

            <p style="margin:20px 0 0;">
                <a href="{{ url('/safe/cases/' . $report->id) }}" style="display:inline-block; background:#7d1935; color:#ffffff; text-decoration:none; padding:11px 18px; border-radius:8px; font-weight:bold;">
                    Open MHIS S.A.F.E. Portal
                </a>
            </p>
        </div>
    </div>
</body>
</html>
