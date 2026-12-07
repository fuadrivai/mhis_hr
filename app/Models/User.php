<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable;

    public function sendPasswordResetNotification($token)
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function sessions()
    {
        return $this->hasMany(Session::class);
    }

    public function employee()
    {
        return $this->hasOne(Employee::class);
    }

    public function hasInactiveEmployee(): bool
    {
        return $this->employee()->where('is_active', 0)->exists();
    }

    public function roles()
    {
        return $this->belongsToMany(
            Role::class,
            'role_user',
            'user_id',
            'role_id'
        );
    }

    public function recruitmentMonitor()
    {
        return $this->hasOneThrough(
            RecruitmentMonitor::class,
            Employee::class,
            'user_id',
            'employee_id',
            'id',
            'id'
        );
    }

    public function isRecruitmentAdministrator(): bool
    {
        return $this->hasRole('admin') || $this->roles()->where('roles.id', 1)->exists();
    }

    public function isRecruitmentMonitor(): bool
    {
        return $this->recruitmentMonitor()
            ->whereHas('employee', function ($query) {
                $query->where('is_active', true);
            })
            ->exists();
    }

    public function canAccessRecruitment(): bool
    {
        return $this->isRecruitmentAdministrator()
            || $this->isRecruitmentMonitor();
    }

    public function branchScopeId(): ?int
    {
        if ($this->isRecruitmentAdministrator() || $this->isRecruitmentMonitor()) {
            return null;
        }

        $branch = $this->employee?->employment?->branch;
        if ($branch && strtolower((string) $branch->name) === 'head office') {
            return null;
        }

        $branchId = $this->employee?->employment?->branch_id;
        return $branchId ? (int) $branchId : null;
    }

    public function isAssignedInterviewer(): bool
    {
        if (!$this->employee) {
            return false;
        }

        return \App\Models\InterviewRoundInterviewer::where('employee_id', $this->employee->id)->exists();
    }

    public function isAssignedOfferApprover(): bool
    {
        if (!$this->employee) {
            return false;
        }

        return \App\Models\OfferApprovalStep::where('approver_employee_id', $this->employee->id)->exists();
    }

    public function isHeadOfSchool(): bool
    {
        $positionName = $this->employee?->employment?->job_position?->name
            ?? $this->employee?->employment?->position?->name;

        if (!$positionName) {
            return false;
        }

        return str_contains(strtolower($positionName), 'head of school');
    }

    public function hasRole($role)
    {
        return $this->roles()->where('name', $role)->exists();
    }

    public function safeDivisionPics()
    {
        return $this->hasMany(SafeDivisionPic::class, 'user_id');
    }

    public function isSafeAdministrator(): bool
    {
        return $this->hasRole('admin')
            || $this->roles()->where('roles.id', 1)->exists()
            || $this->hasRole('safe-admin')
            || $this->hasRole('secretariat');
    }

    public function isSafeEscalationPic(): bool
    {
        return $this->safeDivisionPics()
            ->where('is_active', true)
            ->where('role_type', SafeDivisionPic::ROLE_ESCALATION)
            ->exists();
    }

    public function isSafePic(): bool
    {
        return $this->safeDivisionPics()
            ->where('is_active', true)
            ->exists();
    }

    public function isSafeMainPic(): bool
    {
        return $this->safeDivisionPics()
            ->where('is_active', true)
            ->where('role_type', SafeDivisionPic::ROLE_MAIN_PIC)
            ->exists();
    }

    public function canAccessSafeModule(): bool
    {
        return $this->isSafeAdministrator() || $this->isSafePic();
    }

    public function canAccessSafeSettings(): bool
    {
        return $this->canAccessSafeModule();
    }

    public function canAccessServiceDeskInbox(): bool
    {
        return $this->hasRole('admin')
            || $this->roles()->where('roles.id', 1)->exists()
            || \App\Models\ServiceDepartmentMember::query()
                ->where('user_id', $this->id)
                ->where('is_active', true)
                ->exists();
    }

    public function canManageSafePics(): bool
    {
        return $this->isSafeAdministrator() || $this->isSafeMainPic();
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'user_id_talenta',
        'employee_id',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [
            'id'              => $this->id,
            'name'            => $this->name,
            'user_id_talenta' => $this->user_id_talenta,
            'employee_id'     => $this->employee_id ?? optional($this->employee)->id,
            'email'           => $this->email,
            'registered_at'   => $this->created_at->toIso8601String(),
            'last_updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
