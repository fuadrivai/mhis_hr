<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SafeInvestigationRecord extends Model
{
    use HasFactory;

    public const SUBJECT_ROLES = [
        'witness' => 'Witness',
        'impacted' => 'Impacted',
        'reported' => 'Reported',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'investigated_at' => 'datetime',
    ];

    public function report()
    {
        return $this->belongsTo(SafeReport::class, 'safe_report_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function subjectRoleLabel(): string
    {
        return self::SUBJECT_ROLES[$this->subject_role] ?? $this->subject_role;
    }
}
