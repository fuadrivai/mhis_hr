<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisitorSchoolVisitAssignment extends Model
{
    protected $guarded = ['id'];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function primaryEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'primary_employee_id');
    }

    public function backupEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'backup_employee_id');
    }
}
