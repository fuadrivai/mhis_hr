<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceRoutingRule extends Model
{
    protected $guarded = ['id'];

    public function subcategory()
    {
        return $this->belongsTo(ServiceSubcategory::class, 'service_subcategory_id');
    }

    public function department()
    {
        return $this->belongsTo(ServiceDepartment::class, 'service_department_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }
}
