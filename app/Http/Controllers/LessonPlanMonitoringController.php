<?php

namespace App\Http\Controllers;

use App\Exports\LessonPlanMonitoringExport;
use App\Models\EmployeeSubject;
use App\Models\LessonPlanSubmission;
use App\Models\LessonPlanTarget;
use App\Models\Subject;
use App\Models\SubjectCategory;
use App\Models\SubjectCategoryMonitor;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class LessonPlanMonitoringController extends Controller
{
    public function index()
    {
        $title = 'Monitoring Lesson Plan';
        $employeeId = auth()->user()->employee->id ?? null;

        if (!$employeeId) {
            return redirect()->back()->with('error', 'Employee record not found.');
        }

        // Check if the user is a monitor for any subject categories
        $monitorRoles = SubjectCategoryMonitor::with('subjectCategory')
            ->where('employee_id', $employeeId)
            ->get();

        if ($monitorRoles->isEmpty()) {
            return redirect()->back()->with('error', 'You do not have access to monitor lesson plans.');
        }

        $monitoredCategoryIds = $monitorRoles->pluck('subject_category_id')->unique()->values()->toArray();

        $allTargets = LessonPlanTarget::with(['months', 'subjectCategories'])
            ->orderBy('deadline_date', 'desc')
            ->get();

        $targets = $allTargets->filter(function ($target) use ($monitoredCategoryIds) {
            if ($target->subjectCategories->isEmpty()) {
                return true;
            }
            return $target->subjectCategories->pluck('id')->intersect($monitoredCategoryIds)->isNotEmpty();
        })->values();

        $employeeSubjects = EmployeeSubject::with(['subject'])
            ->whereHas('subject', function ($q) use ($monitoredCategoryIds) {
                $q->whereIn('subject_category_id', $monitoredCategoryIds);
            })
            ->get();

        $allMonthIds = $targets->flatMap(fn ($t) => $t->months->pluck('id'))->unique()->values();
        $submissionsByMonth = collect();
        if ($employeeSubjects->isNotEmpty() && $allMonthIds->isNotEmpty()) {
            $submissionsByMonth = LessonPlanSubmission::whereIn('lesson_plan_target_month_id', $allMonthIds)
                ->whereIn('employee_subject_id', $employeeSubjects->pluck('id'))
                ->get()
                ->groupBy('lesson_plan_target_month_id');
        }

        $today = Carbon::today();
        $targetCards = [];
        $summary = [
            'total_targets' => 0,
            'overdue_targets' => 0,
            'total_approved' => 0,
            'total_expected' => 0,
            'on_time_weeks' => 0,
            'late_weeks' => 0,
            'submitted_weeks' => 0,
            'approval_rate' => 0,
            'on_time_rate' => 0,
        ];

        foreach ($targets as $target) {
            $applicableES = $employeeSubjects->filter(function ($es) use ($target) {
                return $target->appliesToCategory($es->subject->subject_category_id ?? null);
            });

            $targetMonthIds = $target->months->pluck('id');
            $esIdsMap = $applicableES->pluck('id')->flip();
            $targetSubs = $targetMonthIds->flatMap(fn ($mid) => $submissionsByMonth->get($mid, collect()))
                ->filter(fn ($sub) => $esIdsMap->has($sub->employee_subject_id));

            $expectedPerES = $target->months->sum(fn ($m) => $m->has_5_weeks ? 5 : 4);
            $totalExpected = $expectedPerES * $applicableES->count();

            $metrics = $this->calculateSubmissionMetrics($targetSubs, $totalExpected, $target->deadline_date);
            $deadline = Carbon::parse($target->deadline_date);
            $daysRemaining = $today->diffInDays($deadline, false);
            $isCompleted = $totalExpected > 0 && $metrics['approved'] >= $totalExpected;
            $isOverdue = !$isCompleted && $daysRemaining < 0;

            $cardStatus = $isCompleted ? 'completed' : ($isOverdue ? 'overdue' : 'active');

            $targetCards[] = [
                'target' => $target,
                'deadline' => $deadline,
                'days_remaining' => $daysRemaining,
                'is_completed' => $isCompleted,
                'is_overdue' => $isOverdue,
                'status' => $cardStatus,
                'assignments_count' => $applicableES->count(),
                'metrics' => $metrics,
            ];

            $summary['total_targets']++;
            if ($isOverdue) {
                $summary['overdue_targets']++;
            }
            $summary['total_approved'] += $metrics['approved'];
            $summary['total_expected'] += $totalExpected;
            $summary['on_time_weeks'] += $metrics['on_time'];
            $summary['late_weeks'] += $metrics['late'];
        }

        $summary['submitted_weeks'] = $summary['on_time_weeks'] + $summary['late_weeks'];
        $summary['approval_rate'] = $summary['total_expected'] > 0
            ? (int) round(($summary['total_approved'] / $summary['total_expected']) * 100)
            : 0;
        $summary['on_time_rate'] = $summary['submitted_weeks'] > 0
            ? (int) round(($summary['on_time_weeks'] / $summary['submitted_weeks']) * 100)
            : 0;

        $categoryOptions = $monitorRoles->map(fn ($r) => $r->subjectCategory->name ?? null)
            ->filter()->unique()->sort()->values();

        return view('employee.lesson_plan.monitoring.index', compact(
            'title',
            'targets',
            'targetCards',
            'monitorRoles',
            'summary',
            'categoryOptions'
        ));
    }

    public function showTarget($id)
    {
        $title = 'Monitoring Lesson Plan Target Details';
        $employeeId = auth()->user()->employee->id ?? null;

        if (!$employeeId) {
            return redirect()->back()->with('error', 'Employee record not found.');
        }

        $target = LessonPlanTarget::with(['months', 'subjectCategories'])->findOrFail($id);

        $monitorRoles = SubjectCategoryMonitor::with('subjectCategory')
            ->where('employee_id', $employeeId)
            ->get();
        if ($monitorRoles->isEmpty()) {
            return redirect()->back()->with('error', 'You do not have access to monitor lesson plans.');
        }

        $monitoredCategoryIds = $monitorRoles->pluck('subject_category_id')->toArray();
        if ($target->subjectCategories->isNotEmpty()) {
            $monitoredCategoryIds = array_values(array_intersect($monitoredCategoryIds, $target->subjectCategories->pluck('id')->toArray()));
        }

        // Get Employee Subjects that fall under these categories
        $employeeSubjects = EmployeeSubject::with(['employee.user', 'subject.subjectCategory', 'schoolClass'])
            ->whereHas('subject', function ($q) use ($monitoredCategoryIds) {
                $q->whereIn('subject_category_id', $monitoredCategoryIds);
            })
            ->get();

        // Get all submissions for this target and these employee subjects
        $submissions = LessonPlanSubmission::whereHas('lessonPlanTargetMonth', function ($q) use ($id) {
            $q->where('lesson_plan_target_id', $id);
        })
            ->whereIn('employee_subject_id', $employeeSubjects->pluck('id'))
            ->get();

        $submissionsByES = $submissions->groupBy('employee_subject_id');
        $expectedSubmissionsPerES = $target->months->sum(fn ($month) => $month->has_5_weeks ? 5 : 4);

        $groupedData = [];
        $teacherBuckets = [];

        foreach ($employeeSubjects as $es) {
            $catName = $es->subject->subjectCategory->name ?? 'Unknown Category';
            $subName = $es->subject->name ?? 'Unknown Subject';
            $subjectId = $es->subject_id;
            $teacherId = $es->employee_id;
            $teacherName = $es->employee->user->name ?? 'Unknown User';
            $className = $es->schoolClass->name ?? '';

            if (!isset($groupedData[$subjectId])) {
                $groupedData[$subjectId] = [
                    'subject_id' => $subjectId,
                    'category_name' => $catName,
                    'subject_name' => $subName,
                    'total_expected' => 0,
                    'teacher_ids' => [],
                    'submissions' => collect(),
                ];
            }
            $groupedData[$subjectId]['total_expected'] += $expectedSubmissionsPerES;
            $groupedData[$subjectId]['teacher_ids'][$teacherId] = true;
            $groupedData[$subjectId]['submissions'] = $groupedData[$subjectId]['submissions']
                ->merge($submissionsByES->get($es->id, collect()));

            if (!isset($teacherBuckets[$teacherId])) {
                $teacherBuckets[$teacherId] = [
                    'employee_id' => $teacherId,
                    'employee_name' => $teacherName,
                    'total_expected' => 0,
                    'assignments' => [],
                    'submissions' => collect(),
                ];
            }
            $teacherBuckets[$teacherId]['total_expected'] += $expectedSubmissionsPerES;
            $teacherBuckets[$teacherId]['assignments'][] = [
                'subject_id' => $subjectId,
                'subject_name' => $subName,
                'class_name' => $className,
                'category_name' => $catName,
            ];
            $teacherBuckets[$teacherId]['submissions'] = $teacherBuckets[$teacherId]['submissions']
                ->merge($submissionsByES->get($es->id, collect()));
        }

        // Calculate overall progress and deadline compliance for each subject
        foreach ($groupedData as $subjectId => &$data) {
            $metrics = $this->calculateSubmissionMetrics($data['submissions'], $data['total_expected'], $target->deadline_date);
            $data['teacher_count'] = count($data['teacher_ids']);
            $data['total_approved'] = $metrics['approved'];
            $data['total_submitted'] = $metrics['submitted'];
            $data['total_revision'] = $metrics['revision'];
            $data['total_unfilled'] = $metrics['unfilled'];
            $data['progress_approved'] = $metrics['pct_approved'];
            $data['progress_submitted'] = $metrics['pct_submitted'];
            $data['progress_revision'] = $metrics['pct_revision'];
            $data['progress'] = $metrics['pct_approved'];
            $data['on_time_count'] = $metrics['on_time'];
            $data['late_count'] = $metrics['late'];
            $data['not_submitted_count'] = $metrics['not_submitted'];
            $data['earliest_submit_at'] = $metrics['earliest_submit_at'];
            $data['latest_first_submit_at'] = $metrics['latest_first_submit_at'];
            $data['max_days_late'] = $metrics['max_days_late'];
            $data['filter_status'] = $this->resolveComplianceFilterStatus($metrics, $data['total_expected']);
            unset($data['teacher_ids'], $data['submissions']);
        }
        unset($data);

        uasort($groupedData, fn ($a, $b) => strnatcasecmp($a['category_name'] . ' ' . $a['subject_name'], $b['category_name'] . ' ' . $b['subject_name']));

        // Build per-teacher rows
        $teacherRows = [];
        foreach ($teacherBuckets as $bucket) {
            $metrics = $this->calculateSubmissionMetrics($bucket['submissions'], $bucket['total_expected'], $target->deadline_date);
            $assignments = collect($bucket['assignments'])
                ->sortBy(fn ($a) => $a['subject_name'] . ' ' . $a['class_name'], SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
                ->all();

            $teacherRows[] = [
                'employee_id' => $bucket['employee_id'],
                'employee_name' => $bucket['employee_name'],
                'assignments' => $assignments,
                'assignments_count' => count($assignments),
                'total_expected' => $bucket['total_expected'],
                'total_approved' => $metrics['approved'],
                'total_submitted' => $metrics['submitted'],
                'total_revision' => $metrics['revision'],
                'total_unfilled' => $metrics['unfilled'],
                'progress_approved' => $metrics['pct_approved'],
                'progress_submitted' => $metrics['pct_submitted'],
                'progress_revision' => $metrics['pct_revision'],
                'on_time_count' => $metrics['on_time'],
                'late_count' => $metrics['late'],
                'not_submitted_count' => $metrics['not_submitted'],
                'earliest_submit_at' => $metrics['earliest_submit_at'],
                'latest_first_submit_at' => $metrics['latest_first_submit_at'],
                'max_days_late' => $metrics['max_days_late'],
                'filter_status' => $this->resolveComplianceFilterStatus($metrics, $bucket['total_expected']),
                'search_blob' => strtolower($bucket['employee_name'] . ' ' . collect($assignments)->map(fn ($a) => $a['subject_name'] . ' ' . $a['class_name'] . ' ' . $a['category_name'])->implode(' ')),
            ];
        }

        usort($teacherRows, fn ($a, $b) => strnatcasecmp($a['employee_name'], $b['employee_name']));

        $deadline = Carbon::parse($target->deadline_date);
        $daysRemaining = Carbon::today()->diffInDays($deadline, false);
        $totalExpectedAll = $expectedSubmissionsPerES * $employeeSubjects->count();
        $overallMetrics = $this->calculateSubmissionMetrics($submissions, $totalExpectedAll, $target->deadline_date);

        $summary = [
            'subjects_total' => count($groupedData),
            'teachers_total' => count($teacherRows),
            'assignments_total' => $employeeSubjects->count(),
            'expected_weeks' => $totalExpectedAll,
            'approved_weeks' => $overallMetrics['approved'],
            'on_time_weeks' => $overallMetrics['on_time'],
            'late_weeks' => $overallMetrics['late'],
            'missing_or_revision_weeks' => $overallMetrics['not_submitted'] + $overallMetrics['revision'],
            'approval_rate' => $overallMetrics['pct_approved'],
        ];

        $categoryOptions = collect($groupedData)->pluck('category_name')->filter()->unique()->sort()->values();

        return view('employee.lesson_plan.monitoring.show', compact(
            'title',
            'target',
            'deadline',
            'daysRemaining',
            'groupedData',
            'teacherRows',
            'monitorRoles',
            'summary',
            'categoryOptions'
        ));
    }

    public function printTarget(Request $request, $id)
    {
        $title = 'Print Lesson Plan Target Details';
        $employeeId = auth()->user()->employee->id ?? null;

        if (!$employeeId) {
            return redirect()->back()->with('error', 'Employee record not found.');
        }

        $target = LessonPlanTarget::with(['months', 'subjectCategories'])->findOrFail($id);

        $monitorRoles = SubjectCategoryMonitor::where('employee_id', $employeeId)->get();
        if ($monitorRoles->isEmpty()) {
            return redirect()->back()->with('error', 'You do not have access to monitor lesson plans.');
        }

        $monitoredCategoryIds = $monitorRoles->pluck('subject_category_id')->toArray();
        if ($target->subjectCategories->isNotEmpty()) {
            $monitoredCategoryIds = array_values(array_intersect($monitoredCategoryIds, $target->subjectCategories->pluck('id')->toArray()));
        }

        $selectedCategories = $request->input('category_ids', []);
        
        // Filter monitored categories by selected categories if any are provided
        if (!empty($selectedCategories)) {
            $monitoredCategoryIds = array_intersect($monitoredCategoryIds, $selectedCategories);
        }

        if (empty($monitoredCategoryIds)) {
            return redirect()->back()->with('error', 'No categories selected to print.');
        }

        $employeeSubjects = \App\Models\EmployeeSubject::with(['employee.user', 'subject.subjectCategory', 'schoolClass'])
            ->whereHas('subject', function($q) use ($monitoredCategoryIds) {
                $q->whereIn('subject_category_id', $monitoredCategoryIds);
            })
            ->get();

        $submissions = LessonPlanSubmission::whereHas('lessonPlanTargetMonth', function($q) use ($id) {
                $q->where('lesson_plan_target_id', $id);
            })
            ->whereIn('employee_subject_id', $employeeSubjects->pluck('id'))
            ->get();

        $expectedSubmissionsPerES = $target->months->sum(function($month) {
            return $month->has_5_weeks ? 5 : 4;
        });

        $groupedData = [];

        foreach ($employeeSubjects as $es) {
            $catName = $es->subject->subjectCategory->name ?? 'Unknown Category';
            $subName = $es->subject->name ?? 'Unknown Subject';
            $subjectId = $es->subject_id;

            if (!isset($groupedData[$subjectId])) {
                $groupedData[$subjectId] = [
                    'category_name' => $catName,
                    'subject_name' => $subName,
                    'total_approved' => 0,
                    'total_submitted' => 0,
                    'total_revision' => 0,
                    'total_expected' => 0,
                    'details' => []
                ];
            }

            $approvedCount = $submissions->where('employee_subject_id', $es->id)->where('status', 'approved')->count();
            $submittedCount = $submissions->where('employee_subject_id', $es->id)->where('status', 'submitted')->count();
            $revisionCount = $submissions->where('employee_subject_id', $es->id)->where('status', 'need_revision')->count();
            
            $groupedData[$subjectId]['total_approved'] += $approvedCount;
            $groupedData[$subjectId]['total_submitted'] += $submittedCount;
            $groupedData[$subjectId]['total_revision'] += $revisionCount;
            $groupedData[$subjectId]['total_expected'] += $expectedSubmissionsPerES;
        }

        foreach ($groupedData as &$data) {
            $data['progress_approved'] = $data['total_expected'] > 0 ? round(($data['total_approved'] / $data['total_expected']) * 100) : 0;
            $data['progress_submitted'] = $data['total_expected'] > 0 ? round(($data['total_submitted'] / $data['total_expected']) * 100) : 0;
            $data['progress_revision'] = $data['total_expected'] > 0 ? round(($data['total_revision'] / $data['total_expected']) * 100) : 0;
            $data['progress'] = $data['progress_approved']; 
        }

        return view('employee.lesson_plan.monitoring.print', compact('title', 'target', 'groupedData'));
    }

    public function showSubject($id, $subject_id)
    {
        $title = 'Monitoring Lesson Plan Subject Details';
        $target = LessonPlanTarget::with(['months', 'subjectCategories'])->findOrFail($id);

        $user = auth()->user();
        $employeeId = $user->employee->id ?? 0;

        $monitorRoles = SubjectCategoryMonitor::where('employee_id', $employeeId)->get();
        if ($monitorRoles->isEmpty()) {
            return redirect()->route('employee.lesson-plan.monitoring.index')->with('error', 'You are not assigned as a monitor.');
        }

        $monitoredCategoryIds = $monitorRoles->pluck('subject_category_id')->toArray();
        $subject = Subject::with('subjectCategory')->findOrFail($subject_id);

        if (!$target->appliesToCategory($subject->subject_category_id) || !in_array($subject->subject_category_id, $monitoredCategoryIds)) {
            return redirect()->route('employee.lesson-plan.monitoring.show', $id)->with('error', 'You do not have permission to monitor this subject.');
        }

        $employeeSubjects = EmployeeSubject::with(['employee.user', 'schoolClass'])
            ->where('subject_id', $subject_id)
            ->get()
            ->sortBy(function ($es) {
                return ($es->employee->user->name ?? 'Unknown User') . ' ' . ($es->schoolClass->name ?? '');
            }, SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $submissions = LessonPlanSubmission::with(['approvals.approverEmployee.user', 'lessonPlanTargetMonth'])
            ->whereHas('lessonPlanTargetMonth', function ($q) use ($id) {
                $q->where('lesson_plan_target_id', $id);
            })
            ->whereIn('employee_subject_id', $employeeSubjects->pluck('id'))
            ->get();

        $submissionsByES = $submissions->groupBy('employee_subject_id');
        $expectedSubmissionsPerES = $target->months->sum(fn ($month) => $month->has_5_weeks ? 5 : 4);

        $details = [];
        foreach ($employeeSubjects as $es) {
            $esSubmissions = $submissionsByES->get($es->id, collect());
            $metrics = $this->calculateSubmissionMetrics($esSubmissions, $expectedSubmissionsPerES, $target->deadline_date);
            $subBySlot = $esSubmissions->keyBy(fn ($s) => $s->lesson_plan_target_month_id . ':' . $s->week_number);

            $weekEntries = [];
            foreach ($target->months as $month) {
                $maxWeek = $month->has_5_weeks ? 5 : 4;
                for ($w = 1; $w <= $maxWeek; $w++) {
                    $sub = $subBySlot->get($month->id . ':' . $w);
                    $compliance = $sub
                        ? $sub->deadlineCompliance($target->deadline_date)
                        : [
                            'status' => 'not_submitted',
                            'submitted_at' => null,
                            'days_diff' => 0,
                            'label' => 'Not Submitted',
                        ];

                    $approvalsHistory = $sub
                        ? $sub->approvals->map(function ($ap) {
                            return [
                                'status' => $ap->status,
                                'approver' => $ap->approverEmployee->user->name ?? 'Approver',
                                'date' => $ap->created_at ? $ap->created_at->format('d M Y H:i') : '',
                                'comments' => $ap->comments ?? '',
                            ];
                        })->values()
                        : collect();

                    $weekEntries[] = [
                        'month_label' => trim($month->month . ' ' . $month->year),
                        'week_number' => $w,
                        'submission' => $sub,
                        'compliance' => $compliance,
                        'approvals_history' => $approvalsHistory,
                    ];
                }
            }

            $details[] = [
                'employee_subject_id' => $es->id,
                'employee_name' => $es->employee->user->name ?? 'Unknown User',
                'class_name' => $es->schoolClass->name ?? '',
                'approved_count' => $metrics['approved'],
                'submitted_count' => $metrics['submitted'],
                'revision_count' => $metrics['revision'],
                'unfilled_count' => $metrics['unfilled'],
                'expected_count' => $expectedSubmissionsPerES,
                'progress_approved' => $metrics['pct_approved'],
                'progress_submitted' => $metrics['pct_submitted'],
                'progress_revision' => $metrics['pct_revision'],
                'progress' => $metrics['pct_approved'],
                'on_time_count' => $metrics['on_time'],
                'late_count' => $metrics['late'],
                'not_submitted_count' => $metrics['not_submitted'],
                'earliest_submit_at' => $metrics['earliest_submit_at'],
                'latest_first_submit_at' => $metrics['latest_first_submit_at'],
                'max_days_late' => $metrics['max_days_late'],
                'filter_status' => $this->resolveComplianceFilterStatus($metrics, $expectedSubmissionsPerES),
                'submissions' => $esSubmissions,
                'week_entries' => $weekEntries,
            ];
        }

        $deadline = Carbon::parse($target->deadline_date);
        $daysRemaining = Carbon::today()->diffInDays($deadline, false);
        $totalExpectedAll = $expectedSubmissionsPerES * $employeeSubjects->count();
        $overallMetrics = $this->calculateSubmissionMetrics($submissions, $totalExpectedAll, $target->deadline_date);

        $summary = [
            'assignments_total' => count($details),
            'expected_weeks' => $totalExpectedAll,
            'approved_weeks' => $overallMetrics['approved'],
            'on_time_weeks' => $overallMetrics['on_time'],
            'late_weeks' => $overallMetrics['late'],
            'missing_or_revision_weeks' => $overallMetrics['not_submitted'] + $overallMetrics['revision'],
        ];

        $classOptions = collect($details)->pluck('class_name')->filter()->unique()->sort(SORT_NATURAL)->values();

        return view('employee.lesson_plan.monitoring.subject', compact(
            'title',
            'target',
            'subject',
            'details',
            'deadline',
            'daysRemaining',
            'summary',
            'classOptions'
        ));
    }

    public function notifyTarget(Request $request, $id)
    {
        $employeeId = auth()->user()->employee->id ?? null;

        if (!$employeeId) {
            return redirect()->back()->with('error', 'Employee record not found.');
        }

        $target = LessonPlanTarget::with(['months', 'subjectCategories'])->findOrFail($id);

        $monitorRoles = SubjectCategoryMonitor::where('employee_id', $employeeId)->get();
        if ($monitorRoles->isEmpty()) {
            return redirect()->back()->with('error', 'You do not have access to monitor lesson plans.');
        }

        $monitoredCategoryIds = $monitorRoles->pluck('subject_category_id')->toArray();
        if ($target->subjectCategories->isNotEmpty()) {
            $monitoredCategoryIds = array_values(array_intersect($monitoredCategoryIds, $target->subjectCategories->pluck('id')->toArray()));
        }

        $selectedCategories = $request->input('category_ids', []);
        
        if (!empty($selectedCategories)) {
            $monitoredCategoryIds = array_intersect($monitoredCategoryIds, $selectedCategories);
        }

        if (empty($monitoredCategoryIds)) {
            return redirect()->back()->with('error', 'No categories selected to notify.');
        }

        $whatsappNumbersInput = $request->input('whatsapp_numbers');
        if (empty($whatsappNumbersInput)) {
            return redirect()->back()->with('error', 'Please provide at least one WhatsApp number.');
        }

        $rawNumbers = array_filter(array_map('trim', explode(',', $whatsappNumbersInput)));
        $validNumbers = [];
        foreach ($rawNumbers as $num) {
            $num = preg_replace('/[^0-9]/', '', $num);
            if (substr($num, 0, 2) === '62') {
                $validNumbers[] = $num;
            } elseif (substr($num, 0, 1) === '0') {
                $validNumbers[] = '62' . substr($num, 1);
            }
        }

        if (empty($validNumbers)) {
            return redirect()->back()->with('error', 'No valid Indonesian WhatsApp numbers found (must start with 62 or 0).');
        }

        $employeeSubjects = \App\Models\EmployeeSubject::with(['employee.user', 'subject.subjectCategory', 'schoolClass'])
            ->whereHas('subject', function($q) use ($monitoredCategoryIds) {
                $q->whereIn('subject_category_id', $monitoredCategoryIds);
            })
            ->get();

        $submissions = LessonPlanSubmission::with(['lessonPlanTargetMonth'])
            ->whereHas('lessonPlanTargetMonth', function($q) use ($id) {
                $q->where('lesson_plan_target_id', $id);
            })
            ->whereIn('employee_subject_id', $employeeSubjects->pluck('id'))
            ->get();

        $expectedSubmissionsPerES = $target->months->sum(function($month) {
            return $month->has_5_weeks ? 5 : 4;
        });

        $teachersNotAchieved = [];
        $approversPending = [];

        $subjectIds = $employeeSubjects->pluck('subject_id')->unique();
        $classIds = $employeeSubjects->pluck('school_class_id')->unique()->filter();
        
        $approversQuery = \App\Models\SubjectCategoryApprover::with('employee.user')
            ->whereIn('subject_id', $subjectIds);
            
        if ($classIds->isNotEmpty()) {
            $approversQuery->where(function($q) use ($classIds) {
                $q->whereIn('school_class_id', $classIds)
                  ->orWhereNull('school_class_id');
            });
        }
        $approvers = $approversQuery->get();

        foreach ($employeeSubjects as $es) {
            $teacherName = $es->employee->user->name ?? 'Unknown Teacher';
            $subjectName = $es->subject->name ?? 'Unknown Subject';
            $className = $es->schoolClass->name ?? '';
            $catName = $es->subject->subjectCategory->name ?? 'Unknown Category';
            $subjectDisplay = $subjectName . ' (' . $className . ')';

            $esSubmissions = $submissions->where('employee_subject_id', $es->id);
            
            $approvedCount = $esSubmissions->where('status', 'approved')->count();
            $submittedCount = $esSubmissions->where('status', 'submitted')->count();
            $revisionCount = $esSubmissions->where('status', 'need_revision')->count();
            
            $missingCount = $expectedSubmissionsPerES - ($approvedCount + $submittedCount + $revisionCount);
            if ($missingCount < 0) $missingCount = 0;

            if ($missingCount > 0 || $revisionCount > 0) {
                if (!isset($teachersNotAchieved[$catName])) {
                    $teachersNotAchieved[$catName] = [];
                }
                if (!isset($teachersNotAchieved[$catName][$teacherName])) {
                    $teachersNotAchieved[$catName][$teacherName] = [];
                }
                $details = [];
                if ($missingCount > 0) $details[] = "Not Submitted: $missingCount";
                if ($revisionCount > 0) $details[] = "Need Revision: $revisionCount";
                
                $teachersNotAchieved[$catName][$teacherName][] = $subjectDisplay . " - " . implode(', ', $details);
            }

            foreach ($esSubmissions->where('status', 'submitted') as $sub) {
                $level = $sub->current_approval_level;
                $approver = $approvers->where('subject_id', $es->subject_id)
                                      ->where('school_class_id', $es->school_class_id)
                                      ->where('level', $level)
                                      ->first();
                
                // Fallback to null school_class_id if exact match not found
                if (!$approver) {
                    $approver = $approvers->where('subject_id', $es->subject_id)
                                          ->where('school_class_id', null)
                                          ->where('level', $level)
                                          ->first();
                }
                
                if ($approver && $approver->employee && $approver->employee->user) {
                    $approverName = $approver->employee->user->name;
                    $monthName = $sub->lessonPlanTargetMonth->month_name ?? '';
                    $weekName = $sub->week_number;
                    
                    if (!isset($approversPending[$catName])) {
                        $approversPending[$catName] = [];
                    }
                    if (!isset($approversPending[$catName][$approverName])) {
                        $approversPending[$catName][$approverName] = [];
                    }
                    
                    $approversPending[$catName][$approverName][] = "Teacher: $teacherName, Subject: $subjectDisplay, Month: $monthName, Week: $weekName";
                }
            }
        }

        $messageText = "*Lesson Plan Monitoring Report*\n";
        $messageText .= "Target: " . $target->title . "\n\n";
        
        $messageText .= "*Teachers Not Achieved (Revision / Not Submitted):*\n";
        if (empty($teachersNotAchieved)) {
            $messageText .= "- All achieved.\n";
        } else {
            foreach ($teachersNotAchieved as $catName => $teachers) {
                $messageText .= "\n*[{$catName}]*\n";
                foreach ($teachers as $teacher => $subjects) {
                    $messageText .= "• *$teacher*\n";
                    foreach ($subjects as $subj) {
                        $messageText .= "   - $subj\n";
                    }
                }
            }
        }

        $messageText .= "\n*Pending Approvals (Submitted but not reviewed):*\n";
        if (empty($approversPending)) {
            $messageText .= "- No pending approvals.\n";
        } else {
            foreach ($approversPending as $catName => $approversList) {
                $messageText .= "\n*[{$catName}]*\n";
                foreach ($approversList as $approver => $items) {
                    $messageText .= "• *$approver*\n";
                    foreach ($items as $item) {
                        $messageText .= "   - $item\n";
                    }
                }
            }
        }

        $maxLength = 5000;
        $messages = [];
        
        if (strlen($messageText) > $maxLength) {
            $lines = explode("\n", $messageText);
            $currentMessage = "";
            $part = 1;
            foreach ($lines as $line) {
                if (strlen($currentMessage) + strlen($line) + 1 > $maxLength) {
                    $messages[] = $currentMessage . "\n_(Continued in next message)_";
                    $part++;
                    $currentMessage = "*Lesson Plan Monitoring Report (Part $part)*\n" . $line . "\n";
                } else {
                    $currentMessage .= $line . "\n";
                }
            }
            if (!empty(trim($currentMessage))) {
                $messages[] = $currentMessage;
            }
        } else {
            $messages[] = $messageText;
        }

        foreach ($validNumbers as $targetNumber) {
            foreach ($messages as $msg) {
                $data = [
                    'api_key' => '7bd77f56d1e7fc38a07739594d0b4b7c0f0e594c',
                    'sender'  => '325293',
                    'number'  => $targetNumber,
                    'message' => $msg
                ];

                $curl = curl_init();
                curl_setopt_array($curl, array(
                  CURLOPT_URL => "https://mhisnetshield.us/apiv2/send-message.php",
                  CURLOPT_RETURNTRANSFER => true,
                  CURLOPT_ENCODING => "",
                  CURLOPT_MAXREDIRS => 10,
                  CURLOPT_TIMEOUT => 0,
                  CURLOPT_FOLLOWLOCATION => true,
                  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                  CURLOPT_CUSTOMREQUEST => "POST",
                  CURLOPT_POSTFIELDS => json_encode($data)
                ));

                $response = curl_exec($curl);
                curl_close($curl);
            }
        }

        return redirect()->back()->with('success', 'WhatsApp Notification sent successfully!');
    }

    /**
     * Export per-teacher, per-subject/class, and weekly compliance data to a multi-sheet Excel file.
     */
    public function exportTarget(Request $request, $id)
    {
        $employeeId = auth()->user()->employee->id ?? null;
        if (!$employeeId) {
            return redirect()->back()->with('error', 'Employee record not found.');
        }

        $target = LessonPlanTarget::with(['months', 'subjectCategories'])->findOrFail($id);

        $monitorRoles = SubjectCategoryMonitor::with('subjectCategory')
            ->where('employee_id', $employeeId)
            ->get();
        if ($monitorRoles->isEmpty()) {
            return redirect()->back()->with('error', 'You do not have access to monitor lesson plans.');
        }

        $monitoredCategoryIds = $monitorRoles->pluck('subject_category_id')->toArray();
        if ($target->subjectCategories->isNotEmpty()) {
            $monitoredCategoryIds = array_values(array_intersect(
                $monitoredCategoryIds,
                $target->subjectCategories->pluck('id')->toArray()
            ));
        }

        $selectedCategories = array_filter(array_map('intval', (array) $request->input('category_ids', [])));
        if ($request->has('category_ids')) {
            $monitoredCategoryIds = array_values(array_intersect($monitoredCategoryIds, $selectedCategories));
        }

        if (empty($monitoredCategoryIds)) {
            return redirect()->back()->with('error', 'Please select at least one category to export.');
        }

        $categoryNames = SubjectCategory::whereIn('id', $monitoredCategoryIds)
            ->orderBy('name')
            ->pluck('name')
            ->all();

        $employeeSubjects = EmployeeSubject::with(['employee.user', 'subject.subjectCategory', 'schoolClass'])
            ->whereHas('subject', function ($q) use ($monitoredCategoryIds) {
                $q->whereIn('subject_category_id', $monitoredCategoryIds);
            })
            ->get()
            ->sortBy(function ($es) {
                return ($es->employee->user->name ?? 'Unknown User')
                    . '|' . ($es->subject->name ?? '')
                    . '|' . ($es->schoolClass->name ?? '');
            }, SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $submissions = LessonPlanSubmission::whereHas('lessonPlanTargetMonth', function ($q) use ($id) {
            $q->where('lesson_plan_target_id', $id);
        })
            ->whereIn('employee_subject_id', $employeeSubjects->pluck('id'))
            ->get();

        $submissionsByES = $submissions->groupBy('employee_subject_id');
        $expectedPerES = $target->months->sum(fn ($month) => $month->has_5_weeks ? 5 : 4);
        $deadlineFormatted = Carbon::parse($target->deadline_date)->format('d M Y');

        $teacherBuckets = [];
        $subjectClassRows = [];
        $weeklyRows = [];

        $scTotals = [
            'expected' => 0,
            'submitted_total' => 0,
            'on_time' => 0,
            'late' => 0,
            'not_submitted' => 0,
            'approved' => 0,
            'in_review' => 0,
            'revision' => 0,
            'max_late' => 0,
        ];

        $scIndex = 0;
        $weeklyIndex = 0;

        foreach ($employeeSubjects as $es) {
            $teacherId = $es->employee_id;
            $teacherName = $es->employee->user->name ?? 'Unknown User';
            $catName = $es->subject->subjectCategory->name ?? 'Unknown Category';
            $subName = $es->subject->name ?? 'Unknown Subject';
            $className = $es->schoolClass->name ?? '';

            $esSubs = $submissionsByES->get($es->id, collect());
            $metrics = $this->calculateSubmissionMetrics($esSubs, $expectedPerES, $target->deadline_date);
            $submittedTotal = $metrics['on_time'] + $metrics['late'];
            $onTimeRate = $expectedPerES > 0 ? round($metrics['on_time'] / $expectedPerES, 4) : 0;

            $subjectClassRows[] = [
                ++$scIndex,
                $teacherName,
                $subName,
                $className,
                $expectedPerES,
                $submittedTotal,
                $metrics['on_time'],
                $metrics['late'],
                $metrics['not_submitted'],
                $onTimeRate,
                $metrics['approved'],
                $metrics['submitted'],
                $metrics['revision'],
                $metrics['earliest_submit_at'] ? $metrics['earliest_submit_at']->format('d M Y H:i') : '-',
                $metrics['max_days_late'],
                $catName,
            ];

            $scTotals['expected'] += $expectedPerES;
            $scTotals['submitted_total'] += $submittedTotal;
            $scTotals['on_time'] += $metrics['on_time'];
            $scTotals['late'] += $metrics['late'];
            $scTotals['not_submitted'] += $metrics['not_submitted'];
            $scTotals['approved'] += $metrics['approved'];
            $scTotals['in_review'] += $metrics['submitted'];
            $scTotals['revision'] += $metrics['revision'];
            $scTotals['max_late'] = max($scTotals['max_late'], $metrics['max_days_late']);

            if (!isset($teacherBuckets[$teacherId])) {
                $teacherBuckets[$teacherId] = [
                    'employee_name' => $teacherName,
                    'categories' => [],
                    'assignments_count' => 0,
                    'expected' => 0,
                    'submissions' => collect(),
                ];
            }
            $teacherBuckets[$teacherId]['categories'][$catName] = true;
            $teacherBuckets[$teacherId]['assignments_count']++;
            $teacherBuckets[$teacherId]['expected'] += $expectedPerES;
            $teacherBuckets[$teacherId]['submissions'] = $teacherBuckets[$teacherId]['submissions']->merge($esSubs);

            $subBySlot = $esSubs->keyBy(fn ($s) => $s->lesson_plan_target_month_id . ':' . $s->week_number);
            foreach ($target->months as $month) {
                $maxWeek = $month->has_5_weeks ? 5 : 4;
                $monthLabel = trim($month->month . ' ' . $month->year);
                for ($w = 1; $w <= $maxWeek; $w++) {
                    $sub = $subBySlot->get($month->id . ':' . $w);
                    $comp = $sub
                        ? $sub->deadlineCompliance($target->deadline_date)
                        : ['status' => 'not_submitted', 'submitted_at' => null, 'days_diff' => 0, 'label' => '-'];

                    $deadlineLabel = $comp['status'] === 'on_time'
                        ? 'On Time'
                        : ($comp['status'] === 'late' ? 'Late' : 'Not Submitted');

                    $approvalLabel = 'Not Submitted';
                    if ($sub && $sub->status !== 'draft') {
                        if ($sub->status === 'approved') {
                            $approvalLabel = 'Approved';
                        } elseif ($sub->status === 'need_revision') {
                            $approvalLabel = 'Needs Revision';
                        } else {
                            $approvalLabel = 'In Review (L' . $sub->current_approval_level . ')';
                        }
                    }

                    $weeklyRows[] = [
                        ++$weeklyIndex,
                        $teacherName,
                        $subName,
                        $className,
                        $monthLabel,
                        'Week ' . $w,
                        $deadlineLabel,
                        $comp['status'] === 'not_submitted' ? '-' : $comp['label'],
                        $comp['submitted_at'] ? $comp['submitted_at']->format('d M Y H:i') : '-',
                        $deadlineFormatted,
                        $approvalLabel,
                        ($sub && $sub->status !== 'draft') ? ($sub->title ?: '-') : '-',
                        $catName,
                    ];
                }
            }
        }

        uasort($teacherBuckets, fn ($a, $b) => strnatcasecmp($a['employee_name'], $b['employee_name']));

        $teacherRows = [];
        $teacherTotals = [
            'assignments' => 0,
            'expected' => 0,
            'submitted_total' => 0,
            'on_time' => 0,
            'late' => 0,
            'not_submitted' => 0,
            'approved' => 0,
            'in_review' => 0,
            'revision' => 0,
            'max_late' => 0,
        ];

        $tIndex = 0;
        foreach ($teacherBuckets as $bucket) {
            $metrics = $this->calculateSubmissionMetrics($bucket['submissions'], $bucket['expected'], $target->deadline_date);
            $submittedTotal = $metrics['on_time'] + $metrics['late'];
            $onTimeRate = $bucket['expected'] > 0 ? round($metrics['on_time'] / $bucket['expected'], 4) : 0;
            $submissionRate = $bucket['expected'] > 0 ? round($submittedTotal / $bucket['expected'], 4) : 0;

            $cats = array_keys($bucket['categories']);
            natcasesort($cats);

            if ($bucket['expected'] > 0 && $metrics['not_submitted'] === 0 && $metrics['late'] === 0) {
                $complianceStatus = '100% On Time';
            } elseif ($bucket['expected'] > 0 && $metrics['not_submitted'] === 0 && $metrics['late'] > 0) {
                $complianceStatus = 'Completed (With Late)';
            } elseif ($submittedTotal === 0) {
                $complianceStatus = 'Not Started';
            } elseif ($metrics['late'] > 0) {
                $complianceStatus = 'Incomplete (Has Late)';
            } else {
                $complianceStatus = 'Incomplete (On Track)';
            }

            $teacherRows[] = [
                ++$tIndex,
                $bucket['employee_name'],
                $bucket['expected'],
                $submittedTotal,
                $metrics['on_time'],
                $metrics['late'],
                $metrics['not_submitted'],
                $onTimeRate,
                $submissionRate,
                $complianceStatus,
                $metrics['approved'],
                $metrics['submitted'],
                $metrics['revision'],
                $metrics['earliest_submit_at'] ? $metrics['earliest_submit_at']->format('d M Y H:i') : '-',
                $metrics['max_days_late'],
                $bucket['assignments_count'],
                implode(', ', $cats),
            ];

            $teacherTotals['assignments'] += $bucket['assignments_count'];
            $teacherTotals['expected'] += $bucket['expected'];
            $teacherTotals['submitted_total'] += $submittedTotal;
            $teacherTotals['on_time'] += $metrics['on_time'];
            $teacherTotals['late'] += $metrics['late'];
            $teacherTotals['not_submitted'] += $metrics['not_submitted'];
            $teacherTotals['approved'] += $metrics['approved'];
            $teacherTotals['in_review'] += $metrics['submitted'];
            $teacherTotals['revision'] += $metrics['revision'];
            $teacherTotals['max_late'] = max($teacherTotals['max_late'], $metrics['max_days_late']);
        }

        $teacherTotalRow = [
            '',
            'TOTAL (' . count($teacherRows) . ' Teachers)',
            $teacherTotals['expected'],
            $teacherTotals['submitted_total'],
            $teacherTotals['on_time'],
            $teacherTotals['late'],
            $teacherTotals['not_submitted'],
            $teacherTotals['expected'] > 0 ? round($teacherTotals['on_time'] / $teacherTotals['expected'], 4) : 0,
            $teacherTotals['expected'] > 0 ? round($teacherTotals['submitted_total'] / $teacherTotals['expected'], 4) : 0,
            '',
            $teacherTotals['approved'],
            $teacherTotals['in_review'],
            $teacherTotals['revision'],
            '',
            $teacherTotals['max_late'],
            $teacherTotals['assignments'],
            '',
        ];

        $subjectClassTotalRow = [
            '',
            'TOTAL (' . count($subjectClassRows) . ' Assignments)',
            '',
            '',
            $scTotals['expected'],
            $scTotals['submitted_total'],
            $scTotals['on_time'],
            $scTotals['late'],
            $scTotals['not_submitted'],
            $scTotals['expected'] > 0 ? round($scTotals['on_time'] / $scTotals['expected'], 4) : 0,
            $scTotals['approved'],
            $scTotals['in_review'],
            $scTotals['revision'],
            '',
            $scTotals['max_late'],
            '',
        ];

        $exportData = [
            'meta' => [
                'target_title' => $target->description ?: 'Target #' . $target->id,
                'deadline' => $deadlineFormatted,
                'categories' => implode(', ', $categoryNames),
                'months' => $target->months->map(fn ($m) => $m->month . ' ' . $m->year)->implode(', '),
                'exported_at' => Carbon::now()->format('d M Y H:i'),
                'exported_by' => auth()->user()->name ?? 'System',
            ],
            'teacher_rows' => $teacherRows,
            'teacher_total_row' => $teacherTotalRow,
            'subject_class_rows' => $subjectClassRows,
            'subject_class_total_row' => $subjectClassTotalRow,
            'weekly_rows' => $weeklyRows,
        ];

        $slug = Str::slug($target->description ?: 'target-' . $target->id);
        $filename = 'lesson-plan-monitoring-' . ($slug ?: 'target-' . $target->id) . '-' . Carbon::now()->format('Ymd-His') . '.xlsx';

        return Excel::download(new LessonPlanMonitoringExport($exportData), $filename);
    }

    /**
     * Aggregate approval progress and first-submission deadline compliance for a collection of submissions.
     */
    private function calculateSubmissionMetrics(Collection $submissions, int $expectedCount, $deadlineDate): array
    {
        $approved = $submissions->where('status', 'approved')->count();
        $submitted = $submissions->where('status', 'submitted')->count();
        $revision = $submissions->where('status', 'need_revision')->count();
        $unfilled = max(0, $expectedCount - ($approved + $submitted + $revision));

        $onTime = 0;
        $late = 0;
        $maxDaysLate = 0;
        $earliestSubmitAt = null;
        $latestFirstSubmitAt = null;

        foreach ($submissions as $sub) {
            if (!in_array($sub->status, ['approved', 'submitted', 'need_revision'], true)) {
                continue;
            }
            $compliance = $sub->deadlineCompliance($deadlineDate);
            if ($compliance['status'] === 'on_time') {
                $onTime++;
            } elseif ($compliance['status'] === 'late') {
                $late++;
                $maxDaysLate = max($maxDaysLate, $compliance['days_diff']);
            }

            $submittedAt = $compliance['submitted_at'];
            if ($submittedAt) {
                if (!$earliestSubmitAt || $submittedAt->lt($earliestSubmitAt)) {
                    $earliestSubmitAt = $submittedAt;
                }
                if (!$latestFirstSubmitAt || $submittedAt->gt($latestFirstSubmitAt)) {
                    $latestFirstSubmitAt = $submittedAt;
                }
            }
        }

        $notSubmitted = max(0, $expectedCount - ($onTime + $late));

        return [
            'approved' => $approved,
            'submitted' => $submitted,
            'revision' => $revision,
            'unfilled' => $unfilled,
            'pct_approved' => $expectedCount > 0 ? (int) round(($approved / $expectedCount) * 100) : 0,
            'pct_submitted' => $expectedCount > 0 ? (int) round(($submitted / $expectedCount) * 100) : 0,
            'pct_revision' => $expectedCount > 0 ? (int) round(($revision / $expectedCount) * 100) : 0,
            'on_time' => $onTime,
            'late' => $late,
            'not_submitted' => $notSubmitted,
            'max_days_late' => $maxDaysLate,
            'earliest_submit_at' => $earliestSubmitAt,
            'latest_first_submit_at' => $latestFirstSubmitAt,
        ];
    }

    /**
     * Classify a grouped row for quick deadline and completion pill filtering.
     */
    private function resolveComplianceFilterStatus(array $metrics, int $expectedCount): string
    {
        if ($metrics['late'] > 0) {
            return 'has_late';
        }
        if ($metrics['not_submitted'] > 0 || $metrics['revision'] > 0) {
            return 'need_attention';
        }
        if ($expectedCount > 0 && $metrics['approved'] >= $expectedCount) {
            return 'completed';
        }
        return 'on_time';
    }
}

