<?php

namespace Tests\Unit;

use App\Models\LessonPlanSubmission;
use Carbon\Carbon;
use Tests\TestCase;

class LessonPlanSubmissionComplianceTest extends TestCase
{
    public function test_early_submission_is_marked_on_time_with_days_early()
    {
        $sub = new LessonPlanSubmission([
            'status' => 'approved',
            'first_submitted_at' => Carbon::parse('2026-09-10 14:20:00'),
        ]);

        $res = $sub->deadlineCompliance('2026-09-15');

        $this->assertSame('on_time', $res['status']);
        $this->assertSame(5, $res['days_diff']);
        $this->assertSame('5d early', $res['label']);
    }

    public function test_submission_on_deadline_day_before_midnight_is_on_time()
    {
        $sub = new LessonPlanSubmission([
            'status' => 'submitted',
            'first_submitted_at' => Carbon::parse('2026-09-15 23:59:00'),
        ]);

        $res = $sub->deadlineCompliance('2026-09-15');

        $this->assertSame('on_time', $res['status']);
        $this->assertSame(0, $res['days_diff']);
        $this->assertSame('On deadline day', $res['label']);
    }

    public function test_submission_after_deadline_is_marked_late()
    {
        $sub = new LessonPlanSubmission([
            'status' => 'need_revision',
            'first_submitted_at' => Carbon::parse('2026-09-17 09:00:00'),
        ]);

        $res = $sub->deadlineCompliance('2026-09-15');

        $this->assertSame('late', $res['status']);
        $this->assertSame(2, $res['days_diff']);
        $this->assertSame('+2d late', $res['label']);
    }

    public function test_legacy_submission_falls_back_to_created_at()
    {
        $sub = new LessonPlanSubmission([
            'status' => 'approved',
            'first_submitted_at' => null,
        ]);
        $sub->created_at = Carbon::parse('2026-09-16 00:05:00');

        $res = $sub->deadlineCompliance('2026-09-15');

        $this->assertSame('late', $res['status']);
        $this->assertSame(1, $res['days_diff']);
        $this->assertSame('+1d late', $res['label']);
    }

    public function test_draft_without_first_submitted_at_is_not_submitted()
    {
        $sub = new LessonPlanSubmission([
            'status' => 'draft',
            'first_submitted_at' => null,
        ]);
        $sub->created_at = Carbon::parse('2026-09-10 10:00:00');

        $res = $sub->deadlineCompliance('2026-09-15');

        $this->assertSame('not_submitted', $res['status']);
        $this->assertNull($res['submitted_at']);
    }
}
