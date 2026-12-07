<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceDepartmentMember extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function department()
    {
        return $this->belongsTo(ServiceDepartment::class, 'service_department_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
