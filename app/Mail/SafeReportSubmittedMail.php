<?php

namespace App\Mail;

use App\Models\SafeDivisionPic;
use App\Models\SafeReport;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SafeReportSubmittedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public SafeReport $report,
        public SafeDivisionPic $recipientPic
    ) {
    }

    public function envelope(): Envelope
    {
        $branchName = $this->report->branch?->name ?? 'MHIS';
        $prefix = $this->report->has_urgent_injury ? '[URGENT] ' : '';

        return new Envelope(
            subject: $prefix . 'MHIS S.A.F.E. Report Alert (' . $this->report->ticket_code . ') - ' . $branchName,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.safe-report-submitted',
        );
    }
}
