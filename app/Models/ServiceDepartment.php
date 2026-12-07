<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceDepartment extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function members()
    {
        return $this->hasMany(ServiceDepartmentMember::class);
    }

    public function categories()
    {
        return $this->hasMany(ServiceCategory::class, 'default_department_id');
    }
}
