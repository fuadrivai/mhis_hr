<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceCategoryAudience extends Model
{
    protected $primaryKey = 'service_category_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['allow_employee' => 'boolean', 'allow_parent' => 'boolean'];
}
