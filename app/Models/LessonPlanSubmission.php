<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LessonPlanSubmission extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'is_no_lesson' => 'boolean',
        'first_submitted_at' => 'datetime',
    ];

    public function employeeSubject()
    {
        return $this->belongsTo(EmployeeSubject::class);
    }

    public function lessonPlanTargetMonth()
    {
        return $this->belongsTo(LessonPlanTargetMonth::class);
    }

    public function approvals()
    {
        return $this->hasMany(LessonPlanApproval::class);
    }

    /**
     * Resolve the timestamp when this week was first submitted, falling back to created_at for legacy records.
     */
    public function effectiveFirstSubmittedAt(): ?Carbon
    {
        if ($this->first_submitted_at) {
            return $this->first_submitted_at instanceof Carbon
                ? $this->first_submitted_at
                : Carbon::parse($this->first_submitted_at);
        }

        if ($this->status !== 'draft' && $this->created_at) {
            return $this->created_at instanceof Carbon
                ? $this->created_at
                : Carbon::parse($this->created_at);
        }

        return null;
    }

    /**
     * Evaluate first submission timing against a target deadline date (inclusive until 23:59:59).
     *
     * @return array{status: string, submitted_at: ?Carbon, days_diff: int, label: string}
     */
    public function deadlineCompliance($deadlineDate): array
    {
        $submittedAt = $this->effectiveFirstSubmittedAt();
        if (!$submittedAt || !$deadlineDate) {
            return [
                'status' => 'not_submitted',
                'submitted_at' => null,
                'days_diff' => 0,
                'label' => 'Not Submitted',
            ];
        }

        $deadlineDay = Carbon::parse($deadlineDate)->startOfDay();
        $deadlineEnd = $deadlineDay->copy()->endOfDay();
        $submittedDay = $submittedAt->copy()->startOfDay();

        if ($submittedAt->lte($deadlineEnd)) {
            $daysEarly = (int) $submittedDay->diffInDays($deadlineDay, false);
            return [
                'status' => 'on_time',
                'submitted_at' => $submittedAt,
                'days_diff' => max(0, $daysEarly),
                'label' => $daysEarly > 0 ? "{$daysEarly}d early" : 'On deadline day',
            ];
        }

        $daysLate = max(1, (int) $deadlineDay->diffInDays($submittedDay, false));
        return [
            'status' => 'late',
            'submitted_at' => $submittedAt,
            'days_diff' => $daysLate,
            'label' => "+{$daysLate}d late",
        ];
    }
}
