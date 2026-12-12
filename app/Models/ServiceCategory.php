<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceCategory extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'allow_parent' => 'boolean',
        'allow_employee' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function defaultDepartment()
    {
        return $this->belongsTo(ServiceDepartment::class, 'default_department_id');
    }
}
