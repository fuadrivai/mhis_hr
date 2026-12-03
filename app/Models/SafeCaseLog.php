<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SafeCaseLog extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function report()
    {
        return $this->belongsTo(SafeReport::class, 'safe_report_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
