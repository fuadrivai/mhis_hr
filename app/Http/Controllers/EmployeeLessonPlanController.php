<?php

namespace App\Http\Controllers;

use App\Models\EmployeeSubject;
use App\Models\LessonPlanSubmission;
use App\Models\LessonPlanTarget;
use App\Models\LessonPlanTargetMonth;
use App\Models\SubjectCategoryApprover;
use App\Notifications\LessonPlanSubmitted;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class EmployeeLessonPlanController extends Controller
{
    /**
     * Display the teacher's lesson plan targets grouped by target with progress and priority indicators.
     */
    public function index()
    {
        $title = 'My Lesson Plans';
        $employeeId = auth()->user()->employee->id ?? null;

        if (!$employeeId) {
            return redirect()->back()->with('error', 'Employee record not found.');
        }

        $assignments = EmployeeSubject::where('employee_id', $employeeId)
            ->with(['subject.subjectCategory', 'schoolClass'])
            ->get()
            ->sortBy(function ($a) {
                return ($a->subject->name ?? '') . ' ' . ($a->schoolClass->name ?? '');
            }, SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $targets = LessonPlanTarget::with(['months', 'subjectCategories'])
            ->orderBy('deadline_date', 'asc')
            ->get();

        $submissionsByAssignment = LessonPlanSubmission::whereIn('employee_subject_id', $assignments->pluck('id'))
            ->get()
            ->groupBy('employee_subject_id');

        $today = Carbon::today();
        $targetGroups = [];
        $summary = [
            'revision_weeks' => 0,
            'incomplete_rows' => 0,
            'in_review_weeks' => 0,
            'completed_rows' => 0,
            'total_rows' => 0,
        ];

        foreach ($targets as $target) {
            $applicableAssignments = $assignments->filter(function ($assignment) use ($target) {
                return $target->appliesToCategory($assignment->subject->subject_category_id ?? null);
            })->values();

            if ($applicableAssignments->isEmpty()) {
                continue;
            }

            $totalWeeksPerAssignment = $target->months->sum(function ($m) {
                return $m->has_5_weeks ? 5 : 4;
            });
            $monthIds = $target->months->pluck('id');
            $deadline = Carbon::parse($target->deadline_date);
            $daysRemaining = $today->diffInDays($deadline, false);

            $rows = [];
            $groupStats = [
                'approved' => 0,
                'submitted' => 0,
                'revision' => 0,
                'draft' => 0,
                'unfilled' => 0,
                'expected' => 0,
            ];

            foreach ($applicableAssignments as $assignment) {
                $aSubs = ($submissionsByAssignment[$assignment->id] ?? collect())
                    ->whereIn('lesson_plan_target_month_id', $monthIds);

                $approvedCount = $aSubs->where('status', 'approved')->count();
                $submittedCount = $aSubs->where('status', 'submitted')->count();
                $revisionCount = $aSubs->where('status', 'need_revision')->count();
                $draftCount = $aSubs->where('status', 'draft')->count();
                $unfilledCount = max(0, $totalWeeksPerAssignment - ($approvedCount + $submittedCount + $revisionCount));

                $pctApproved = $totalWeeksPerAssignment > 0 ? round(($approvedCount / $totalWeeksPerAssignment) * 100) : 0;
                $pctSubmitted = $totalWeeksPerAssignment > 0 ? round(($submittedCount / $totalWeeksPerAssignment) * 100) : 0;
                $pctRevision = $totalWeeksPerAssignment > 0 ? round(($revisionCount / $totalWeeksPerAssignment) * 100) : 0;

                if ($revisionCount > 0) {
                    $rowStatus = 'need_revision';
                } elseif ($totalWeeksPerAssignment > 0 && $approvedCount >= $totalWeeksPerAssignment) {
                    $rowStatus = 'completed';
                } elseif ($unfilledCount > 0) {
                    $rowStatus = 'incomplete';
                } else {
                    $rowStatus = 'in_review';
                }

                $rows[] = [
                    'assignment' => $assignment,
                    'total_weeks' => $totalWeeksPerAssignment,
                    'approved' => $approvedCount,
                    'submitted' => $submittedCount,
                    'revision' => $revisionCount,
                    'draft' => $draftCount,
                    'unfilled' => $unfilledCount,
                    'pct_approved' => $pctApproved,
                    'pct_submitted' => $pctSubmitted,
                    'pct_revision' => $pctRevision,
                    'status' => $rowStatus,
                ];

                $groupStats['approved'] += $approvedCount;
                $groupStats['submitted'] += $submittedCount;
                $groupStats['revision'] += $revisionCount;
                $groupStats['draft'] += $draftCount;
                $groupStats['unfilled'] += $unfilledCount;
                $groupStats['expected'] += $totalWeeksPerAssignment;

                $summary['total_rows']++;
                $summary['revision_weeks'] += $revisionCount;
                $summary['in_review_weeks'] += $submittedCount;
                if ($rowStatus === 'completed') {
                    $summary['completed_rows']++;
                } elseif ($rowStatus === 'incomplete') {
                    $summary['incomplete_rows']++;
                }
            }

            $isCompleted = $groupStats['expected'] > 0 && $groupStats['approved'] >= $groupStats['expected'];
            $hasRevision = $groupStats['revision'] > 0;
            $hasIncomplete = $groupStats['unfilled'] > 0;

            if ($hasRevision) {
                $groupStatus = 'need_revision';
                $priority = 1;
            } elseif ($hasIncomplete) {
                $groupStatus = 'incomplete';
                $priority = 2;
            } elseif (!$isCompleted && $groupStats['submitted'] > 0) {
                $groupStatus = 'in_review';
                $priority = 3;
            } else {
                $groupStatus = 'completed';
                $priority = 4;
            }

            $targetGroups[] = [
                'target' => $target,
                'deadline' => $deadline,
                'days_remaining' => $daysRemaining,
                'rows' => $rows,
                'stats' => $groupStats,
                'is_completed' => $isCompleted,
                'has_revision' => $hasRevision,
                'has_incomplete' => $hasIncomplete,
                'status' => $groupStatus,
                'priority' => $priority,
                'expanded_by_default' => $hasRevision || ($hasIncomplete && $daysRemaining <= 45) || (!$isCompleted && $daysRemaining <= 14),
            ];
        }

        usort($targetGroups, function ($a, $b) {
            if ($a['priority'] !== $b['priority']) {
                return $a['priority'] <=> $b['priority'];
            }
            if ($a['priority'] === 4) {
                return $b['deadline']->timestamp <=> $a['deadline']->timestamp;
            }
            return $a['deadline']->timestamp <=> $b['deadline']->timestamp;
        });

        $classOptions = $assignments->pluck('schoolClass.name')->filter()->unique()->values();
        $subjectOptions = $assignments->pluck('subject.name')->filter()->unique()->values();

        return view('employee.lesson_plan.index', compact(
            'title',
            'targetGroups',
            'summary',
            'classOptions',
            'subjectOptions'
        ));
    }

    /**
     * Show the lesson plan submission form for a specific target and subject/class assignment.
     */
    public function showTarget($targetId, $assignmentId)
    {
        $title = 'Submit Lesson Plan';
        $employeeId = auth()->user()->employee->id ?? null;
        if (!$employeeId) {
            return redirect()->back()->with('error', 'Employee record not found.');
        }

        $target = LessonPlanTarget::with(['months', 'subjectCategories'])->findOrFail($targetId);
        $assignment = EmployeeSubject::with(['subject.subjectCategory', 'schoolClass'])->findOrFail($assignmentId);

        if ($assignment->employee_id !== $employeeId) {
            abort(403);
        }

        if (!$target->appliesToCategory($assignment->subject->subject_category_id)) {
            return redirect()->route('employee.lesson-plan.index')
                ->with('error', 'This target does not apply to this subject category.');
        }

        $monthIds = $target->months->pluck('id');
        $submissions = LessonPlanSubmission::where('employee_subject_id', $assignmentId)
            ->whereIn('lesson_plan_target_month_id', $monthIds)
            ->with(['approvals.approverEmployee.user'])
            ->get()
            ->groupBy('lesson_plan_target_month_id');

        $employeeAssignments = EmployeeSubject::where('employee_id', $employeeId)
            ->with(['subject', 'schoolClass'])
            ->get()
            ->filter(function ($a) use ($target) {
                return $target->appliesToCategory($a->subject->subject_category_id ?? null);
            })
            ->sortBy(function ($a) {
                return ($a->subject->name ?? '') . ' ' . ($a->schoolClass->name ?? '');
            }, SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $approvers = SubjectCategoryApprover::where('subject_id', $assignment->subject_id)
            ->where('school_class_id', $assignment->school_class_id)
            ->with('employee.user')
            ->orderBy('level')
            ->get();

        return view('employee.lesson_plan.submit', compact(
            'title',
            'target',
            'assignment',
            'submissions',
            'employeeAssignments',
            'approvers'
        ));
    }

    /**
     * Save drafts or submit multiple weeks (and optionally mirror to sibling classes) in one request.
     */
    public function batchSubmit(Request $request, $targetId, $assignmentId)
    {
        $employeeId = auth()->user()->employee->id ?? null;
        if (!$employeeId) {
            abort(403);
        }

        $target = LessonPlanTarget::with(['months', 'subjectCategories'])->findOrFail($targetId);
        $primaryAssignment = EmployeeSubject::with(['subject', 'schoolClass'])->findOrFail($assignmentId);

        if ($primaryAssignment->employee_id !== $employeeId) {
            abort(403);
        }

        if (!$target->appliesToCategory($primaryAssignment->subject->subject_category_id)) {
            abort(403, 'Target does not apply to this subject category.');
        }

        $singleWeek = $request->input('single_week');
        $entries = $request->input('entries', []);

        $validMonths = $target->months->keyBy('id');
        $existingPrimary = LessonPlanSubmission::where('employee_subject_id', $primaryAssignment->id)
            ->whereIn('lesson_plan_target_month_id', $validMonths->keys())
            ->get()
            ->keyBy(fn ($s) => $s->lesson_plan_target_month_id . ':' . $s->week_number);

        $weeksToProcess = [];
        $validationErrors = [];

        foreach ($entries as $monthId => $weeks) {
            if (!$validMonths->has((int) $monthId) || !is_array($weeks)) {
                continue;
            }
            $month = $validMonths->get((int) $monthId);
            $maxWeek = $month->has_5_weeks ? 5 : 4;

            foreach ($weeks as $weekNum => $data) {
                $weekNum = (int) $weekNum;
                if ($weekNum < 1 || $weekNum > $maxWeek || !is_array($data)) {
                    continue;
                }

                $key = $monthId . ':' . $weekNum;
                if ($singleWeek && $singleWeek !== $key) {
                    continue;
                }

                $existing = $existingPrimary->get($key);
                $isEditableSubmitted = $existing && $existing->status === 'submitted' && (int) $existing->current_approval_level === 1 && !empty($data['unlock_edit']);
                $isNaturallyEditable = !$existing || in_array($existing->status, ['draft', 'need_revision'], true);

                if (!$isNaturallyEditable && !$isEditableSubmitted) {
                    continue;
                }

                $isNoLesson = !empty($data['is_no_lesson']);
                $titleInput = trim((string) ($data['title'] ?? ''));
                $linkInput = trim((string) ($data['file_link'] ?? ''));

                if (!$singleWeek) {
                    // Skip completely untouched rows in batch mode
                    $hasContent = $isNoLesson || $titleInput !== '' || $linkInput !== '';
                    if (!$hasContent) {
                        continue;
                    }
                    // For unlocked Level-1 submitted rows, only update if explicitly unlocked
                    if ($isEditableSubmitted && empty($data['unlock_edit'])) {
                        continue;
                    }
                }

                if ($isNoLesson) {
                    $resolvedTitle = $titleInput !== '' ? mb_substr($titleInput, 0, 255) : 'No Lesson / Holiday';
                    $resolvedLink = null;
                } else {
                    $v = Validator::make(
                        ['title' => $titleInput, 'file_link' => $linkInput],
                        ['title' => 'required|string|max:255', 'file_link' => 'required|url|max:255']
                    );
                    if ($v->fails()) {
                        $validationErrors[] = "{$month->month} {$month->year} Week {$weekNum}: " . $v->errors()->first();
                        continue;
                    }

                    $resolvedTitle = $titleInput;
                    $resolvedLink = $linkInput;
                }

                $weeksToProcess[] = [
                    'month' => $month,
                    'month_id' => (int) $monthId,
                    'week' => $weekNum,
                    'title' => $resolvedTitle,
                    'file_link' => $resolvedLink,
                    'is_no_lesson' => $isNoLesson,
                    'was_submitted_edit' => $isEditableSubmitted,
                ];
            }
        }

        if (!empty($validationErrors)) {
            return redirect()->back()->withInput()->with('error', implode(' | ', $validationErrors));
        }

        if (empty($weeksToProcess)) {
            return redirect()->back()->with('error', 'No editable weeks with changes were found to submit.');
        }

        $newlySubmittedByApprover = [];
        $submittedCount = 0;

        DB::transaction(function () use (
            $primaryAssignment,
            $weeksToProcess,
            &$newlySubmittedByApprover,
            &$submittedCount
        ) {
            foreach ($weeksToProcess as $item) {
                $existing = LessonPlanSubmission::where('employee_subject_id', $primaryAssignment->id)
                    ->where('lesson_plan_target_month_id', $item['month_id'])
                    ->where('week_number', $item['week'])
                    ->first();

                if ($existing) {
                    if ($existing->status === 'approved') {
                        continue;
                    }
                    if ($existing->status === 'submitted') {
                        if (!$item['was_submitted_edit'] || (int) $existing->current_approval_level !== 1) {
                            continue;
                        }
                    }
                }

                $wasAlreadySubmitted = $existing && $existing->status === 'submitted';

                $submission = LessonPlanSubmission::updateOrCreate(
                    [
                        'employee_subject_id' => $primaryAssignment->id,
                        'lesson_plan_target_month_id' => $item['month_id'],
                        'week_number' => $item['week'],
                    ],
                    [
                        'title' => $item['title'],
                        'file_link' => $item['file_link'],
                        'is_no_lesson' => $item['is_no_lesson'],
                        'status' => 'submitted',
                        'current_approval_level' => 1,
                        'first_submitted_at' => $this->resolveFirstSubmittedAt($existing),
                    ]
                );

                $submittedCount++;
                if (!$wasAlreadySubmitted) {
                    $approver = SubjectCategoryApprover::where('subject_id', $primaryAssignment->subject_id)
                        ->where('school_class_id', $primaryAssignment->school_class_id)
                        ->where('level', 1)
                        ->with('employee.user')
                        ->first();

                    if ($approver && $approver->employee && $approver->employee->user) {
                        $userId = $approver->employee->user->id;
                        $newlySubmittedByApprover[$userId]['user'] = $approver->employee->user;
                        $newlySubmittedByApprover[$userId]['submissions'][] = $submission;
                        $newlySubmittedByApprover[$userId]['summary'][] =
                            ($primaryAssignment->schoolClass->name ?? '') . ' - ' .
                            $item['month']->month . ' ' . $item['month']->year .
                            ' Week ' . $item['week'] . ' (' . $item['title'] . ')';
                    }
                }
            }
        });

        foreach ($newlySubmittedByApprover as $bundle) {
            $subs = $bundle['submissions'];
            $first = $subs[0];
            $first->loadMissing(['employeeSubject.employee.user', 'employeeSubject.subject', 'employeeSubject.schoolClass', 'lessonPlanTargetMonth']);
            $bundle['user']->notify(new LessonPlanSubmitted($first, count($subs), $bundle['summary']));
        }

        $msg = $submittedCount > 1
            ? "{$submittedCount} week(s) submitted successfully!"
            : 'Lesson plan submitted successfully!';

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Single-week submission endpoint (kept for backward compatibility).
     */
    public function submit(Request $request, $monthId, $assignmentId, $week)
    {
        $isNoLesson = $request->boolean('is_no_lesson');
        $request->validate([
            'title' => $isNoLesson ? 'nullable|string|max:255' : 'required|string|max:255',
            'file_link' => $isNoLesson ? 'nullable|url|max:255' : 'required|url|max:255',
        ]);

        $assignment = EmployeeSubject::with('subject')->findOrFail($assignmentId);
        if ($assignment->employee_id !== auth()->user()->employee->id) {
            abort(403);
        }

        $targetMonth = LessonPlanTargetMonth::with('lessonPlanTarget.subjectCategories')->findOrFail($monthId);
        if (!$targetMonth->lessonPlanTarget->appliesToCategory($assignment->subject->subject_category_id)) {
            abort(403, 'Target does not apply to this subject category.');
        }

        $existing = LessonPlanSubmission::where('employee_subject_id', $assignmentId)
            ->where('lesson_plan_target_month_id', $monthId)
            ->where('week_number', $week)
            ->first();

        if ($existing && $existing->status === 'approved') {
            return redirect()->back()->with('error', "Week $week is already approved and cannot be modified.");
        }

        $wasSubmitted = $existing && $existing->status === 'submitted';

        $submission = LessonPlanSubmission::updateOrCreate(
            [
                'employee_subject_id' => $assignmentId,
                'lesson_plan_target_month_id' => $monthId,
                'week_number' => $week,
            ],
            [
                'title' => $isNoLesson ? (trim((string) $request->title) ?: 'No Lesson / Holiday') : $request->title,
                'file_link' => $isNoLesson ? null : $request->file_link,
                'is_no_lesson' => $isNoLesson,
                'status' => 'submitted',
                'current_approval_level' => 1,
                'first_submitted_at' => $this->resolveFirstSubmittedAt($existing),
            ]
        );

        if (!$wasSubmitted) {
            $approver = SubjectCategoryApprover::where('subject_id', $assignment->subject_id)
                ->where('school_class_id', $assignment->school_class_id)
                ->where('level', 1)
                ->first();
            if ($approver && $approver->employee && $approver->employee->user) {
                $approver->employee->user->notify(new LessonPlanSubmitted($submission));
            }
        }

        return redirect()->back()->with('success', "Week $week submitted successfully!");
    }

    /**
     * Preserve the earliest submission timestamp across edits and revision resubmissions.
     */
    private function resolveFirstSubmittedAt(?LessonPlanSubmission $existing): Carbon
    {
        if ($existing) {
            $recorded = $existing->effectiveFirstSubmittedAt();
            if ($recorded) {
                return $recorded;
            }
        }

        return Carbon::now();
    }
}
