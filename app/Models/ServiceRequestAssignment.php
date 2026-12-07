<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceRequestAssignment extends Model
{
    protected $guarded = ['id'];

    public function request()
    {
        return $this->belongsTo(ServiceRequest::class, 'service_request_id');
    }
}
