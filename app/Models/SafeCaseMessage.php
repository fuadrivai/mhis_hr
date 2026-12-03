<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SafeCaseMessage extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'is_internal_note' => 'boolean',
    ];

    public function report()
    {
        return $this->belongsTo(SafeReport::class, 'safe_report_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
