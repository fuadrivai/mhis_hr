<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SafeReport extends Model
{
    use HasFactory;

    public const REPORTER_STATUSES = [
        'student' => 'Student',
        'staff' => 'Teacher / Staff / Management',
        'parent' => 'Parent / Guardian',
        'other' => 'Other',
    ];

    public const LOCATION_TYPES = [
        'classroom' => 'Classroom',
        'lab' => 'Lab Room',
        'sports_area' => 'Sports Area',
        'library' => 'Library',
        'cafeteria' => 'Cafeteria',
        'hallway' => 'Hallway',
        'toilet' => 'Toilet / Restroom',
        'digital_space' => 'Digital Space / Social Media',
        'outside_school' => 'Outside School Activity',
        'other' => 'Others',
    ];

    public const REPORTED_TYPES = [
        'student' => 'Fellow Student',
        'staff' => 'Teacher / Staff',
        'partner' => 'School Partner (Bus / Club / Catering)',
        'other' => 'Others',
    ];

    public const VIOLATION_FORMS = [
        'physical' => 'Physical Violence',
        'verbal_emotional' => 'Verbal / Emotional Violence',
        'sexual' => 'Sexual Violence',
        'neglect' => 'Neglect',
        'bullying' => 'Bullying',
        'discrimination' => 'Discrimination',
    ];

    public const SEVERITY_LEVELS = [
        'minor' => 'Minor',
        'moderate' => 'Moderate',
        'severe' => 'Severe',
    ];

    public const HANDLING_TRACKS = [
        'internal_collaborative' => 'Internal Collaborative Handling',
        'external_referral' => 'External Referral (POKJA / Police)',
    ];

    public const STAGES = [
        1 => 'Phase 1: Receipt & Initial Response (Day 1)',
        2 => 'Phase 2: Assessment & Classification (Days 2–3)',
        3 => 'Phase 3: Investigation & OIR (Days 4–10)',
        4 => 'Phase 4: Decision & Sanctions (Days 11–14)',
        5 => 'Phase 5: Recovery & Reintegration (1–3 Months)',
        6 => 'Phase 6: Monitoring & Evaluation (6 Months)',
    ];

    public const STATUSES = [
        'submitted' => 'Submitted',
        'acknowledged' => 'Acknowledged',
        'investigating' => 'Investigating',
        'decided' => 'Decided',
        'recovering' => 'Recovering',
        'monitoring' => 'Monitoring',
        'closed' => 'Closed',
    ];

    protected $guarded = ['id'];

    protected $hidden = ['pin_hash'];

    protected $casts = [
        'is_anonymous' => 'boolean',
        'has_urgent_injury' => 'boolean',
        'has_conflict_of_interest' => 'boolean',
        'incident_at' => 'datetime',
        'acknowledged_at' => 'datetime',
        'closed_at' => 'datetime',
        'witnesses' => 'array',
        'evidence_types' => 'array',
        'current_stage' => 'integer',
    ];

    public function qrChannel()
    {
        return $this->belongsTo(SafeQrChannel::class, 'qr_channel_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function organizations()
    {
        return $this->belongsToMany(Organization::class, 'safe_report_organizations')->withTimestamps();
    }

    public function divisionLabels(): string
    {
        $names = $this->relationLoaded('organizations')
            ? $this->organizations->pluck('name')
            : $this->organizations()->pluck('organizations.name');

        if ($names->isNotEmpty()) {
            return $names->implode(', ');
        }

        return $this->organization?->name ?? 'Cross-Division';
    }

    public function acknowledger()
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    public function evidences()
    {
        return $this->hasMany(SafeReportEvidence::class, 'safe_report_id');
    }

    public function investigationRecords()
    {
        return $this->hasMany(SafeInvestigationRecord::class, 'safe_report_id')->latest('investigated_at');
    }

    public function messages()
    {
        return $this->hasMany(SafeCaseMessage::class, 'safe_report_id')->oldest('created_at');
    }

    public function logs()
    {
        return $this->hasMany(SafeCaseLog::class, 'safe_report_id')->latest('created_at');
    }

    public function isSlaDayOneBreached(): bool
    {
        if ($this->acknowledged_at !== null || $this->status === 'closed') {
            return false;
        }

        return $this->created_at !== null && $this->created_at->lt(now()->subHours(24));
    }

    public function stageLabel(): string
    {
        return self::STAGES[$this->current_stage] ?? ('Phase ' . $this->current_stage);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
