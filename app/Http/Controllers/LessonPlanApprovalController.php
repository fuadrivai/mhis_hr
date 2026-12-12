<?php

namespace App\Http\Controllers;

use App\Models\LessonPlanApproval;
use App\Models\LessonPlanSubmission;
use App\Models\SubjectCategoryApprover;
use App\Notifications\LessonPlanNeedRevision;
use App\Notifications\LessonPlanSubmitted;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LessonPlanApprovalController extends Controller
{
    /**
     * Display pending approvals grouped by teacher/subject/class/month, plus waiting revisions and review history.
     */
    public function index()
    {
        $title = 'Lesson Plan Approvals';
        $employeeId = auth()->user()->employee->id ?? null;

        if (!$employeeId) {
            return redirect()->back()->with('error', 'Employee record not found.');
        }

        $approverRoles = SubjectCategoryApprover::where('employee_id', $employeeId)->get();

        $pendingSubmissions = collect();
        $waitingRevisions = collect();

        if ($approverRoles->isNotEmpty()) {
            $roleMap = [];
            $subjectClassMap = [];
            foreach ($approverRoles as $role) {
                $roleMap["{$role->subject_id}:{$role->school_class_id}:{$role->level}"] = true;
                $subjectClassMap["{$role->subject_id}:{$role->school_class_id}"] = true;
            }

            $subjectIds = $approverRoles->pluck('subject_id')->unique()->values();
            $classIds = $approverRoles->pluck('school_class_id')->unique()->values();
            $levels = $approverRoles->pluck('level')->unique()->values();

            $candidates = LessonPlanSubmission::with([
                'employeeSubject.employee.user',
                'employeeSubject.subject',
                'employeeSubject.schoolClass',
                'lessonPlanTargetMonth.lessonPlanTarget',
                'approvals.approverEmployee.user',
            ])
                ->where('status', 'submitted')
                ->whereIn('current_approval_level', $levels)
                ->whereHas('employeeSubject', function ($q) use ($subjectIds, $classIds) {
                    $q->whereIn('subject_id', $subjectIds)
                      ->whereIn('school_class_id', $classIds);
                })
                ->get();

            $pendingSubmissions = $candidates->filter(function ($sub) use ($roleMap) {
                $es = $sub->employeeSubject;
                if (!$es) {
                    return false;
                }
                return isset($roleMap["{$es->subject_id}:{$es->school_class_id}:{$sub->current_approval_level}"]);
            })->unique('id')->values();

            // Submissions currently waiting on teachers for revision in this approver's scope
            $revisionCandidates = LessonPlanSubmission::with([
                'employeeSubject.employee.user',
                'employeeSubject.subject',
                'employeeSubject.schoolClass',
                'lessonPlanTargetMonth.lessonPlanTarget',
                'approvals.approverEmployee.user',
            ])
                ->where('status', 'need_revision')
                ->whereHas('employeeSubject', function ($q) use ($subjectIds, $classIds) {
                    $q->whereIn('subject_id', $subjectIds)
                      ->whereIn('school_class_id', $classIds);
                })
                ->orderByDesc('updated_at')
                ->get();

            $waitingRevisions = $revisionCandidates->filter(function ($sub) use ($subjectClassMap) {
                $es = $sub->employeeSubject;
                return $es && isset($subjectClassMap["{$es->subject_id}:{$es->school_class_id}"]);
            })->unique('id')->take(100)->values();
        }

        // Sort pending submissions by deadline asc, teacher, subject, class, month, week asc
        $pendingSubmissions = $pendingSubmissions->sortBy(function ($sub) {
            $deadline = $sub->lessonPlanTargetMonth->lessonPlanTarget->deadline_date ?? '9999-12-31';
            $teacher = $sub->employeeSubject->employee->user->name ?? '';
            $subject = $sub->employeeSubject->subject->name ?? '';
            $class = $sub->employeeSubject->schoolClass->name ?? '';
            $monthId = str_pad((string) ($sub->lesson_plan_target_month_id ?? 0), 6, '0', STR_PAD_LEFT);
            $week = str_pad((string) $sub->week_number, 2, '0', STR_PAD_LEFT);

            return "{$deadline}|{$teacher}|{$subject}|{$class}|{$monthId}|{$week}";
        }, SORT_NATURAL | SORT_FLAG_CASE)->values();

        // Group into review packages: (employee_subject_id + lesson_plan_target_month_id)
        $today = Carbon::today();
        $packages = [];
        foreach ($pendingSubmissions as $sub) {
            $key = $sub->employee_subject_id . '_' . $sub->lesson_plan_target_month_id;
            if (!isset($packages[$key])) {
                $targetMonth = $sub->lessonPlanTargetMonth;
                $target = $targetMonth->lessonPlanTarget ?? null;
                $deadline = $target ? Carbon::parse($target->deadline_date) : null;
                $daysRemaining = $deadline ? $today->diffInDays($deadline, false) : null;

                $packages[$key] = [
                    'key' => $key,
                    'teacher' => $sub->employeeSubject->employee->user->name ?? 'Unknown User',
                    'subject' => $sub->employeeSubject->subject->name ?? '',
                    'class' => $sub->employeeSubject->schoolClass->name ?? '',
                    'month_label' => trim(($targetMonth->month ?? '') . ' ' . ($targetMonth->year ?? '')),
                    'target_description' => $target->description ?? '',
                    'deadline' => $deadline,
                    'days_remaining' => $daysRemaining,
                    'items' => collect(),
                    'resubmitted_count' => 0,
                ];
            }
            $packages[$key]['items']->push($sub);
            if ($sub->approvals->isNotEmpty()) {
                $packages[$key]['resubmitted_count']++;
            }
        }
        $packages = array_values($packages);

        $recentHistory = LessonPlanApproval::where('approver_employee_id', $employeeId)
            ->with([
                'lessonPlanSubmission.employeeSubject.employee.user',
                'lessonPlanSubmission.employeeSubject.subject',
                'lessonPlanSubmission.employeeSubject.schoolClass',
                'lessonPlanSubmission.lessonPlanTargetMonth',
            ])
            ->orderByDesc('id')
            ->take(50)
            ->get();

        $totalProcessedCount = LessonPlanApproval::where('approver_employee_id', $employeeId)->count();

        $summary = [
            'pending_total' => $pendingSubmissions->count(),
            'resubmitted_total' => $pendingSubmissions->filter(fn ($s) => $s->approvals->isNotEmpty())->count(),
            'packages_total' => count($packages),
            'waiting_revision_total' => $waitingRevisions->count(),
            'processed_total' => $totalProcessedCount,
        ];

        $teacherOptions = $pendingSubmissions->map(fn ($s) => $s->employeeSubject->employee->user->name ?? null)->filter()->unique()->sort()->values();
        $subjectOptions = $pendingSubmissions->map(fn ($s) => $s->employeeSubject->subject->name ?? null)->filter()->unique()->sort()->values();
        $classOptions = $pendingSubmissions->map(fn ($s) => $s->employeeSubject->schoolClass->name ?? null)->filter()->unique()->sort(SORT_NATURAL)->values();
        $monthOptions = $pendingSubmissions->map(fn ($s) => trim(($s->lessonPlanTargetMonth->month ?? '') . ' ' . ($s->lessonPlanTargetMonth->year ?? '')))->filter()->unique()->values();

        return view('employee.lesson_plan.approvals', compact(
            'title',
            'pendingSubmissions',
            'packages',
            'waitingRevisions',
            'recentHistory',
            'summary',
            'teacherOptions',
            'subjectOptions',
            'classOptions',
            'monthOptions'
        ));
    }

    /**
     * Process a single submission approval or revision request.
     */
    public function process(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:approved,need_revision',
            'comments' => $request->input('status') === 'need_revision' ? 'required|string' : 'nullable|string',
        ]);

        $submission = LessonPlanSubmission::with(['employeeSubject.employee.user', 'employeeSubject.subject', 'employeeSubject.schoolClass', 'lessonPlanTargetMonth'])->findOrFail($id);
        $employeeId = auth()->user()->employee->id ?? null;

        if (!$employeeId) {
            return redirect()->back()->with('error', 'Employee record not found.');
        }

        if ($submission->status !== 'submitted') {
            return redirect()->back()->with('error', 'This submission has already been processed.');
        }

        $isAuthorized = SubjectCategoryApprover::where('employee_id', $employeeId)
            ->where('subject_id', $submission->employeeSubject->subject_id)
            ->where('school_class_id', $submission->employeeSubject->school_class_id)
            ->where('level', $submission->current_approval_level)
            ->exists();

        if (!$isAuthorized) {
            return redirect()->back()->with('error', 'You are not authorized to review this submission at its current approval level.');
        }

        LessonPlanApproval::create([
            'lesson_plan_submission_id' => $submission->id,
            'approver_employee_id' => $employeeId,
            'status' => $request->status,
            'comments' => $request->comments,
        ]);

        if ($request->status === 'need_revision') {
            $submission->status = 'need_revision';
            $submission->save();

            if ($submission->employeeSubject->employee->user) {
                $submission->employeeSubject->employee->user->notify(new LessonPlanNeedRevision($submission, $request->comments));
            }

            return redirect()->back()->with('success', 'Sent back for revision.');
        }

        $nextLevelApprover = $this->advanceApprovalLevel($submission);

        if ($nextLevelApprover) {
            if ($nextLevelApprover->employee && $nextLevelApprover->employee->user) {
                $nextLevelApprover->employee->user->notify(new LessonPlanSubmitted($submission));
            }
            return redirect()->back()->with('success', 'Approved. Passed to next level.');
        }

        return redirect()->back()->with('success', 'Lesson plan approved.');
    }

    /**
     * Bulk approve multiple selected pending submissions and consolidate next-level notifications.
     */
    public function bulkApprove(Request $request)
    {
        $request->validate([
            'submission_ids' => 'required|array|min:1',
            'submission_ids.*' => 'integer',
        ]);

        $employeeId = auth()->user()->employee->id ?? null;
        if (!$employeeId) {
            return redirect()->back()->with('error', 'Employee record not found.');
        }

        $roleMap = [];
        foreach (SubjectCategoryApprover::where('employee_id', $employeeId)->get() as $role) {
            $roleMap["{$role->subject_id}:{$role->school_class_id}:{$role->level}"] = true;
        }

        $submissions = LessonPlanSubmission::with([
            'employeeSubject.employee.user',
            'employeeSubject.subject',
            'employeeSubject.schoolClass',
            'lessonPlanTargetMonth',
        ])
            ->whereIn('id', array_unique($request->input('submission_ids', [])))
            ->where('status', 'submitted')
            ->get();

        $approvedCount = 0;
        $nextLevelQueue = [];

        DB::transaction(function () use ($submissions, $roleMap, $employeeId, &$approvedCount, &$nextLevelQueue) {
            foreach ($submissions as $submission) {
                $es = $submission->employeeSubject;
                if (!$es || !isset($roleMap["{$es->subject_id}:{$es->school_class_id}:{$submission->current_approval_level}"])) {
                    continue;
                }

                LessonPlanApproval::create([
                    'lesson_plan_submission_id' => $submission->id,
                    'approver_employee_id' => $employeeId,
                    'status' => 'approved',
                    'comments' => null,
                ]);

                $nextLevelApprover = $this->advanceApprovalLevel($submission);
                $approvedCount++;

                if ($nextLevelApprover && $nextLevelApprover->employee && $nextLevelApprover->employee->user) {
                    $uid = $nextLevelApprover->employee->user->id;
                    $nextLevelQueue[$uid]['user'] = $nextLevelApprover->employee->user;
                    $nextLevelQueue[$uid]['submissions'][] = $submission;
                    $nextLevelQueue[$uid]['summary'][] =
                        ($es->schoolClass->name ?? '') . ' - ' .
                        ($submission->lessonPlanTargetMonth->month ?? '') . ' ' . ($submission->lessonPlanTargetMonth->year ?? '') .
                        ' Week ' . $submission->week_number . ' (' . $submission->title . ')';
                }
            }
        });

        foreach ($nextLevelQueue as $bundle) {
            $subs = $bundle['submissions'];
            $bundle['user']->notify(new LessonPlanSubmitted($subs[0], count($subs), $bundle['summary']));
        }

        if ($approvedCount === 0) {
            return redirect()->back()->with('error', 'No eligible submissions were approved.');
        }

        return redirect()->back()->with('success', "{$approvedCount} lesson plan(s) approved successfully!");
    }

    /**
     * Move a submission to the next approval level or mark it fully approved.
     */
    private function advanceApprovalLevel(LessonPlanSubmission $submission): ?SubjectCategoryApprover
    {
        $nextLevelApprover = SubjectCategoryApprover::where('subject_id', $submission->employeeSubject->subject_id)
            ->where('school_class_id', $submission->employeeSubject->school_class_id)
            ->where('level', '>', $submission->current_approval_level)
            ->with('employee.user')
            ->orderBy('level', 'asc')
            ->first();

        if ($nextLevelApprover) {
            $submission->current_approval_level = $nextLevelApprover->level;
            $submission->save();
            return $nextLevelApprover;
        }

        $submission->status = 'approved';
        $submission->save();
        return null;
    }
}
