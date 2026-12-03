@extends('safe.public._layout')

@section('page_title', 'MHIS S.A.F.E. | Report Received')

@push('styles')
<style>
    .receipt-wrap {
        padding: 36px 32px;
        text-align: center;
    }

    .check-circle {
        width: 68px;
        height: 68px;
        margin: 0 auto 16px;
        border-radius: 999px;
        background: var(--sage-soft);
        color: var(--sage);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 32px;
        font-weight: 800;
    }

    .receipt-wrap h1 {
        margin: 0 0 8px;
        color: var(--sage-dark);
        font-size: 28px;
    }

    .receipt-wrap p {
        margin: 0 auto;
        max-width: 540px;
        color: var(--muted);
    }

    .ticket-card {
        margin: 26px auto;
        max-width: 520px;
        padding: 24px;
        border-radius: 20px;
        background: linear-gradient(135deg, #f3faf8 0%, #fffdf8 100%);
        border: 2px dashed #9fd0c6;
    }

    .ticket-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
        margin-bottom: 16px;
    }

    .ticket-box {
        padding: 14px;
        border-radius: 14px;
        background: #ffffff;
        border: 1px solid var(--border);
    }

    .ticket-box small {
        display: block;
        color: var(--muted);
        font-size: 11.5px;
        text-transform: uppercase;
        letter-spacing: 0.06em;
    }

    .ticket-box strong {
        display: block;
        margin-top: 4px;
        font-size: 20px;
        color: var(--maroon);
        letter-spacing: 0.05em;
    }

    .warning-note {
        padding: 12px 14px;
        border-radius: 12px;
        background: var(--amber-soft);
        border: 1px solid #f7d3a8;
        color: #7c2d12;
        font-size: 13px;
        text-align: left;
    }

    .actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 12px;
        margin-top: 22px;
    }

    .btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 22px;
        border-radius: 12px;
        border: 0;
        background: var(--sage);
        color: #fff;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
    }

    .btn-outline {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 20px;
        border-radius: 12px;
        border: 1px solid var(--border);
        background: #fff;
        color: var(--ink);
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
    }

    @media (max-width: 540px) {
        .receipt-wrap { padding: 26px 18px; }
        .ticket-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
<section class="card">
    <div class="receipt-wrap">
        <div class="check-circle">&#10003;</div>
        <h1>Thank You for Speaking Up</h1>
        <p>
            Your report has been securely received and routed to the <strong>{{ $receipt['branch_name'] }}</strong> Safeguarding Team ({{ $receipt['division_name'] ?? 'Cross-Division' }}).
        </p>

        @if (!empty($receipt['has_urgent_injury']))
            <div class="warning-note" style="max-width:520px; margin:18px auto 0;">
                <strong>Urgent Priority Active:</strong>
                <span>
                    The Safeguarding Team received your urgent flag. If someone is injured right now, please reach out to the school clinic, nearest teacher, or security immediately.
                </span>
            </div>
        @endif

        <div class="ticket-card">
            <div class="ticket-grid">
                <div class="ticket-box">
                    <small>Ticket Code</small>
                    <strong id="ticketCodeVal">{{ $receipt['ticket_code'] }}</strong>
                </div>
                <div class="ticket-box">
                    <small>Secret PIN</small>
                    <strong id="ticketPinVal">{{ $receipt['plain_pin'] }}</strong>
                </div>
            </div>

            <div class="warning-note">
                Please save or take a screenshot of this Ticket Code and PIN. For your privacy, the PIN is only shown once and is required to track updates or reply to the Safeguarding Team.
            </div>
        </div>

        <div class="actions">
            <button type="button" class="btn-outline" id="copyTicketBtn">Copy Code &amp; PIN</button>
            <a href="{{ route('safe.public.track', ['ticket' => $receipt['ticket_code']]) }}" class="btn-primary">
                Track Report Status &rarr;
            </a>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    document.getElementById('copyTicketBtn').addEventListener('click', function () {
        var code = document.getElementById('ticketCodeVal').textContent.trim();
        var pin = document.getElementById('ticketPinVal').textContent.trim();
        var text = 'MHIS S.A.F.E. Ticket: ' + code + ' | PIN: ' + pin;
        if (navigator.clipboard) {
            navigator.clipboard.writeText(text);
        }
        this.textContent = 'Copied!';
    });
</script>
@endpush
