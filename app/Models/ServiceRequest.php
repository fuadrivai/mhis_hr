<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceRequest extends Model
{
    public const STATUSES = [
        'open' => 'Open',
        'in_progress' => 'In Progress',
        'on_hold' => 'On Hold',
        'resolved' => 'Resolved',
        'closed' => 'Closed',
        'cancelled' => 'Cancelled',
        'reopened' => 'Reopened',
    ];

    public const PRIORITIES = [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
        'critical' => 'Critical',
    ];

    protected $guarded = ['id'];

    protected $hidden = ['tracking_token_hash', 'portal_username'];

    protected $casts = [
        'resolved_at' => 'datetime',
        'closed_at' => 'datetime',
        'priority_verified' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function subcategory()
    {
        return $this->belongsTo(ServiceSubcategory::class, 'service_subcategory_id');
    }

    public function department()
    {
        return $this->belongsTo(ServiceDepartment::class, 'service_department_id');
    }

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function assignedUsers()
    {
        return $this->belongsToMany(User::class, 'service_request_assignees')
            ->withTimestamps();
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_user_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function comments()
    {
        return $this->hasMany(ServiceRequestComment::class);
    }

    public function histories()
    {
        return $this->hasMany(ServiceRequestHistory::class);
    }

    public function assignments()
    {
        return $this->hasMany(ServiceRequestAssignment::class);
    }

    public function attachments()
    {
        return $this->hasMany(ServiceRequestAttachment::class);
    }
}
