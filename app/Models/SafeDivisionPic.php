<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SafeDivisionPic extends Model
{
    use HasFactory;

    public const ROLE_MAIN_PIC = 'main_pic';
    public const ROLE_CASE_COORDINATOR = 'case_coordinator';
    public const ROLE_ESCALATION = 'escalation';

    public const ROLES = [
        self::ROLE_MAIN_PIC => 'Main PIC (Principal / Head of School)',
        self::ROLE_CASE_COORDINATOR => 'Protection & Case Coordinator (VP / Counselor)',
        self::ROLE_ESCALATION => 'Escalation PIC (Secretariat / Foundation)',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'notify_email' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role_type] ?? $this->role_type;
    }
}
