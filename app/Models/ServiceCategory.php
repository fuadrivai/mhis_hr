<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceCategory extends Model
{
    protected $guarded = ['id'];

    public $timestamps = false;

    protected $casts = ['is_active' => 'boolean'];

    public function subcategories()
    {
        return $this->hasMany(ServiceSubcategory::class)->orderBy('order')->orderBy('name');
    }

    public function audience()
    {
        return $this->hasOne(ServiceCategoryAudience::class);
    }
}
