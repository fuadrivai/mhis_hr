<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceRequestComment extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_internal' => 'boolean'];

    public function request()
    {
        return $this->belongsTo(ServiceRequest::class, 'service_request_id');
    }
}
