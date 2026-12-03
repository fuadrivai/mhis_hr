@extends('safe.public._layout')

@section('page_title', 'MHIS S.A.F.E. | Track Report')

@push('styles')
<style>
    .track-head {
        padding: 26px 32px 20px;
        background: linear-gradient(135deg, #effaf7 0%, #ffffff 100%);
        border-bottom: 1px solid var(--border);
    }

    .track-head h1 {
        margin: 0 0 6px;
        color: var(--maroon);
        font-size: 26px;
    }

    .track-head p {
        margin: 0;
        color: var(--muted);
        font-size: 14px;
    }

    .track-body {
        padding: 26px 32px 34px;
    }

    .lookup-form {
        display: grid;
        grid-template-columns: 1fr 180px auto;
        gap: 12px;
        align-items: end;
        padding: 18px;
        border-radius: 16px;
        background: #f8fbfa;
        border: 1px solid var(--border);
    }

    .field label {
        display: block;
        margin-bottom: 6px;
        font-size: 12.5px;
        font-weight: 700;
        color: #334155;
    }

    .input {
        width: 100%;
        min-height: 44px;
        padding: 10px 13px;
        border-radius: 12px;
        border: 1.5px solid #d5e0dd;
        background: #ffffff;
        font: inherit;
        font-size: 14px;
    }

    .btn-lookup {
        min-height: 44px;
        padding: 0 22px;
        border: 0;
        border-radius: 12px;
        background: var(--sage);
        color: #fff;
        font-weight: 700;
        cursor: pointer;
    }

    .alert-err {
        margin-top: 14px;
        padding: 12px 14px;
        border-radius: 12px;
        background: #fff5f5;
        border: 1px solid #fecaca;
        color: #991b1b;
        font-size: 13.5px;
    }

    .alert-ok {
        margin-top: 14px;
        padding: 12px 14px;
        border-radius: 12px;
        background: var(--sage-soft);
        border: 1px solid #a7dfd5;
        color: var(--sage-dark);
        font-size: 13.5px;
    }

    .status-panel {
        margin-top: 24px;
        padding: 22px;
        border-radius: 18px;
        border: 1px solid var(--border);
        background: #ffffff;
    }

    .status-top {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 12px;
        padding-bottom: 14px;
        border-bottom: 1px solid var(--border);
    }

    .status-pill {
        display: inline-block;
        padding: 6px 14px;
        border-radius: 999px;
        background: var(--sage-soft);
        color: var(--sage-dark);
        font-size: 12.5px;
        font-weight: 800;
    }

    .stepper {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 8px;
        margin: 20px 0;
    }

    .step-item {
        padding: 10px 8px;
        border-radius: 12px;
        border: 1px solid var(--border);
        background: #f8faf9;
        text-align: center;
        font-size: 11.5px;
        color: var(--muted);
    }

    .step-item.done {
        background: var(--sage-soft);
        border-color: #9ad2c7;
        color: var(--sage-dark);
        font-weight: 700;
    }

    .step-item.current {
        background: var(--sage);
        border-color: var(--sage);
        color: #ffffff;
        font-weight: 800;
    }

    .messages-box {
        margin-top: 22px;
        padding: 18px;
        border-radius: 16px;
        background: #f9fbfa;
        border: 1px solid var(--border);
    }

    .msg-item {
        padding: 12px 14px;
        border-radius: 12px;
        margin-bottom: 10px;
        font-size: 13.5px;
    }

    .msg-pic {
        background: #ffffff;
        border: 1px solid #cfe4df;
    }

    .msg-reporter {
        background: #eef7f5;
        border: 1px solid #bfe2db;
    }

    .msg-meta {
        font-size: 11.5px;
        color: var(--muted);
        margin-bottom: 4px;
        font-weight: 700;
    }

    @media (max-width: 680px) {
        .track-head, .track-body { padding: 20px 18px; }
        .lookup-form { grid-template-columns: 1fr; }
        .stepper { grid-template-columns: repeat(2, 1fr); }
    }
</style>
@endpush

@section('content')
<section class="card">
    <header class="track-head">
        <h1>Track Your S.A.F.E. Report</h1>
        <p>
            Enter your Ticket Code and secret PIN to check handling progress and communicate securely.
        </p>
    </header>

    <div class="track-body">
        <form method="POST" action="{{ route('safe.public.track.lookup') }}" class="lookup-form">
            @csrf
            <div class="field">
                <label>Ticket Code</label>
                <input type="text" name="ticket_code" class="input" value="{{ old('ticket_code', $ticketCode) }}" placeholder="e.g., SAFE-BIN-2612-AB12" required>
            </div>
            <div class="field">
                <label>Secret PIN (6 Digits)</label>
                <input type="password" name="pin" class="input" value="{{ old('pin', $plainPin) }}" placeholder="******" required>
            </div>
            <button type="submit" class="btn-lookup">Check Status</button>
        </form>

        @if ($errors->any())
            <div class="alert-err">{{ $errors->first() }}</div>
        @endif

        @if (!empty($replySuccess))
            <div class="alert-ok">{{ $replySuccess }}</div>
        @endif

        @if ($report)
            <div class="status-panel">
                <div class="status-top">
                    <div>
                        <div style="font-size:12px; color:var(--muted);">{{ $report->branch?->name }} &bull; {{ $report->divisionLabels() }}</div>
                        <strong style="font-size:20px; color:var(--maroon);">{{ $report->ticket_code }}</strong>
                    </div>
                    <span class="status-pill">{{ $report->statusLabel() }}</span>
                </div>

                <div class="stepper">
                    @foreach (\App\Models\SafeReport::STAGES as $stageNum => $stageLabel)
                        @php
                            $cls = $stageNum < $report->current_stage ? 'done' : ($stageNum === $report->current_stage ? 'current' : '');
                        @endphp
                        <div class="step-item {{ $cls }}">
                            <div>Phase {{ $stageNum }}</div>
                            <div style="font-size:10.5px; opacity:0.9;">{{ \Illuminate\Support\Str::after($stageLabel, ': ') }}</div>
                        </div>
                    @endforeach
                </div>

                <div class="messages-box">
                    <h3 style="margin:0 0 12px; font-size:15px;">Messages with Safeguarding Team</h3>

                    @forelse ($report->messages as $msg)
                        <div class="msg-item {{ $msg->sender_type === 'pic' ? 'msg-pic' : 'msg-reporter' }}">
                            <div class="msg-meta">
                                {{ $msg->sender_type === 'pic' ? 'MHIS Safeguarding Team' : 'Reporter (You)' }}
                                &bull; {{ $msg->created_at?->format('d M Y H:i') }}
                            </div>
                            <div>{{ $msg->message }}</div>
                        </div>
                    @empty
                        <p style="font-size:13px; color:var(--muted); margin:0 0 12px;">
                            No messages yet. You can send additional information or questions below.
                        </p>
                    @endforelse

                    <form method="POST" action="{{ route('safe.public.track.reply') }}" style="margin-top:14px;">
                        @csrf
                        <input type="hidden" name="ticket_code" value="{{ $ticketCode }}">
                        <input type="hidden" name="pin" value="{{ $plainPin }}">
                        <textarea name="message" class="input" rows="3" required style="min-height:85px; margin-bottom:10px;" placeholder="Write a follow-up message or clarification securely..."></textarea>
                        <button type="submit" class="btn-lookup">Send Message</button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
