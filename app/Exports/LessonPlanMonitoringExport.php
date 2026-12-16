<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class LessonPlanMonitoringExport implements WithMultipleSheets
{
    private array $exportData;

    public function __construct(array $exportData)
    {
        $this->exportData = $exportData;
    }

    public function sheets(): array
    {
        $meta = $this->exportData['meta'];

        return [
            new LessonPlanMonitoringSheet(
                'Summary Per Teacher',
                'LESSON PLAN MONITORING — SUMMARY PER TEACHER',
                $meta,
                [
                    'No',
                    'Teacher Name',
                    'Expected (Weeks)',
                    'Submitted Total',
                    'On Time',
                    'Late',
                    'Not Submitted',
                    'On-Time Rate',
                    'Submission Rate',
                    'Compliance Status',
                    'Approved',
                    'In Review',
                    'Needs Revision',
                    'First Submit',
                    'Max Late (Days)',
                    'Assignments',
                    'Categories',
                ],
                $this->exportData['teacher_rows'],
                $this->exportData['teacher_total_row'],
                [
                    'col_widths' => [
                        'A' => 6,
                        'B' => 28,
                        'C' => 12,
                        'D' => 12,
                        'E' => 11,
                        'F' => 10,
                        'G' => 13,
                        'H' => 12,
                        'I' => 13,
                        'J' => 22,
                        'K' => 11,
                        'L' => 11,
                        'M' => 13,
                        'N' => 18,
                        'O' => 13,
                        'P' => 13,
                        'Q' => 36,
                    ],
                    'wrap_cols' => ['B', 'Q'],
                    'percent_cols' => ['H', 'I'],
                    'center_cols' => ['A', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P'],
                    'count_highlight_cols' => [
                        'E' => 'green',
                        'F' => 'red',
                        'G' => 'amber',
                        'M' => 'amber',
                    ],
                    'status_text_col' => 'J',
                ]
            ),
            new LessonPlanMonitoringSheet(
                'Per Subject & Class',
                'LESSON PLAN MONITORING — BREAKDOWN PER SUBJECT & CLASS',
                $meta,
                [
                    'No',
                    'Teacher Name',
                    'Subject',
                    'Class',
                    'Expected (Weeks)',
                    'Submitted Total',
                    'On Time',
                    'Late',
                    'Not Submitted',
                    'On-Time Rate',
                    'Approved',
                    'In Review',
                    'Needs Revision',
                    'First Submit',
                    'Max Late (Days)',
                    'Category',
                ],
                $this->exportData['subject_class_rows'],
                $this->exportData['subject_class_total_row'],
                [
                    'col_widths' => [
                        'A' => 6,
                        'B' => 28,
                        'C' => 24,
                        'D' => 18,
                        'E' => 12,
                        'F' => 12,
                        'G' => 11,
                        'H' => 10,
                        'I' => 13,
                        'J' => 12,
                        'K' => 11,
                        'L' => 11,
                        'M' => 13,
                        'N' => 18,
                        'O' => 13,
                        'P' => 28,
                    ],
                    'wrap_cols' => ['B', 'C', 'D', 'P'],
                    'percent_cols' => ['J'],
                    'center_cols' => ['A', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O'],
                    'count_highlight_cols' => [
                        'G' => 'green',
                        'H' => 'red',
                        'I' => 'amber',
                        'M' => 'amber',
                    ],
                    'status_text_col' => null,
                ]
            ),
            new LessonPlanMonitoringSheet(
                'Weekly Detail',
                'LESSON PLAN MONITORING — WEEKLY AUDIT DETAIL',
                $meta,
                [
                    'No',
                    'Teacher Name',
                    'Subject',
                    'Class',
                    'Month',
                    'Week',
                    'Deadline Status',
                    'Timing Detail',
                    'First Submitted At',
                    'Deadline Date',
                    'Approval Status',
                    'Lesson Plan Title',
                    'Category',
                ],
                $this->exportData['weekly_rows'],
                [],
                [
                    'col_widths' => [
                        'A' => 6,
                        'B' => 28,
                        'C' => 22,
                        'D' => 18,
                        'E' => 15,
                        'F' => 10,
                        'G' => 15,
                        'H' => 16,
                        'I' => 18,
                        'J' => 14,
                        'K' => 16,
                        'L' => 36,
                        'M' => 26,
                    ],
                    'wrap_cols' => ['B', 'C', 'D', 'L', 'M'],
                    'percent_cols' => [],
                    'center_cols' => ['A', 'E', 'F', 'G', 'H', 'I', 'J', 'K'],
                    'count_highlight_cols' => [],
                    'status_text_col' => 'G',
                ]
            ),
        ];
    }
}

