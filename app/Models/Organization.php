<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Organization extends Model
{
    use HasFactory;
    protected $guarded = ['id'];
    protected $hidden = ['pivot'];

    public function announcements()
    {
        return $this->belongsToMany(Announcement::class, 'announcement_organizations')->withTimestamps();
    }

    public function safeDivisionSetting()
    {
        return $this->hasOne(SafeDivisionSetting::class)->whereNull('branch_id');
    }

    public function safeDivisionSettings()
    {
        return $this->hasMany(SafeDivisionSetting::class);
    }
}
