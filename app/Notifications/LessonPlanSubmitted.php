<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class LessonPlanSubmitted extends Notification
{
    use Queueable;

    protected $submission;
    protected $batchCount;
    protected $batchSummary;

    public function __construct($submission, int $batchCount = 1, array $batchSummary = [])
    {
        $this->submission = $submission;
        $this->batchCount = max(1, $batchCount);
        $this->batchSummary = $batchSummary;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $sub = $this->submission;
        $employeeName = $sub->employeeSubject->employee->user->name ?? 'An employee';
        $subject = $sub->employeeSubject->subject->name ?? '';
        $class = $sub->employeeSubject->schoolClass->name ?? '';
        $week = $sub->week_number;
        $month = ($sub->lessonPlanTargetMonth->month ?? '') . ' ' . ($sub->lessonPlanTargetMonth->year ?? '');

        $mail = (new MailMessage)
                    ->subject(
                        $this->batchCount > 1
                            ? "Pending Approval: {$this->batchCount} Lesson Plan Submissions - {$subject}"
                            : 'Pending Approval: Lesson Plan Submission - ' . $subject . ' - ' . $class
                    )
                    ->greeting("Assalamu'alaikum Warahmatullahi Wabarakatuh, " . $notifiable->name)
                    ->line('We pray this email finds you in the best of health and Iman.');

        if ($this->batchCount > 1) {
            $mail->line("**{$employeeName}** has submitted **{$this->batchCount} lesson plan weeks** for **{$subject}** and they are ready for your review.");
            foreach (array_slice($this->batchSummary, 0, 10) as $item) {
                $mail->line('- ' . $item);
            }
            if (count($this->batchSummary) > 10) {
                $mail->line('- ...and ' . (count($this->batchSummary) - 10) . ' more.');
            }
        } else {
            $mail->line('A new lesson plan has been submitted by **' . $employeeName . '** and is ready for your review. Timely evaluation is crucial for maintaining our educational targets and ensuring excellence in our teaching delivery.')
                 ->line('**Subject:** ' . $subject . ' (' . $class . ')')
                 ->line('**Target Timeline:** ' . $month . ' - Week ' . $week);
        }

        return $mail->action('Review Submission', url('/lesson-plan/approvals'))
                    ->line('Jazakumullah khairan for your continuous support and leadership. May Allah Subhaanahu Wa Ta\'aala reward your efforts.')
                    ->salutation("Wassalamu'alaikum Warahmatullahi Wabarakatuh,\n\n" . config('app.name'));
    }
}
